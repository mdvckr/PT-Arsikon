<?php

namespace App\Http\Controllers;

use App\Exports\WeeklyMaterialRequestExport;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\MaterialRequest;
use App\Models\Material;
use App\Models\Project;
use App\Models\Warehouse;
use App\Services\MaterialRequestService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class MaterialRequestController extends Controller
{
    public function __construct(private MaterialRequestService $service) {}

    /**
     * Bangun query dasar PO Lapangan sesuai hak akses gudang pengguna dan filter umum.
     */
    protected function buildVisibleRequestsQuery(Request $request, $authUser)
    {
        $query = MaterialRequest::with([
            'requestedBy',
            'fromWarehouse',
            'toWarehouse.project',
            'approvedBy',
            'items.category',
            'items.material.unit',
            'items.tool',
            'purchaseOrders',
        ]);

        if (!$authUser->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan'])) {
            $userWhIds = $authUser->accessibleWarehouseIds();
            $query->where(function ($q) use ($userWhIds, $authUser) {
                $q->whereIn('from_warehouse_id', $userWhIds)
                  ->orWhereIn('to_warehouse_id', $userWhIds)
                  ->orWhere('requested_by_user_id', $authUser->id);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('project_id')) {
            $projectId = $request->project_id;
            $query->whereHas('toWarehouse', function ($wq) use ($projectId) {
                $wq->where('project_id', $projectId);
            });
        }

        return $query;
    }

    public function index(Request $request)
    {
        $this->authorize('view material requests');

        $authUser = auth()->user();
        $query = $this->buildVisibleRequestsQuery($request, $authUser);

        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('request_number', 'like', "%{$term}%")
                  ->orWhereHas('requestedBy', fn($u) => $u->where('name', 'like', "%{$term}%"))
                  ->orWhereHas('items', function ($it) use ($term) {
                      $it->where('custom_item_name', 'like', "%{$term}%")
                         ->orWhereHas('material', fn($m) => $m->where('name', 'like', "%{$term}%"));
                  });
            });
        }

        if ($request->filled('category_id')) {
            $query->whereHas('items', function ($iq) use ($request) {
                $iq->where('category_id', $request->category_id);
            });
        }

        if ($request->filled('overdue') && $request->overdue == '1') {
            $query->whereNotNull('needed_at')
                  ->whereDate('needed_at', '<', now()->toDateString())
                  ->whereNotIn('status', ['fulfilled', 'rejected', 'cancelled']);
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $sort = in_array($request->sort, ['created_at', 'needed_at']) ? $request->sort : 'created_at';
        $direction = strtolower($request->direction) === 'asc' ? 'asc' : 'desc';

        $requests = $query->orderBy($sort, $direction)->orderBy('id', 'desc')->paginate(30)->withQueryString();
        $groupedRequests = $requests->getCollection()->groupBy(function ($mr) {
            return $mr->created_at
                ? $mr->created_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d')
                : 'Tanpa Tanggal';
        });

        $categories = Category::orderBy('name')->get();
        $projects = $this->resolveAccessibleProjects($authUser);

        return view('material-requests.index', compact('requests', 'groupedRequests', 'categories', 'projects'));
    }

    public function create()
    {
        $this->authorize('create material requests');

        // Validasi warehouse user lebih awal agar dapat dipakai sebagai referensi stok
        $warehouseId = request('warehouse_id') ?? session('active_warehouse_id') ?? auth()->user()->activeWarehouse()?->id;

        $centralWarehouse = Warehouse::where('is_central', true)->first();

        // Gudang tujuan (gudang pemohon = gudang proyek yang boleh diakses pengguna)
        $accessibleWhIds = auth()->user()->accessibleWarehouseIds();
        $warehouses = Warehouse::where('is_central', false)
            ->whereIn('id', $accessibleWhIds)
            ->orderBy('name')
            ->get();

        // Validasi dan finalisasi warehouseId user sebelum dipakai sebagai referensi stok
        if ($warehouseId) {
            $selectedWh = Warehouse::find($warehouseId);
            if ($selectedWh && ($selectedWh->is_central || !in_array($selectedWh->id, $accessibleWhIds))) {
                $warehouseId = $warehouses->first()?->id;
            }
        } else {
            $warehouseId = $warehouses->first()?->id;
        }

        // Default sumber: Pengadaan / Beli ke Vendor
        $defaultSourceWarehouseId = old('source_warehouse_id', '');

        // Stok material ditampilkan berdasarkan gudang proyek user yang ditugaskan,
        // bukan Gudang Pusat — agar tidak tercampur dengan data gudang lain.
        // Fallback ke Gudang Pusat jika user belum punya gudang proyek yang tervalidasi.
        $sourceWarehouseId = $defaultSourceWarehouseId ?: $warehouseId ?: $centralWarehouse?->id;

        $masterMaterials = Material::where('is_active', true)
            ->with('unit')
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'unit_id', 'size']);

        $materialCategories = collect();
        $uncategorizedMaterials = collect();

        // Semua gudang aktif sebagai pilihan sumber (Gudang Pusat tampil pertama)
        $sourceWarehouses = Warehouse::where('is_active', true)
            ->orderByRaw('is_central DESC')
            ->orderBy('name')
            ->get();

        // Daftar kelompok barang per kategori untuk pilihan bertingkat
        $existingGroups = Material::whereNotNull('type')
            ->where('type', '!=', '')
            ->where('type', '!=', 'Material Proyek')
            ->select('category_id', 'type')
            ->distinct()
            ->orderBy('type')
            ->get()
            ->groupBy('category_id')
            ->map(fn($items) => $items->pluck('type')->values());

        $toolCategories = Category::where('type', 'tool')->orderBy('name')->get();

        return view('material-requests.create', compact(
            'masterMaterials',
            'materialCategories',
            'toolCategories',
            'uncategorizedMaterials',
            'warehouses',
            'warehouseId',
            'centralWarehouse',
            'sourceWarehouses',
            'defaultSourceWarehouseId',
            'existingGroups'
        ));
    }

    public function store(Request $request)
    {
        $this->authorize('create material requests');

        $validated = $request->validate([
            'warehouse_id'               => 'required|exists:warehouses,id',
            'source_warehouse_id'        => 'nullable|exists:warehouses,id',
            'needed_at'                  => 'nullable|date|after_or_equal:today',
            'requested_as'               => 'nullable|string|max:50',
            'notes'                      => 'nullable|string',
            'quantities'                 => 'nullable|array',
            'specs'                      => 'nullable|array',
            'item_notes'                 => 'nullable|array',
            'item_notes.*'               => 'nullable|string|max:255',
            'usage_locations'            => 'nullable|array',
            'usage_dates'                => 'nullable|array',
            'custom_items'               => 'nullable|array',
            'custom_items.*.material_id' => 'nullable|exists:materials,id',
            'custom_items.*.name'        => 'required_with:custom_items|string|max:255',
            'custom_items.*.item_type'   => 'nullable|in:material,tool',
            'custom_items.*.category_id' => 'nullable|exists:categories,id',
            'custom_items.*.type'        => 'nullable|string|max:100',
            'custom_items.*.unit'        => 'nullable|string|max:50',
            'custom_items.*.qty'         => 'required_with:custom_items|numeric|min:0.01',
            'custom_items.*.spec'        => 'nullable|string|max:255',
            'custom_items.*.location'    => 'nullable|string|max:255',
            'custom_items.*.notes'       => 'nullable|string|max:255',
            'custom_items.*.date'        => 'nullable|date',
        ]);

        // Seluruh PO Lapangan selalu ditujukan ke Pengadaan (source_warehouse_id = null)
        $validated['source_warehouse_id'] = null;
        $sourceWarehouse = null;

        // Validasi server: cek hak akses pemohon ke gudang tujuan
        $toWarehouse = Warehouse::findOrFail($validated['warehouse_id']);
        if (!auth()->user()->hasAccessToWarehouse($toWarehouse)) {
            abort(403, 'Anda tidak memiliki akses ke gudang proyek ini.');
        }

        if ($toWarehouse->is_central) {
            return back()->withInput()->withErrors(['warehouse_id' => 'PO Lapangan hanya dapat ditujukan ke Gudang Proyek.']);
        }

        // Build items dari quantities[material_id] => qty (master) + custom_items manual
        $itemsData = [];
        if (!empty($validated['quantities'])) {
            foreach ($validated['quantities'] as $materialId => $qty) {
                $qty = (float) $qty;
                if ($qty <= 0) continue;
                $itemNote = trim($request->input("item_notes.{$materialId}") ?? '');
                $itemsData[] = [
                    'material_id'    => $materialId,
                    'qty_requested'  => $qty,
                    'notes'          => $itemNote ?: null,
                    'specification'  => trim($request->input("specs.{$materialId}") ?? ''),
                    'usage_location' => trim($request->input("usage_locations.{$materialId}") ?? ''),
                    'usage_date'     => $request->input("usage_dates.{$materialId}") ?: null,
                ];
            }
        }
        if (!empty($validated['custom_items'])) {
            foreach ($validated['custom_items'] as $cItem) {
                $qty = (float) ($cItem['qty'] ?? 0);
                if ($qty <= 0) continue;
                $name = trim($cItem['name'] ?? '');
                if ($name === '') continue;
                $customNote = trim($cItem['notes'] ?? '');
                $itemType = in_array($cItem['item_type'] ?? '', ['material', 'tool']) ? $cItem['item_type'] : 'material';
                $materialId = !empty($cItem['material_id']) ? (int) $cItem['material_id'] : null;
                $itemsData[] = [
                    'material_id'      => $materialId,
                    'item_type'        => $itemType,
                    'custom_item_name' => $materialId ? null : $name,
                    'custom_item_type' => trim($cItem['type'] ?? '') ?: null,
                    'custom_item_unit' => trim($cItem['unit'] ?? ($itemType === 'tool' ? 'unit' : 'pcs')) ?: 'unit',
                    'category_id'      => !empty($cItem['category_id']) ? (int) $cItem['category_id'] : null,
                    'qty_requested'    => $qty,
                    'notes'            => $customNote ?: null,
                    'specification'    => trim($cItem['spec'] ?? ''),
                    'usage_location'   => trim($cItem['location'] ?? ''),
                    'usage_date'       => $cItem['date'] ?? null,
                ];
            }
        }

        if (!empty($validated['custom_items'])) {
            foreach ($validated['custom_items'] as $cIdx => $cItem) {
                if (!empty($cItem['category_id'])) {
                    $cat = \App\Models\Category::find($cItem['category_id']);
                    if ($cat && $cat->type === 'tool' && fmod((float)($cItem['qty'] ?? 0), 1) != 0) {
                        return back()->withInput()->withErrors([
                            "custom_items.{$cIdx}.qty" => "Kuantitas alat harus berupa bilangan bulat."
                        ]);
                    }
                }
            }
        }

        if (empty($itemsData)) {
            return back()->withInput()->withErrors(['quantities' => 'Silakan masukkan jumlah min. 1 pada material yang diminta (master atau manual).']);
        }

        try {
            $mr = $this->service->createRequest(
                $toWarehouse,
                $sourceWarehouse,
                auth()->user(),
                $itemsData,
                true,
                $validated['notes'] ?? null,
                $validated['needed_at'] ?? null,
                $validated['requested_as'] ?? null
            );
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors([
                'warehouse_id'  => $e->getMessage(),
                'general_error' => $e->getMessage(),
            ]);
        }

        return redirect()->route('material-requests.show', $mr)
            ->with('success', "PO Lapangan #{$mr->request_number} berhasil diajukan.");
    }

    /**
     * AJAX: Ambil data stok semua material untuk gudang tertentu.
     */
    public function getStock(Request $request)
    {
        $request->validate(['warehouse_id' => 'required|exists:warehouses,id']);

        $stocks = Inventory::where('warehouse_id', $request->warehouse_id)
            ->whereNotNull('material_id')
            ->get()
            ->mapWithKeys(fn($inv) => [$inv->material_id => (float) $inv->quantity]);

        return response()->json($stocks);
    }

    public function show(Request $request, MaterialRequest $materialRequest)
    {
        $this->authorize('view material requests');
        $materialRequest->load([
            'requestedBy',
            'fromWarehouse',
            'toWarehouse.project',
            'approvedBy',
            'items.category',
            'items.material.unit',
            'items.material.category',
            'items.purchaseOrderItems.purchaseOrder.goodsReceipts.warehouse',
            'items.purchaseOrderItems.purchaseOrder.supplier',
            'goodsReceipts.warehouse',
            'goodsReceipts.supplier',
            'materialUsages.issuedBy',
            'materialUsages.warehouse',
            'distributions.fromWarehouse',
            'distributions.toWarehouse',
            'distributions.creator',
        ]);

        $sourceWarehouseId = $materialRequest->from_warehouse_id;
        $materialIds = $materialRequest->items->pluck('material_id')->filter()->unique()->values();

        $sourceInventories = collect();
        if ($sourceWarehouseId && $materialIds->isNotEmpty()) {
            $sourceInventories = Inventory::where('warehouse_id', $sourceWarehouseId)
                ->whereIn('material_id', $materialIds)
                ->get()
                ->keyBy('material_id');
        }

        if ($request->boolean('print')) {
            return view('material-requests.print', compact('materialRequest'));
        }

        // Self-healing: Sinkronisasi otomatis status Selesai jika seluruh barang telah diterima
        if (in_array($materialRequest->status, ['approved', 'partially_fulfilled'])) {
            $allReceived = true;
            $anyReceived = false;
            foreach ($materialRequest->items as $mri) {
                $targetQty = (float)$mri->qty_approved > 0 ? (float)$mri->qty_approved : (float)$mri->qty_requested;
                if ((float)$mri->qty_received >= $targetQty && $targetQty > 0) {
                    $anyReceived = true;
                } else {
                    $allReceived = false;
                    if ((float)$mri->qty_received > 0) {
                        $anyReceived = true;
                    }
                }
            }

            $relatedPos = $materialRequest->purchaseOrders;
            if (!$allReceived && $relatedPos->isNotEmpty()) {
                if ($relatedPos->every(fn($p) => in_array($p->status, ['received', 'closed']))) {
                    $allReceived = true;
                }
            }

            if ($allReceived && $materialRequest->items->isNotEmpty()) {
                $materialRequest->update(['status' => 'fulfilled']);
            } elseif ($anyReceived && $materialRequest->status !== 'partially_fulfilled') {
                $materialRequest->update(['status' => 'partially_fulfilled']);
            }
        }

        return view('material-requests.show', compact('materialRequest', 'sourceInventories'));
    }

    public function approve(MaterialRequest $materialRequest)
    {
        $this->authorize('approve material requests');

        try {
            $this->service->approveRequest($materialRequest, auth()->user());
            return back()->with('success', "Permintaan #{$materialRequest->request_number} disetujui.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, MaterialRequest $materialRequest)
    {
        $this->authorize('approve material requests');

        $request->validate(['rejection_reason' => 'required|string']);

        try {
            $this->service->rejectRequest($materialRequest, auth()->user(), $request->rejection_reason);
            return back()->with('success', "Permintaan #{$materialRequest->request_number} ditolak.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function edit(MaterialRequest $materialRequest)
    {
        $this->authorize('view material requests');

        if (!in_array($materialRequest->status, ['submitted', 'draft'])) {
            abort(403, 'PO Lapangan ini sudah diproses dan tidak dapat diubah.');
        }

        $user = auth()->user();
        if ($materialRequest->requested_by_user_id !== $user->id && !$user->hasAnyRole(['Owner', 'Admin Pusat'])) {
            abort(403, 'Anda tidak memiliki hak untuk mengedit PO Lapangan ini.');
        }

        $centralWarehouse = Warehouse::where('is_central', true)->first();
        $sourceWarehouseId = old('source_warehouse_id', $materialRequest->from_warehouse_id ?? '');
        $warehouseId = old('warehouse_id', $materialRequest->to_warehouse_id);

        // Stok material ditampilkan berdasarkan gudang proyek (to_warehouse_id dari PO ini),
        // bukan Gudang Pusat — agar tidak tercampur dengan data gudang lain.
        // Fallback ke Gudang Pusat jika gudang proyek tidak ditemukan.
        $stockWarehouseId = $sourceWarehouseId ?: $warehouseId ?: $centralWarehouse?->id;
        $existingMaterialIds = $materialRequest->items->pluck('material_id')->filter()->toArray();

        $masterMaterials = Material::where('is_active', true)
            ->with('unit')
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'unit_id', 'size']);

        $materialCategories = collect();
        $uncategorizedMaterials = collect();

        $accessibleWhIds = $user->accessibleWarehouseIds();
        $warehouses = Warehouse::where('is_central', false)
            ->whereIn('id', $accessibleWhIds)
            ->orderBy('name')
            ->get();

        $sourceWarehouses = Warehouse::where('is_active', true)
            ->orderByRaw('is_central DESC')
            ->orderBy('name')
            ->get();

        $materialRequest->load(['items.material', 'items.category']);

        // Daftar kelompok barang per kategori untuk pilihan bertingkat
        $existingGroups = Material::whereNotNull('type')
            ->where('type', '!=', '')
            ->where('type', '!=', 'Material Proyek')
            ->select('category_id', 'type')
            ->distinct()
            ->orderBy('type')
            ->get()
            ->groupBy('category_id')
            ->map(fn($items) => $items->pluck('type')->values());

        $toolCategories = Category::where('type', 'tool')->orderBy('name')->get();

        return view('material-requests.edit', compact(
            'materialRequest',
            'masterMaterials',
            'materialCategories',
            'toolCategories',
            'uncategorizedMaterials',
            'warehouses',
            'warehouseId',
            'centralWarehouse',
            'sourceWarehouses',
            'sourceWarehouseId',
            'existingGroups'
        ));
    }

    public function update(Request $request, MaterialRequest $materialRequest)
    {
        $this->authorize('view material requests');

        if (!in_array($materialRequest->status, ['submitted', 'draft'])) {
            abort(403, 'PO Lapangan ini sudah diproses dan tidak dapat diubah.');
        }

        $user = auth()->user();
        if ($materialRequest->requested_by_user_id !== $user->id && !$user->hasAnyRole(['Owner', 'Admin Pusat'])) {
            abort(403, 'Anda tidak memiliki hak untuk mengedit PO Lapangan ini.');
        }

        $originalNeededAt = $materialRequest->needed_at ? \Carbon\Carbon::parse($materialRequest->needed_at)->format('Y-m-d') : null;
        $neededAtRule = 'nullable|date';
        if ($request->filled('needed_at') && $request->needed_at !== $originalNeededAt) {
            $neededAtRule .= '|after_or_equal:today';
        }

        $validated = $request->validate([
            'warehouse_id'               => 'required|exists:warehouses,id',
            'source_warehouse_id'        => 'nullable|exists:warehouses,id',
            'needed_at'                  => $neededAtRule,
            'requested_as'               => 'nullable|string|max:50',
            'notes'                      => 'nullable|string',
            'quantities'                 => 'nullable|array',
            'specs'                      => 'nullable|array',
            'item_notes'                 => 'nullable|array',
            'item_notes.*'               => 'nullable|string|max:255',
            'usage_locations'            => 'nullable|array',
            'usage_dates'                => 'nullable|array',
            'custom_items'               => 'nullable|array',
            'custom_items.*.material_id' => 'nullable|exists:materials,id',
            'custom_items.*.name'        => 'required_with:custom_items|string|max:255',
            'custom_items.*.item_type'   => 'nullable|in:material,tool',
            'custom_items.*.category_id' => 'nullable|exists:categories,id',
            'custom_items.*.type'        => 'nullable|string|max:100',
            'custom_items.*.unit'        => 'nullable|string|max:50',
            'custom_items.*.qty'         => 'required_with:custom_items|numeric|min:0.01',
            'custom_items.*.spec'        => 'nullable|string|max:255',
            'custom_items.*.location'    => 'nullable|string|max:255',
            'custom_items.*.notes'       => 'nullable|string|max:255',
            'custom_items.*.date'        => 'nullable|date',
        ]);

        // Seluruh PO Lapangan selalu ditujukan ke Pengadaan (source_warehouse_id = null)
        $validated['source_warehouse_id'] = null;
        $sourceWarehouse = null;

        $toWarehouse = Warehouse::findOrFail($validated['warehouse_id']);
        if (!$user->hasAccessToWarehouse($toWarehouse)) {
            abort(403, 'Anda tidak memiliki akses ke gudang proyek ini.');
        }

        if ($toWarehouse->is_central) {
            return back()->withInput()->withErrors(['warehouse_id' => 'PO Lapangan hanya dapat ditujukan ke Gudang Proyek.']);
        }

        $itemsData = [];
        if (!empty($validated['quantities'])) {
            foreach ($validated['quantities'] as $materialId => $qty) {
                $qty = (float) $qty;
                if ($qty <= 0) continue;
                $itemNote = trim($request->input("item_notes.{$materialId}") ?? '');
                $itemsData[] = [
                    'material_id'    => $materialId,
                    'qty_requested'  => $qty,
                    'notes'          => $itemNote ?: null,
                    'specification'  => trim($request->input("specs.{$materialId}") ?? ''),
                    'usage_location' => trim($request->input("usage_locations.{$materialId}") ?? ''),
                    'usage_date'     => $request->input("usage_dates.{$materialId}") ?: null,
                ];
            }
        }
        if (!empty($validated['custom_items'])) {
            foreach ($validated['custom_items'] as $cItem) {
                $qty = (float) ($cItem['qty'] ?? 0);
                if ($qty <= 0) continue;
                $name = trim($cItem['name'] ?? '');
                if ($name === '') continue;
                $customNote = trim($cItem['notes'] ?? '');
                $itemType = in_array($cItem['item_type'] ?? '', ['material', 'tool']) ? $cItem['item_type'] : 'material';
                $materialId = !empty($cItem['material_id']) ? (int) $cItem['material_id'] : null;
                $itemsData[] = [
                    'material_id'      => $materialId,
                    'item_type'        => $itemType,
                    'custom_item_name' => $materialId ? null : $name,
                    'custom_item_type' => trim($cItem['type'] ?? '') ?: null,
                    'custom_item_unit' => trim($cItem['unit'] ?? ($itemType === 'tool' ? 'unit' : 'pcs')) ?: 'unit',
                    'category_id'      => !empty($cItem['category_id']) ? (int) $cItem['category_id'] : null,
                    'qty_requested'    => $qty,
                    'notes'            => $customNote ?: null,
                    'specification'    => trim($cItem['spec'] ?? ''),
                    'usage_location'   => trim($cItem['location'] ?? ''),
                    'usage_date'       => $cItem['date'] ?? null,
                ];
            }
        }

        if (empty($itemsData)) {
            return back()->withInput()->withErrors(['quantities' => 'Silakan masukkan jumlah min. 1 pada material yang diminta (master atau manual).']);
        }

        try {
            $this->service->updateRequest(
                $materialRequest,
                $toWarehouse,
                $sourceWarehouse,
                $user,
                $itemsData,
                $validated['notes'] ?? null,
                $validated['needed_at'] ?? null,
                $validated['requested_as'] ?? null
            );
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors([
                'general_error' => $e->getMessage(),
            ]);
        }

        return redirect()->route('material-requests.show', $materialRequest)
            ->with('success', "PO Lapangan #{$materialRequest->request_number} berhasil diperbarui.");
    }

    /**
     * Rekapitulasi PO Lapangan Mingguan (Cetak Web / PDF / Excel).
     */
    public function weeklyReport(Request $request)
    {
        $this->authorize('view material requests');

        $now = Carbon::now('Asia/Jakarta');
        $targetDate = $request->filled('date')
            ? Carbon::parse($request->query('date'), 'Asia/Jakarta')
            : $now;

        $startOfWeek = $targetDate->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $endOfWeek   = $targetDate->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
        $weekNumber  = $targetDate->weekOfMonth;
        $isoWeek     = $targetDate->isoWeek();
        $monthNumber = $targetDate->month;
        $yearNumber  = $targetDate->year;

        $prevWeekDate    = $startOfWeek->copy()->subDays(7)->format('Y-m-d');
        $nextWeekDate    = $startOfWeek->copy()->addDays(7)->format('Y-m-d');
        $currentWeekDate = $now->format('Y-m-d');

        $authUser = auth()->user();
        $requests = $this->buildVisibleRequestsQuery($request, $authUser)
            ->whereBetween('created_at', [$startOfWeek->copy()->utc(), $endOfWeek->copy()->utc()])
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $projects = $this->resolveAccessibleProjects($authUser);
        $selectedProject = $this->resolveSingleProjectForReport($request, $requests, $projects);
        $projectDisplayName = $selectedProject ? $selectedProject->name : 'Semua Proyek';

        $bulanId = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $bulanStart = $bulanId[$startOfWeek->month] ?? '';
        $bulanEnd   = $bulanId[$endOfWeek->month] ?? '';
        $periodLabel = "Minggu ke-{$weekNumber} ({$startOfWeek->format('d')} {$bulanStart} — {$endOfWeek->format('d')} {$bulanEnd} {$endOfWeek->format('Y')})";
        $reportTitle = "REKAPITULASI PO LAPANGAN MINGGUAN — " . $startOfWeek->format('Y');
        $printedAt   = Carbon::now('Asia/Jakarta')->translatedFormat('d F Y H:i') . ' WIB';

        $viewData = compact(
            'requests', 'targetDate', 'startOfWeek', 'endOfWeek',
            'weekNumber', 'isoWeek', 'monthNumber', 'yearNumber',
            'periodLabel', 'reportTitle', 'printedAt', 'bulanId',
            'prevWeekDate', 'nextWeekDate', 'currentWeekDate', 'projects',
            'selectedProject', 'projectDisplayName'
        );

        if ($request->query('format') === 'pdf') {
            @ini_set('memory_limit', '512M');
            $pdf = Pdf::loadView('material-requests.print-weekly-pdf', $viewData)
                ->setPaper('a4', 'landscape')
                ->setOption([
                    'dpi' => 120,
                    'defaultFont' => 'Helvetica',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => false,
                ]);

            $fileName = "Rekap-PO-Lapangan-Minggu-{$weekNumber}-{$yearNumber}.pdf";
            return $request->query('action') === 'download'
                ? $pdf->download($fileName)
                : $pdf->stream($fileName);
        }

        if ($request->query('format') === 'excel') {
            $fileName = "Rekap-PO-Lapangan-Minggu-{$weekNumber}-{$yearNumber}.xlsx";
            return Excel::download(
                new WeeklyMaterialRequestExport($requests, $startOfWeek, $endOfWeek, $selectedProject),
                $fileName
            );
        }

        return view('material-requests.print-weekly', $viewData);
    }

    /**
     * Export Rekapitulasi PO Lapangan Mingguan ke Excel (.xlsx).
     */
    public function exportWeeklyExcel(Request $request)
    {
        $this->authorize('view material requests');

        $targetDate = $request->filled('date')
            ? Carbon::parse($request->query('date'), 'Asia/Jakarta')
            : Carbon::now('Asia/Jakarta');

        $scope = $request->query('scope', 'month');
        if ($scope === 'single_week') {
            $startDate  = $targetDate->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
            $endDate    = $targetDate->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
            $fileSuffix = "W{$targetDate->weekOfMonth}-" . $targetDate->format('Y-m');
        } else {
            $startDate  = $targetDate->copy()->startOfMonth()->startOfDay();
            $endDate    = $targetDate->copy()->endOfMonth()->endOfDay();
            $fileSuffix = $targetDate->format('Y-m');
        }

        $authUser = auth()->user();
        $requests = $this->buildVisibleRequestsQuery($request, $authUser)
            ->whereBetween('created_at', [$startDate->copy()->utc(), $endDate->copy()->utc()])
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $projects = $this->resolveAccessibleProjects($authUser);
        $project = $this->resolveSingleProjectForReport($request, $requests, $projects);
        $fileName = "Rekap-PO-Lapangan-Mingguan-{$fileSuffix}.xlsx";

        return Excel::download(
            new WeeklyMaterialRequestExport($requests, $startDate, $endDate, $project),
            $fileName
        );
    }

    /**
     * Ambil daftar proyek sesuai hak akses pengguna untuk dropdown filter.
     */
    protected function resolveAccessibleProjects($authUser)
    {
        if ($authUser->hasAnyRole(['Owner', 'Super Admin', 'Admin Pusat', 'Admin', 'Admin Logistik Pusat', 'Admin Pengadaan', 'admin_pusat', 'admin_po'])) {
            return Project::orderBy('name')->get();
        }

        $accessibleWhIds = $authUser->accessibleWarehouseIds();
        return Project::whereHas('warehouses', fn($w) => $w->whereIn('id', $accessibleWhIds))
            ->orderBy('name')
            ->get();
    }

    /**
     * Tentukan objek Project tunggal untuk header cetak/export jika terfilter,
     * seluruh data hanya berasal dari 1 proyek, atau pengguna hanya mengakses 1 proyek.
     */
    protected function resolveSingleProjectForReport(Request $request, $requests, $projects): ?Project
    {
        if ($request->filled('project_id')) {
            return $projects->firstWhere('id', $request->query('project_id'))
                ?? Project::find($request->query('project_id'));
        }

        $distinctFromRequests = $requests
            ->map(fn($mr) => $mr->toWarehouse?->project)
            ->filter()
            ->unique('id')
            ->values();

        if ($distinctFromRequests->count() === 1) {
            return $distinctFromRequests->first();
        }

        if ($projects->count() === 1 && $distinctFromRequests->isEmpty()) {
            return $projects->first();
        }

        return null;
    }
}

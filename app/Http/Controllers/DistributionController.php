<?php

namespace App\Http\Controllers;

use App\Models\Distribution;
use App\Models\MaterialRequest;
use App\Models\ToolAssignment;
use App\Models\Warehouse;
use App\Models\Tool;
use App\Models\ToolInventory;
use App\Services\DistributionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DistributionController extends Controller
{
    public function __construct(private DistributionService $service) {}

    public function index(Request $request)
    {
        $this->authorize('view distributions');

        $user        = auth()->user();
        $warehouseId = session('active_warehouse_id');

        $query = Distribution::with(['fromWarehouse', 'toWarehouse', 'materialRequest', 'creator', 'items.tool']);

        // Non-admin: wajib scope ke warehouse yang dimiliki user
        if (!$user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan'])) {
            $userWhIds = $user->accessibleWarehouseIds();
            $query->where(function ($q) use ($userWhIds) {
                $q->whereIn('from_warehouse_id', $userWhIds)
                  ->orWhereIn('to_warehouse_id', $userWhIds);
            });
        } elseif ($warehouseId) {
            // Admin: filter opsional berdasarkan active warehouse session
            $query->where(function ($q2) use ($warehouseId) {
                $q2->where('from_warehouse_id', $warehouseId)
                   ->orWhere('to_warehouse_id', $warehouseId);
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->search) {
            $query->where('distribution_number', 'like', "%{$request->search}%");
        }

        $distributions = $query->latest()->paginate(15)->withQueryString();

        return view('distributions.index', compact('distributions'));
    }

    public function create(Request $request)
    {
        $this->authorize('create distributions');
        $user = Auth::user();
        $accessibleWarehouses = $this->accessibleWarehouses();
        $originWarehouse = $accessibleWarehouses->firstWhere('is_central', true) ?? $accessibleWarehouses->first();
        // Seluruh gudang aktif tersedia sebagai pilihan tujuan pengiriman
        $warehouses = Warehouse::where('is_active', true)->orderByRaw('is_central DESC')->orderBy('name')->get();

        // 1. Permintaan Material (MR) yang valid untuk dikirim via Surat Jalan:
        // MR harus diajukan oleh si peminta/penerima (to_warehouse_id) kepada gudang sumber penyedia (from_warehouse_id).
        // Gudang pengirim tidak memproses MR yang diajukan oleh dirinya sendiri ke pihak lain.
        $accessibleWarehouseIds = $user->accessibleWarehouseIds();

        $mrQuery = \App\Models\MaterialRequest::with([
            'items.material.unit',
            'items.material.category',
            'fromWarehouse',
            'toWarehouse',
            'requestedBy',
            'approvedBy',
        ])
        ->whereIn('status', ['submitted', 'approved', 'partially_fulfilled']);

        if (!$user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan'])) {
            // Non-admin pusat: hanya dapat memproses MR yang meminta barang ke gudang miliknya (from_warehouse_id)
            // dan bukan MR yang diminta oleh gudang miliknya sendiri (to_warehouse_id)
            $mrQuery->whereIn('from_warehouse_id', $accessibleWarehouseIds)
                    ->whereNotIn('to_warehouse_id', $accessibleWarehouseIds);
        }

        $materialRequests = $mrQuery->orderBy('id', 'desc')
            ->get()
            ->filter(function ($mr) {
                return $mr->items->contains(function ($it) {
                    $approved = (float) $it->qty_approved > 0 ? (float) $it->qty_approved : (float) $it->qty_requested;
                    $inTransit = (float) $it->qty_in_transit;
                    $received = (float) $it->qty_received;
                    return max(0, $approved - $inTransit - $received) > 0;
                });
            })
            ->values();

        $mrsFormatted = $materialRequests->map(function ($mr) {
            $items = [];
            foreach ($mr->items as $it) {
                $approved = (float) $it->qty_approved > 0 ? (float) $it->qty_approved : (float) $it->qty_requested;
                $inTransit = (float) $it->qty_in_transit;
                $received = (float) $it->qty_received;
                $remaining = max(0, $approved - $inTransit - $received);
                if ($remaining <= 0) continue;

                $items[] = [
                    'material_id'      => $it->material_id,
                    'name'             => $it->displayName(),
                    'code'             => $it->material?->code ?? $it->material?->sku ?? '',
                    'unit'             => $it->displayUnit(),
                    'category'         => $it->material?->category?->name ?? 'Material Umum',
                    'qty_approved'     => $approved,
                    'qty_received'     => $received,
                    'qty_in_transit'   => $inTransit,
                    'qty_fulfilled'    => $received, // backfill
                    'remaining'        => $remaining,
                    'is_custom'        => $it->isCustom(),
                    'custom_item_name' => $it->custom_item_name,
                    'custom_item_unit' => $it->custom_item_unit,
                ];
            }

            $statusLabels = [
                'submitted'           => 'Menunggu Persetujuan',
                'approved'            => 'Disetujui',
                'partially_fulfilled' => 'Terkirim Sebagian',
            ];

            return [
                'id'                => $mr->id,
                'number'            => $mr->request_number,
                'requester'         => $mr->requestedBy?->name ?? 'User Proyek',
                'from_warehouse_id' => $mr->from_warehouse_id, // Asal kirim = Gudang Sumber Penyedia
                'to_warehouse_id'   => $mr->to_warehouse_id,   // Tujuan kirim = Gudang Pemohon (Yang Minta)
                'from_warehouse'    => $mr->fromWarehouse?->name ?? 'Gudang Sumber',
                'to_warehouse'      => $mr->toWarehouse?->name ?? 'Gudang Pemohon',
                'from_is_central'   => (bool) ($mr->fromWarehouse?->is_central ?? false),
                'to_is_central'     => (bool) ($mr->toWarehouse?->is_central ?? false),
                'status'            => $mr->status,
                'status_label'      => $statusLabels[$mr->status] ?? $mr->status,
                'date'              => $mr->created_at?->format('d/m/Y') ?? '',
                'items'             => $items,
            ];
        })->values();

        // 2. Peminjaman Alat (ToolLoan / ToolAssignment) aktif / disetujui
        $toolLoans = \App\Models\ToolLoan::with([
            'items.tool.category',
            'fromWarehouse',
            'assignedBy',
            'approvedBy',
        ])
        ->whereIn('status', ['pending', 'active'])
        ->orderBy('id', 'desc')
        ->get();

        $tasFormatted = [];
        foreach ($toolLoans as $loan) {
            $items = [];
            foreach ($loan->items as $item) {
                $items[] = [
                    'id'               => $item->id,
                    'tool_id'          => $item->tool_id,
                    'tool_name'        => $item->tool?->name ?? 'Alat Kerja',
                    'tool_code'        => $item->tool?->code ?? '',
                    'category'         => $item->tool?->category?->name ?? 'Peralatan Kerja',
                    'quantity'         => (int) $item->quantity,
                    'from_warehouse_id'=> $loan->from_warehouse_id,
                    'from_warehouse'   => $loan->fromWarehouse?->name ?? 'Gudang',
                ];
            }
            $tasFormatted[] = [
                'id'                => $loan->id,
                'number'            => $loan->loan_number,
                'borrower'          => $loan->borrower_name,
                'location'          => $loan->location_name,
                'from_warehouse_id' => $loan->from_warehouse_id,
                'from_warehouse'    => $loan->fromWarehouse?->name ?? 'Gudang Pusat',
                'status'            => $loan->status,
                'date'              => $loan->created_at?->format('d/m/Y') ?? '',
                'items'             => $items,
            ];
        }
        $tasFormatted = collect($tasFormatted)->values();

        // URL Query Pre-selections
        $selectedMrId = $request->query('material_request_id');
        $selectedLoanId = $request->query('tool_loan_id');
        if (!$selectedLoanId && $request->query('tool_assignment_id')) {
            $assignment = \App\Models\ToolAssignment::find($request->query('tool_assignment_id'));
            $selectedLoanId = $assignment?->tool_loan_id;
        }

        // Eager load category, unit, inventories for materials
        $materials = \App\Models\Material::with(['unit', 'category', 'inventories'])
            ->orderBy('name')
            ->get();

        $materialsData = $materials->map(function ($m) {
            $stocks = [];
            foreach ($m->inventories as $inv) {
                $stocks[$inv->warehouse_id] = (float) $inv->quantity;
            }
            return [
                'id'          => $m->id,
                'name'        => $m->name . ($m->type ? " [{$m->type}]" : ''),
                'code'        => $m->code ?? $m->sku ?? '',
                'unit'        => $m->unit?->abbreviation ?? 'pcs',
                'category'    => $m->category?->name ?? 'Material Umum',
                'stocks'      => $stocks,
                'total_stock' => (float) $m->inventories->sum('quantity'),
            ];
        })->sortBy([['category', 'asc'], ['name', 'asc']])->values();

        $materialsGrouped = $materialsData->groupBy('category')->sortKeys();

        // Eager load category and inventories for tools
        $accessibleWarehouseIds = $user->accessibleWarehouseIds();
        $tools = Tool::with(['category', 'inventories'])
            ->whereHas('inventories', fn($q) => $q->whereIn('warehouse_id', $accessibleWarehouseIds))
            ->orderBy('name')
            ->get()
            ->unique('id');

        if ($tools->isEmpty()) {
            $tools = Tool::with(['category', 'inventories'])->where('is_active', true)->orderBy('name')->get();
        }

        $toolsData = $tools->map(function ($t) {
            $stocks = [];
            foreach ($t->inventories as $inv) {
                $stocks[$inv->warehouse_id] = (int) $inv->stock_available;
            }
            return [
                'id'          => $t->id,
                'name'        => $t->name . ($t->serial_number ? " (S/N: {$t->serial_number})" : ''),
                'code'        => $t->code ?? '',
                'unit'        => 'unit',
                'category'    => $t->category?->name ?? 'Peralatan Kerja',
                'stocks'      => $stocks,
                'total_stock' => (int) ($t->stock_available ?? 0),
            ];
        })->sortBy([['category', 'asc'], ['name', 'asc']])->values();

        $toolsGrouped = $toolsData->groupBy('category')->sortKeys();
        $toolsForDropdown = $toolsData;

        return view('distributions.create', compact(
            'materialRequests', 'warehouses', 'originWarehouse', 'materials',
            'tools', 'toolsForDropdown', 'materialsData', 'materialsGrouped',
            'toolsData', 'toolsGrouped', 'mrsFormatted', 'tasFormatted',
            'selectedMrId', 'selectedLoanId'
        ));
    }

    public function store(Request $request)
    {
        $this->authorize('create distributions');

        // Normalisasi items jika frontend mengirim string "null", "undefined", atau ""
        if ($request->has('items') && is_array($request->items)) {
            $items = $request->items;
            foreach ($items as $k => $v) {
                if (isset($v['material_id']) && ($v['material_id'] === 'null' || $v['material_id'] === '' || $v['material_id'] === 'undefined')) {
                    $items[$k]['material_id'] = null;
                }
                if (isset($v['tool_id']) && ($v['tool_id'] === 'null' || $v['tool_id'] === '' || $v['tool_id'] === 'undefined')) {
                    $items[$k]['tool_id'] = null;
                }
                if (isset($v['tool_assignment_id']) && ($v['tool_assignment_id'] === 'null' || $v['tool_assignment_id'] === '' || $v['tool_assignment_id'] === 'undefined')) {
                    $items[$k]['tool_assignment_id'] = null;
                }
                if (empty($items[$k]['material_id']) && empty($items[$k]['tool_id']) && !empty($items[$k]['custom_item_name'])) {
                    $items[$k]['type'] = 'custom';
                }
            }
            $request->merge(['items' => $items]);
        }

        $validated = $request->validate([
            'from_warehouse_id'    => 'required|exists:warehouses,id',
            'to_warehouse_id'      => 'required|exists:warehouses,id|different:from_warehouse_id',
            'material_request_id'  => 'nullable|exists:material_requests,id',
            'tool_assignment_ids'  => 'nullable|array',
            'tool_assignment_ids.*'=> 'integer|exists:tool_assignments,id',
            'delivery_date'        => 'required|date',
            'driver_name'          => 'nullable|string|max:150',
            'vehicle_number'       => 'nullable|string|max:30',
            'notes'                => 'nullable|string',
            'items'                      => 'required|array|min:1',
            'items.*.type'               => 'sometimes|in:material,tool,custom',
            'items.*.material_id'        => 'nullable|exists:materials,id',
            'items.*.tool_id'            => 'nullable|exists:tools,id',
            'items.*.tool_assignment_id' => 'nullable|exists:tool_assignments,id',
            'items.*.custom_item_name'   => 'required_if:items.*.type,custom|nullable|string|max:255',
            'items.*.custom_item_unit'   => 'nullable|string|max:50',
            'items.*.quantity'           => 'required|numeric|min:0.01',
        ]);

        $validated['tool_assignment_ids'] = $validated['tool_assignment_ids'] ?? [];

        try {
            $dist = $this->service->create($validated, auth()->id());

            if ($request->wantsJson() || $request->ajax()) {
                $dist->load(['fromWarehouse', 'toWarehouse', 'creator', 'items.material.unit', 'items.tool']);
                return response()->json([
                    'success' => true,
                    'message' => "Surat Jalan #{$dist->distribution_number} berhasil dibuat.",
                    'distribution' => $dist,
                    'redirect_url' => route('distributions.show', $dist)
                ]);
            }

            return redirect()->route('distributions.show', $dist)
                ->with('success', "Surat Jalan #{$dist->distribution_number} berhasil dibuat.");
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(Distribution $distribution)
    {
        $this->authorize('view distributions');
        $distribution->load([
            'fromWarehouse', 'toWarehouse', 'materialRequest', 'creator',
            'items.material.unit', 'items.tool', 'items.toolAssignment'
        ]);

        return view('distributions.show', compact('distribution'));
    }

    public function print(Distribution $distribution)
    {
        $this->authorize('view distributions');
        $distribution->load([
            'fromWarehouse', 'toWarehouse', 'materialRequest.purchaseOrders', 'creator',
            'shippedBy', 'receivedBy',
            'items.material.unit', 'items.tool', 'items.toolAssignment'
        ]);

        return view('distributions.print', compact('distribution'));
    }

    public function ship(Distribution $distribution)
    {
        $this->authorize('ship distributions');

        if (!$distribution->canUserShip(auth()->user())) {
            return redirect()->route('distributions.show', $distribution)
                ->with('error', 'Hanya petugas di gudang asal yang berhak memproses pengiriman Surat Jalan ini.');
        }

        if ($distribution->status !== 'draft') {
            return redirect()->route('distributions.show', $distribution)
                ->with('info', "Surat Jalan #{$distribution->distribution_number} sudah dikirim atau tidak berstatus draft.");
        }

        // Gudang Pusat & Proyek sudah terpisah — ship harus dari gudang asal yang terdaftar, bukan session
        if (!$distribution->fromWarehouse || !$distribution->toWarehouse) {
            return redirect()->route('distributions.show', $distribution)
                ->with('error', 'Gudang asal/tujuan surat jalan tidak ditemukan. Periksa data gudang.');
        }

        if ($distribution->from_warehouse_id === $distribution->to_warehouse_id) {
            return redirect()->route('distributions.show', $distribution)
                ->with('error', 'Gudang asal dan tujuan tidak boleh sama.');
        }

        try {
            $this->service->ship($distribution, auth()->id());

            return redirect()->route('distributions.show', $distribution)
                ->with('success', "Surat jalan #{$distribution->distribution_number} berhasil dikirim dari {$distribution->fromWarehouse->name} ke {$distribution->toWarehouse->name}. Stok Pusat telah dikurangi.");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Distribution ship failed: '.$e->getMessage(), ['distribution_id' => $distribution->id, 'user_id' => auth()->id()]);
            return redirect()->route('distributions.show', $distribution)
                ->with('error', $e->getMessage());
        }
    }

    public function receive(Request $request, Distribution $distribution)
    {
        $this->authorize('receive distributions');

        if (!$distribution->canUserReceive(auth()->user())) {
            return back()->with('error', 'Hanya petugas di gudang tujuan yang berhak menyetujui dan mengonfirmasi penerimaan Surat Jalan ini.');
        }

        $request->validate([
            'items'                          => 'required|array',
            'items.*.distribution_item_id'   => 'required|exists:distribution_items,id',
            'items.*.received_quantity'      => 'required|numeric|min:0',
            'items.*.qty_damaged'            => 'nullable|numeric|min:0',
            'items.*.qty_damaged_or_lost'    => 'nullable|numeric|min:0',
            'items.*.qty_lost'               => 'nullable|numeric|min:0',
        ]);

        try {
            $this->service->receive($distribution, $request->items, auth()->id(), $request->filled('surat_jalan') ? $request->surat_jalan : null);

            return back()->with('success', "Penerimaan Surat Jalan #{$distribution->distribution_number} berhasil dikonfirmasi. Stok telah diperbarui ke inventaris.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengonfirmasi penerimaan: ' . $e->getMessage());
        }
    }

    // ── Helper ────────────────────────────────────────────────────────────

    protected function accessibleWarehouses()
    {
        $user = auth()->user();

        if ($user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan'])) {
            return Warehouse::orderBy('name')->get();
        }

        return Warehouse::whereIn('id', $user->accessibleWarehouseIds())->orderBy('name')->get();
    }
}
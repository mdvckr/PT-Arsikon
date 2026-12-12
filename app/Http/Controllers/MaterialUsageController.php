<?php

namespace App\Http\Controllers;

use App\Exports\WeeklyMaterialUsageExport;
use App\Models\Inventory;
use App\Models\Material;
use App\Models\MaterialUsage;
use App\Models\Warehouse;
use App\Services\MaterialUsageService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class MaterialUsageController extends Controller
{
    protected MaterialUsageService $usageService;

    public function __construct(MaterialUsageService $usageService)
    {
        $this->usageService = $usageService;
    }

    /**
     * Bangun query pemakaian material dengan scoping gudang dan filter request.
     */
    protected function buildFilteredQuery(Request $request)
    {
        $user = auth()->user();
        $query = MaterialUsage::with(['warehouse', 'project', 'issuedBy', 'items.material.unit', 'items.material.category']);

        if (!$user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan'])) {
            $userWarehouseIds = $user->accessibleWarehouseIds();
            $query->whereIn('warehouse_id', $userWarehouseIds);
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('usage_number', 'like', "%{$search}%")
                  ->orWhere('recipient_name', 'like', "%{$search}%")
                  ->orWhere('job_section', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('items', function ($itemQ) use ($search) {
                      $itemQ->where('custom_item_name', 'like', "%{$search}%")
                            ->orWhereHas('material', fn($matQ) => $matQ->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
                  });
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate('usage_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('usage_date', '<=', $request->end_date);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $this->authorize('view material usages');

        $user = auth()->user();
        $usages = $this->buildFilteredQuery($request)
            ->latest('usage_date')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        // Group collection by Week -> Day for structured view
        $groupedUsages = $usages->getCollection()->groupBy(function ($usage) {
            $cDate = Carbon::parse($usage->usage_date);
            $wNum = $cDate->isoWeek();
            $start = $cDate->copy()->startOfWeek(Carbon::MONDAY)->translatedFormat('d M Y');
            $end   = $cDate->copy()->endOfWeek(Carbon::SUNDAY)->translatedFormat('d M Y');
            return "Minggu Ke-{$wNum} ({$start} - {$end})";
        })->map(function ($weekItems) {
            return $weekItems->groupBy(function ($usage) {
                return Carbon::parse($usage->usage_date)->translatedFormat('l, d F Y');
            });
        });

        $warehouses = $user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan'])
            ? Warehouse::orderBy('name')->get()
            : Warehouse::whereIn('id', $user->accessibleWarehouseIds())->orderBy('name')->get();

        return view('material-usages.index', compact('usages', 'groupedUsages', 'warehouses'));
    }

    public function exportWeekly(Request $request)
    {
        $this->authorize('view material usages');

        $validated = $request->validate([
            'week_start' => 'required|date',
            'week_end'   => 'required|date|after_or_equal:week_start',
        ]);

        $weekStart = Carbon::parse($validated['week_start'])->startOfDay();
        $weekEnd   = Carbon::parse($validated['week_end'])->endOfDay();
        $isoWeek   = $weekStart->isoWeek();

        $usages = $this->buildFilteredQuery($request)
            ->whereDate('usage_date', '>=', $weekStart->toDateString())
            ->whereDate('usage_date', '<=', $weekEnd->toDateString())
            ->orderBy('usage_date')
            ->orderBy('id')
            ->get();

        $warehouseLabel = 'Semua Gudang';
        if ($request->filled('warehouse_id')) {
            $warehouseLabel = Warehouse::find($request->warehouse_id)?->name ?? 'Semua Gudang';
        }

        $filename = "pemakaian-material-minggu-{$isoWeek}-{$weekStart->format('Ymd')}.xlsx";

        return Excel::download(
            new WeeklyMaterialUsageExport($usages, $weekStart, $weekEnd, $isoWeek, $warehouseLabel),
            $filename
        );
    }

    public function create()
    {
        $this->authorize('create material usages');

        $user = auth()->user();
        $warehouses = $user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan'])
            ? Warehouse::orderBy('name')->get()
            : Warehouse::whereIn('id', $user->accessibleWarehouseIds())->orderBy('name')->get();

        $activeWarehouseId = request('warehouse_id') ?? session('active_warehouse_id') ?? $user->activeWarehouse()?->id;
        $selectedWarehouse = Warehouse::find($activeWarehouseId);

        if (!$selectedWarehouse || (!$user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan']) && !$user->hasAccessToWarehouse($selectedWarehouse))) {
            $selectedWarehouse = $warehouses->first();
        }

        // Get all active materials with their stock in this warehouse
        $materialsData = [];
        $materialsGrouped = collect();
        $categoriesWithStock = [];
        if ($selectedWarehouse) {
            $inventoryItems = Inventory::where('warehouse_id', $selectedWarehouse->id)
                ->with(['material.unit', 'material.category'])
                ->get();

            $materialsData = $inventoryItems
                ->filter(fn($inv) => $inv->material && $inv->material->is_active)
                ->map(function ($inv) {
                    $m = $inv->material;
                    $catName = $m->category?->name ?? 'UMUM';
                    $kelompok = !empty($m->type) ? $m->type : ($m->category?->name ?? 'Material Umum');
                    return [
                        'id'            => $m->id,
                        'name'          => $m->name,
                        'code'          => $m->code ?? $m->sku ?? '',
                        'sku'           => $m->sku ?? ($m->code ?? ''),
                        'stock'         => (float) $inv->quantity,
                        'unit'          => $m->unit?->abbreviation ?? 'unit',
                        'category'      => $catName,
                        'category_id'   => $m->category_id,
                        'category_name' => $catName,
                        'category_code' => $m->category?->code ?? 'GEN',
                        'type'          => $kelompok,
                        'brand'         => $m->brand ?? '',
                        'size'          => $m->size ?? '',
                    ];
                })
                ->sortBy(fn($item) => $item['category_name'] . ' ' . $item['type'] . ' ' . $item['name'])
                ->values()
                ->toArray();

            $materialsGrouped = collect($materialsData)->groupBy('category_name')->sortKeys();

            $materialsHierarchy = collect($materialsData)
                ->groupBy('category_name')
                ->map(fn($catItems) => $catItems->groupBy('type'));

            $categoriesWithStock = collect($materialsData)
                ->groupBy('category_name')
                ->map(fn($items, $cat) => [
                    'name'  => $cat,
                    'count' => $items->count(),
                ])
                ->sortBy('name')
                ->values()
                ->toArray();
        }

        $mrQuery = \App\Models\MaterialRequest::whereIn('status', ['approved', 'partially_fulfilled'])
            ->with(['items.material.unit', 'items.material.category', 'fromWarehouse', 'toWarehouse', 'requestedBy', 'approvedBy']);

        if ($selectedWarehouse) {
            $mrQuery->where(function ($q) use ($selectedWarehouse) {
                $q->where('from_warehouse_id', $selectedWarehouse->id)
                  ->orWhere('to_warehouse_id', $selectedWarehouse->id);
            });
        }

        $approvedMRs = $mrQuery->orderBy('id', 'desc')->get();

        return view('material-usages.create', compact('warehouses', 'selectedWarehouse', 'materialsData', 'materialsGrouped', 'materialsHierarchy', 'categoriesWithStock', 'approvedMRs'));
    }

    public function getMRDetails(Request $request, \App\Models\MaterialRequest $materialRequest)
    {
        $warehouseId = $request->query('warehouse_id');

        $materialRequest->load([
            'items.material.unit',
            'items.material.category',
            'fromWarehouse',
            'toWarehouse',
            'requestedBy',
            'approvedBy',
        ]);

        $stocks = [];
        if ($warehouseId) {
            $materialIds = $materialRequest->items->pluck('material_id')->toArray();
            $stocks = Inventory::where('warehouse_id', $warehouseId)
                ->whereIn('material_id', $materialIds)
                ->pluck('quantity', 'material_id')
                ->toArray();
        }

        $items = $materialRequest->items->map(function ($item) use ($stocks) {
            $approved = (float) $item->qty_approved;
            $received = (float) $item->qty_received;
            $issued   = (float) $item->qty_issued;
            $remaining = max(0, $received - $issued);
            $stock = isset($stocks[$item->material_id]) ? (float) $stocks[$item->material_id] : 0.0;

            return [
                'id'            => $item->id,
                'material_id'   => $item->material_id,
                'name'          => $item->material?->name ?? '-',
                'code'          => $item->material?->code ?? '-',
                'category'      => $item->material?->category?->name ?? 'Umum',
                'unit'          => $item->material?->unit?->abbreviation ?? 'unit',
                'qty_requested' => (float) $item->qty_requested,
                'qty_approved'  => $approved,
                'qty_received'  => $received,
                'qty_issued'    => $issued,
                'qty_fulfilled' => $issued, // backfill
                'qty_remaining' => $remaining,
                'stock'         => $stock,
                'max_allowed'   => min($remaining, $stock),
                'notes'         => $item->notes,
            ];
        });

        return response()->json([
            'id'             => $materialRequest->id,
            'request_number' => $materialRequest->request_number,
            'status'         => $materialRequest->status,
            'requested_by'   => $materialRequest->requestedBy?->name ?? '-',
            'approved_by'    => $materialRequest->approvedBy?->name ?? '-',
            'from_warehouse' => $materialRequest->fromWarehouse?->name ?? '-',
            'to_warehouse'   => $materialRequest->toWarehouse?->name ?? '-',
            'created_at'     => $materialRequest->created_at ? $materialRequest->created_at->format('d/m/Y') : '-',
            'notes'          => $materialRequest->notes,
            'items'          => $items,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create material usages');

        // Saring item yang memiliki kuantitas > 0 agar baris stok yang tidak diisi kuantitasnya tidak memicu error validasi
        if ($request->has('items') && is_array($request->items)) {
            $filteredItems = array_values(array_filter($request->items, function ($it) {
                return isset($it['quantity']) && is_numeric($it['quantity']) && (float) $it['quantity'] > 0;
            }));
            $request->merge(['items' => $filteredItems]);
        }

        $validated = $request->validate([
            'warehouse_id'        => 'required|exists:warehouses,id',
            'material_request_id' => 'nullable|exists:material_requests,id',
            'recipient_name'      => 'required|string|max:255',
            'job_section'         => 'nullable|string|max:255',
            'usage_date'          => 'required|date',
            'notes'               => 'nullable|string',
            'items'                    => 'required|array|min:1',
            'items.*.material_id'      => 'required|exists:materials,id',
            'items.*.quantity'         => 'required|numeric|min:0.01',
            'items.*.notes'            => 'nullable|string|max:255',
        ], [
            'items.*.material_id.required' => 'Pemakaian material hanya dapat memilih material yang terdaftar di inventori gudang (tidak diperbolehkan item custom).',
        ]);

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

        // Check user access to this warehouse
        if (!auth()->user()->hasAccessToWarehouse($warehouse)) {
            return back()->withInput()->withErrors(['warehouse_id' => 'Anda tidak memiliki akses ke gudang ini.']);
        }

        try {
            $usage = $this->usageService->createUsage($warehouse, auth()->user(), $validated);

            return redirect()->route('material-usages.show', $usage)
                ->with('success', "Pengeluaran material #{$usage->usage_number} berhasil dicatat & stok telah diperbarui.");
        } catch (Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(MaterialUsage $materialUsage)
    {
        $this->authorize('view material usages');

        $user = auth()->user();
        if ($materialUsage->warehouse && !$user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan']) && !$user->hasAccessToWarehouse($materialUsage->warehouse)) {
            abort(403, 'Anda tidak memiliki akses ke data pemakaian material di gudang ini.');
        }

        $materialUsage->load(['warehouse', 'project', 'issuedBy', 'materialRequest.requestedBy', 'materialRequest.approvedBy', 'items.material.unit', 'items.material.category', 'cancelledBy']);

        return view('material-usages.show', compact('materialUsage'));
    }

    public function print(MaterialUsage $materialUsage)
    {
        $this->authorize('view material usages');

        $user = auth()->user();
        if ($materialUsage->warehouse && !$user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan']) && !$user->hasAccessToWarehouse($materialUsage->warehouse)) {
            abort(403, 'Anda tidak memiliki akses ke data pemakaian material di gudang ini.');
        }

        $materialUsage->load(['warehouse', 'project', 'issuedBy', 'materialRequest.requestedBy', 'materialRequest.approvedBy', 'items.material.unit']);

        return view('material-usages.print', compact('materialUsage'));
    }

    public function cancel(Request $request, MaterialUsage $materialUsage)
    {
        $this->authorize('cancel material usages');

        $user = auth()->user();
        if ($materialUsage->warehouse && !$user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan']) && !$user->hasAccessToWarehouse($materialUsage->warehouse)) {
            abort(403, 'Anda tidak memiliki akses ke data pemakaian material di gudang ini.');
        }

        $request->validate([
            'cancellation_reason' => 'required|string|max:500',
        ]);

        try {
            $this->usageService->cancelUsage(
                $materialUsage,
                auth()->user(),
                $request->cancellation_reason
            );

            return back()->with('success', "Pengeluaran material #{$materialUsage->usage_number} berhasil dibatalkan. Stok telah dikembalikan ke gudang.");
        } catch (Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}

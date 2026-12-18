<?php

namespace App\Http\Controllers;

use App\Models\PurchaseReceipt;
use App\Models\PurchaseOrder;
use App\Models\Project;
use App\Models\ProjectBalanceLog;
use App\Models\Supplier;
use App\Models\Material;
use App\Services\SecureUploadService;
use App\Exports\WeeklyPurchaseReceiptExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseReceiptController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('view purchase receipts');

        $query = PurchaseReceipt::with(['purchaseOrder', 'project', 'supplier', 'creator', 'items']);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('receipt_number', 'like', "%{$request->search}%")
                  ->orWhere('day_label', 'like', "%{$request->search}%");
            });
        }

        if ($request->po_id) {
            $query->where('purchase_order_id', $request->po_id);
        }

        if ($request->project_id) {
            $query->where('project_id', $request->project_id);
        }

        if ($request->payment_status) {
            if ($request->payment_status === 'deficit') {
                $query->where('payment_status', 'paid')->where('balance_shortage', '>', 0);
            } else {
                $query->where('payment_status', $request->payment_status);
            }
        }

        if ($request->date) {
            $query->whereDate('receipt_date', $request->date);
        }

        // Scope to user's assigned projects if Admin Pengadaan Proyek
        $user = auth()->user();
        $isRoleAdminPOProyek = $user && $user->hasAnyRole(['Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', 'Admin Pengadaan Proyek']) && !$user->hasAnyRole(['Admin Pusat', 'Admin Pengadaan', 'Admin Pengadaan', 'Owner', 'Super Admin']);
        $userProjectIds = $isRoleAdminPOProyek ? $user->warehouses()->whereNotNull('project_id')->pluck('project_id')->filter()->unique()->toArray() : [];

        if ($isRoleAdminPOProyek) {
            if (!empty($userProjectIds)) {
                $query->whereIn('project_id', $userProjectIds);
                $projects = Project::whereIn('id', $userProjectIds)->orderBy('name')->get();
            } else {
                $query->where('created_by', $user->id);
                $projects = Project::where('id', 0)->get();
            }
        } else {
            $projects = Project::orderBy('name')->get();
        }

        $receipts = $query->latest('receipt_date')->latest('id')->paginate(30)->withQueryString();

        $receipts->getCollection()->transform(function ($item) {
            $deficit = 0.0;
            if ($item->payment_status === 'paid' && !$item->is_talangan && $item->settlement_source !== 'central_payment') {
                if ((float) $item->balance_shortage > 0) {
                    $deficit = min((float) $item->total_amount, (float) $item->balance_shortage);
                } else {
                    $bal = $this->calculateSingleReceiptBalances($item);
                    if (($bal['saldoSisa'] ?? 0) < 0) {
                        $deficit = min((float) $item->total_amount, abs((float) $bal['saldoSisa']));
                    }
                }
            }
            $item->computed_deficit = round($deficit, 2);
            return $item;
        });

        // Group per minggu, di dalamnya group per hari
        $groupedWeeks = $receipts->getCollection()->groupBy(function ($item) {
            if (!$item->receipt_date) return 'no-date';
            $year = $item->receipt_date->isoWeekYear();
            $week = str_pad($item->receipt_date->isoWeek(), 2, '0', STR_PAD_LEFT);
            return "{$year}-W{$week}";
        })->map(function ($weekItems, $weekKey) {
            $firstItem = $weekItems->first();
            $date = $firstItem->receipt_date;

            if ($date) {
                $startOfWeek = $date->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
                $endOfWeek   = $date->copy()->endOfWeek(\Carbon\Carbon::SUNDAY);
                $weekNumber  = $date->isoWeek();
                $weekLabel   = 'Minggu ke-' . $weekNumber . ' (' . $startOfWeek->translatedFormat('d M Y') . ' — ' . $endOfWeek->translatedFormat('d M Y') . ')';
                $weekSubLabel = 'Periode 1 Minggu (' . $startOfWeek->format('d M') . ' s/d ' . $endOfWeek->format('d M Y') . ')';
            } else {
                $startOfWeek = null;
                $endOfWeek   = null;
                $weekNumber  = null;
                $weekLabel   = 'Tanpa Tanggal';
                $weekSubLabel = '';
            }

            // Group by Day (Y-m-d)
            $days = $weekItems->groupBy(function ($item) {
                return $item->receipt_date ? $item->receipt_date->format('Y-m-d') : 'no-date';
            })->map(function ($dayItems, $dayKey) {
                $firstDayItem = $dayItems->first();
                $dayDate = $firstDayItem->receipt_date;

                return (object) [
                    'date_key'   => $dayKey,
                    'date_label' => $dayDate ? $dayDate->translatedFormat('l, d F Y') : 'Tanpa Tanggal',
                    'day_name'   => $dayDate ? $dayDate->translatedFormat('l') : '-',
                    'total'      => (float) $dayItems->where('payment_status', 'paid')->sum('total_amount'),
                    'count'      => $dayItems->count(),
                    'receipts'   => $dayItems,
                ];
            });

            return (object) [
                'week_key'    => $weekKey,
                'week_number' => $weekNumber,
                'week_label'  => $weekLabel,
                'start_date'  => $startOfWeek,
                'end_date'    => $endOfWeek,
                'total'       => (float) $weekItems->where('payment_status', 'paid')->sum('total_amount'),
                'count'       => $weekItems->count(),
                'days'        => $days,
            ];
        });

        $pos = collect();
        $selectedProject = $request->project_id ? $projects->firstWhere('id', $request->project_id) : null;

        return view('purchase-receipts.index', compact('receipts', 'groupedWeeks', 'projects', 'pos', 'selectedProject'));
    }

    public function create(Request $request)
    {
        $this->authorize('create purchase receipts');

        $user = auth()->user();
        $isRoleAdminPOProyek = $user && $user->hasAnyRole(['Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', 'Admin Pengadaan Proyek']) && !$user->hasAnyRole(['Admin Pusat', 'Admin Pengadaan', 'Admin Pengadaan', 'Owner', 'Super Admin']);
        $userProjectIds = $isRoleAdminPOProyek ? $user->warehouses()->whereNotNull('project_id')->pluck('project_id')->filter()->unique()->toArray() : [];

        if ($isRoleAdminPOProyek && !empty($userProjectIds)) {
            $projects = Project::whereIn('id', $userProjectIds)->orderBy('name')->get();
        } else {
            $projects = Project::orderBy('name')->get();
        }

        $selectedProject = null;
        if ($request->project_id) {
            $selectedProject = $projects->firstWhere('id', $request->project_id);
        }
        if (!$selectedProject && $projects->count() === 1) {
            $selectedProject = $projects->first();
        }
        if (!$selectedProject && $user->activeWarehouse()?->project) {
            $selectedProject = $user->activeWarehouse()->project;
        }
        if (!$selectedProject && $projects->isNotEmpty()) {
            $selectedProject = $projects->first();
        }

        $currentBalance = (float) ($selectedProject?->operational_balance ?? 0);
        $suppliers = Supplier::orderBy('name')->get();
        $materials = Material::with('unit')->orderBy('name')->get();

        return view('purchase-receipts.create', compact(
            'projects',
            'selectedProject',
            'currentBalance',
            'suppliers',
            'materials'
        ));
    }

    public function store(Request $request)
    {
        $this->authorize('create purchase receipts');

        $validated = $request->validate([
            'project_id'            => 'nullable|exists:projects,id',
            'project_name'          => 'nullable|string|max:255',
            'supplier_name'         => 'nullable|string|max:255',
            'receipt_number'        => 'nullable|string|max:100',
            'receipt_date'          => 'required|date',
            'due_date'              => 'nullable|date|after_or_equal:receipt_date',
            'image'                 => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:10240', new \App\Rules\NoExecutableCode()],
            'notes'                 => 'nullable|string',
            'payment_source'        => 'nullable|string|in:project_cash,piutang,personal_advance',
            'paid_by_name'          => 'nullable|string|max:150',
            'items'                 => 'required|array|min:1',
            'items.*.material_id'   => 'nullable|exists:materials,id',
            'items.*.item_type'     => 'nullable|string|max:50',
            'items.*.material_name' => 'nullable|string|max:255',
            'items.*.item_name'     => 'nullable|string|max:255',
            'items.*.unit_name'     => 'nullable|string|max:50',
            'items.*.quantity'      => 'required|numeric|min:0.01',
            'items.*.unit_price'    => 'required|numeric|min:0',
            'items.*.item_discount' => 'nullable|numeric|min:0',
            'items.*.notes'         => 'nullable|string|max:255',
            'global_discount'       => 'nullable|numeric|min:0',
            'shipping_fee'          => 'nullable|numeric|min:0',
            'additional_fee'        => 'nullable|numeric|min:0',
            'additional_fee_notes'  => 'nullable|string|max:255',
        ]);

        $user = auth()->user();
        $isRoleAdminPOProyek = $user && $user->hasAnyRole(['Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', 'Admin Pengadaan Proyek']) && !$user->hasAnyRole(['Admin Pusat', 'Admin Pengadaan', 'Admin Pengadaan', 'Owner', 'Super Admin']);
        $userProjectIds = $isRoleAdminPOProyek ? $user->warehouses()->whereNotNull('project_id')->pluck('project_id')->filter()->unique()->toArray() : [];

        // Project identification
        $projectId = $validated['project_id'] ?? null;
        if (empty($projectId) && !empty($userProjectIds)) {
            $projectId = $userProjectIds[0];
        }
        if (empty($projectId)) {
            $projectId = $user->warehouses()->whereNotNull('project_id')->value('project_id');
        }

        if ($isRoleAdminPOProyek && !empty($userProjectIds) && !in_array($projectId, $userProjectIds)) {
            return back()->withInput()->withErrors(['project_id' => 'Anda hanya berwenang mencatat nota untuk proyek yang ditugaskan kepada Anda.']);
        }

        $project = $projectId ? Project::find($projectId) : null;
        if (!$project) {
            return back()->withInput()->withErrors(['project_id' => 'Proyek wajib dipilih untuk pemotongan saldo kas operasional proyek.']);
        }

        // Calculate zero-trust totals from items and fees
        $itemsSubtotal = 0;
        $processedItems = [];
        foreach ($validated['items'] as $item) {
            $qty = (float) $item['quantity'];
            $price = (float) $item['unit_price'];
            $rawItemTotal = $qty * $price;
            $itemDiscount = isset($item['item_discount']) ? (float) $item['item_discount'] : 0.0;
            if ($itemDiscount < 0) {
                $itemDiscount = 0.0;
            }
            if ($itemDiscount > $rawItemTotal) {
                $itemDiscount = $rawItemTotal;
            }
            $netItemSubtotal = $rawItemTotal - $itemDiscount;
            $itemsSubtotal += $netItemSubtotal;

            $itemType = !empty($item['item_type']) ? trim($item['item_type']) : 'Material';
            $itemName = !empty($item['item_name']) ? $item['item_name'] : (!empty($item['material_name']) ? $item['material_name'] : '-');
            $materialName = !empty($item['material_name']) ? $item['material_name'] : $itemName;

            $processedItems[] = array_merge($item, [
                'item_type'     => $itemType,
                'item_name'     => $itemName,
                'material_name' => $materialName,
                'item_discount' => $itemDiscount,
                'subtotal'      => $netItemSubtotal,
            ]);
        }

        $globalDiscount = isset($validated['global_discount']) ? (float) $validated['global_discount'] : 0.0;
        if ($globalDiscount < 0) {
            $globalDiscount = 0.0;
        }
        if ($globalDiscount > $itemsSubtotal) {
            $globalDiscount = $itemsSubtotal;
        }

        $shippingFee = isset($validated['shipping_fee']) ? (float) $validated['shipping_fee'] : 0.0;
        if ($shippingFee < 0) {
            $shippingFee = 0.0;
        }

        $additionalFee = isset($validated['additional_fee']) ? (float) $validated['additional_fee'] : 0.0;
        if ($additionalFee < 0) {
            $additionalFee = 0.0;
        }

        $grandTotal = ($itemsSubtotal - $globalDiscount) + $shippingFee + $additionalFee;

        if ($grandTotal <= 0) {
            return back()->withInput()->withErrors(['items' => 'Total nominal nota bersih harus lebih besar dari Rp 0.']);
        }

        DB::beginTransaction();
        try {
            // Lock project for update
            $project = Project::where('id', $project->id)->lockForUpdate()->first();
            $balanceBefore = (float) $project->operational_balance;

            $paymentSource = $validated['payment_source'] ?? null;
            $isPiutang = $paymentSource === 'piutang';
            if ($isPiutang || $paymentSource === 'project_cash') {
                $isTalangan = false;
            } elseif ($paymentSource === 'personal_advance') {
                $isTalangan = true;
            } else {
                $isTalangan = !empty($validated['paid_by_name']);
            }
            $effectivePaymentSource = $isPiutang ? 'piutang' : ($isTalangan ? 'personal_advance' : 'project_cash');
            $paidByName = ($isTalangan && !empty($validated['paid_by_name'])) ? trim($validated['paid_by_name']) : null;
            $paymentStatus = 'paid';
            $balanceShortage = 0.0;
            $processedAt = now();
            $processedBy = auth()->id();

            if ($isPiutang) {
                // Pembelian Piutang / Tempo Toko: Saldo kas operasional proyek TIDAK DIPOTONG
                $balanceAfter = $balanceBefore;
                $paymentStatus = 'piutang';
                $processedAt = null;
                $processedBy = null;
            } elseif ($isTalangan) {
                // Dana Talangan Pribadi: Saldo kas operasional proyek TIDAK DIPOTONG
                $balanceAfter = $balanceBefore;
            } else {
                // Kas Operasional Proyek: Memotong saldo kas operasional proyek langsung (diizinkan menjadi minus/defisit)
                $balanceAfter = round($balanceBefore - $grandTotal, 2);
                $balanceShortage = $balanceAfter < 0 ? round(abs($balanceAfter), 2) : 0;
                $project->update(['operational_balance' => $balanceAfter]);
            }

            $imagePath = null;
            if ($request->hasFile('image')) {
                SecureUploadService::validateSafeFile($request->file('image'), 'image');
                $imagePath = $this->handleReceiptUpload($request->file('image'));
            }

            $days = [
                'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
                'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
            ];
            $dayEnglish = date('l', strtotime($validated['receipt_date']));
            $dayLabel = $days[$dayEnglish] ?? $dayEnglish;

            $receipt = PurchaseReceipt::create([
                'purchase_order_id'    => null,
                'project_id'           => $project->id,
                'project_name'         => $project->name,
                'supplier_name'        => $validated['supplier_name'] ?? null,
                'receipt_number'       => $validated['receipt_number'] ?? null,
                'receipt_date'         => $validated['receipt_date'],
                'due_date'             => $isPiutang ? ($validated['due_date'] ?? null) : null,
                'day_label'            => $dayLabel,
                'payment_status'       => $paymentStatus,
                'processed_at'         => $processedAt,
                'processed_by'         => $processedBy,
                'payment_source'       => $effectivePaymentSource,
                'paid_by_name'         => $paidByName,
                'image_path'           => $imagePath,
                'items_subtotal'       => $itemsSubtotal,
                'global_discount'      => $globalDiscount,
                'shipping_fee'         => $shippingFee,
                'additional_fee'       => $additionalFee,
                'additional_fee_notes' => $validated['additional_fee_notes'] ?? null,
                'notes'                => $validated['notes'] ?? null,
                'created_by'           => auth()->id(),
                'total_amount'         => $grandTotal,
                'balance_shortage'     => $balanceShortage,
            ]);

            foreach ($processedItems as $item) {
                $material = !empty($item['material_id']) ? Material::find($item['material_id']) : null;
                $materialName = !empty($item['material_name']) ? trim($item['material_name']) : ($material ? $material->name : null);
                $itemName = !empty($item['item_name']) ? trim($item['item_name']) : ($materialName ?? 'Item Nota');
                if (empty($materialName)) {
                    $materialName = $itemName;
                }
                $unitName = !empty($item['unit_name']) ? trim($item['unit_name']) : ($material?->unit?->symbol ?? 'Bh');

                $receipt->items()->create([
                    'material_id'   => $item['material_id'] ?? null,
                    'item_type'     => $item['item_type'] ?? 'Material',
                    'material_name' => $materialName,
                    'item_name'     => $itemName,
                    'unit_name'     => $unitName,
                    'quantity'      => $item['quantity'],
                    'unit_price'    => $item['unit_price'],
                    'item_discount' => $item['item_discount'],
                    'subtotal'      => $item['subtotal'],
                    'notes'         => $item['notes'] ?? null,
                ]);
            }

            if ($isPiutang) {
                $formattedTotal = number_format($grandTotal, 0, ',', '.');
                $curBalStr = number_format($balanceBefore, 0, ',', '.');
                $dueNote = !empty($receipt->due_date) ? ' (Jatuh tempo: ' . $receipt->due_date->format('d/m/Y') . ')' : '';
                $successMsg = "📝 Nota Pembelian Harian berhasil dicatat dengan status PIUTANG{$dueNote} sebesar Rp {$formattedTotal}! Saldo kas proyek '{$project->name}' TIDAK TERPOTONG (tetap Rp {$curBalStr}).";
                $flashType = 'success';
            } elseif ($isTalangan) {
                $penalang = !empty($receipt->paid_by_name) ? $receipt->paid_by_name : 'Staf Lapangan';
                $curBalStr = number_format($balanceBefore, 0, ',', '.');
                $successMsg = "⚡ Nota Pembelian Harian berhasil dicatat sebagai Talangan Pribadi ({$penalang})! Saldo kas proyek '{$project->name}' TIDAK TERPOTONG (tetap Rp {$curBalStr}). Saldo Top-Up dari Pusat nantinya tetap utuh 100%.";
                $flashType = 'success';
            } elseif ($paymentStatus === 'waiting_balance') {
                $formattedTotal    = number_format($grandTotal, 0, ',', '.');
                $formattedAvail    = number_format($balanceBefore, 0, ',', '.');
                $formattedShortage = number_format($balanceShortage, 0, ',', '.');
                $successMsg = "⏳ Nota berhasil disimpan dengan status MENUNGGU SALDO! Nominal nota Rp {$formattedTotal} melebihi saldo tersedia Rp {$formattedAvail} (Kurang Rp {$formattedShortage}). Saldo kas proyek '{$project->name}' TIDAK DIPOTONG dan tidak menjadi negatif. Nota akan dapat diproses setelah saldo kas mencukupi.";
                $flashType = 'warning';
            } else {
                $logNotes = 'Pembayaran Instan Nota Harian #' . ($receipt->receipt_number ?? $receipt->id) . ($receipt->supplier_name ? ' - Toko: ' . $receipt->supplier_name : '');

                // Record log into ProjectBalanceLog only when project balance is actually deducted
                ProjectBalanceLog::create([
                    'project_id'       => $project->id,
                    'user_id'          => auth()->id(),
                    'type'             => 'payment_deduction',
                    'amount'           => $grandTotal,
                    'balance_before'   => $balanceBefore,
                    'balance_after'    => $balanceAfter,
                    'reference_number' => $receipt->receipt_number ?? "NOTA-{$receipt->id}",
                    'notes'            => $logNotes,
                ]);

                $formattedTotal = number_format($grandTotal, 0, ',', '.');
                $formattedRem   = ($balanceAfter < 0 ? '-Rp ' : 'Rp ') . number_format(abs($balanceAfter), 0, ',', '.');

                if ($balanceAfter < 0) {
                    $successMsg = "⚡ Nota Pembelian Harian berhasil dicatat & TERCATAT (Lunas)! Saldo kas operasional proyek '{$project->name}' terpotong Rp {$formattedTotal} sehingga saldo menjadi defisit ({$formattedRem}).";
                    $flashType = 'warning';
                } else {
                    $successMsg = "⚡ Nota Pembelian Harian berhasil dicatat & TERCATAT (Lunas)! Saldo kas operasional proyek '{$project->name}' otomatis terpotong Rp {$formattedTotal}. Sisa saldo: {$formattedRem}.";
                    $flashType = 'success';
                }
            }

            DB::commit();

            return redirect()->route('purchase-receipts.show', $receipt)
                ->with($flashType, $successMsg);
        } catch (\DomainException $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal menyimpan nota: ' . $e->getMessage());
        }
    }

    public function show(PurchaseReceipt $purchaseReceipt)
    {
        $this->authorize('view purchase receipts');

        $purchaseReceipt->load(['purchaseOrder.payments', 'project', 'supplier', 'creator', 'items.material.unit']);

        $singleBalances = $this->calculateSingleReceiptBalances($purchaseReceipt);
        $saldoAwal = $singleBalances['saldoAwal'];
        $saldoSisa = $singleBalances['saldoSisa'];

        return view('purchase-receipts.show', compact('purchaseReceipt', 'saldoAwal', 'saldoSisa'));
    }

    public function print(PurchaseReceipt $purchaseReceipt)
    {
        $this->authorize('view purchase receipts');

        $purchaseReceipt->load(['purchaseOrder', 'project', 'supplier', 'creator', 'items.material.unit']);

        $singleBalances = $this->calculateSingleReceiptBalances($purchaseReceipt);
        $saldoAwal = $singleBalances['saldoAwal'];
        $saldoSisa = $singleBalances['saldoSisa'];

        return view('purchase-receipts.print', compact('purchaseReceipt', 'saldoAwal', 'saldoSisa'));
    }

    public function printWeekly(PurchaseReceipt $purchaseReceipt)
    {
        $this->authorize('view purchase receipts');

        $date        = $purchaseReceipt->receipt_date ?? now();
        $startOfWeek = $date->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
        $endOfWeek   = $date->copy()->endOfWeek(\Carbon\Carbon::SUNDAY);
        $weekNumber  = $date->isoWeek();

        $project = $purchaseReceipt->project;

        $receipts = PurchaseReceipt::with(['project', 'supplier', 'creator', 'items.material.unit'])
            ->where('project_id', $purchaseReceipt->project_id)
            ->where('payment_status', 'paid')
            ->whereBetween('receipt_date', [$startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d')])
            ->orderBy('receipt_date')
            ->orderBy('id')
            ->get();

        $bulanId = [
            1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
            7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember',
        ];
        $bulanStart = $bulanId[$startOfWeek->month] ?? '';
        $bulanEnd   = $bulanId[$endOfWeek->month]   ?? '';

        $periodLabel  = 'Minggu ke-' . $weekNumber . ' (' . $startOfWeek->format('d') . ' ' . $bulanStart . ' — ' . $endOfWeek->format('d') . ' ' . $bulanEnd . ' ' . $endOfWeek->format('Y') . ')';
        $reportTitle  = 'LAPORAN KAS OPERASIONAL MINGGUAN ' . strtoupper($project?->name ?? '') . ' ' . $startOfWeek->format('Y');
        $reportType   = 'weekly';
        $periodYear   = $date->year;

        $balances = $this->calculatePeriodBalances($project, $startOfWeek, $endOfWeek, (float)$receipts->sum('total_amount'));
        $periodStartBalance = $balances['periodStartBalance'];
        $periodEndBalance   = $balances['periodEndBalance'];

        $backUrl     = route('purchase-receipts.show', $purchaseReceipt);
        $weeklyUrl   = route('purchase-receipts.print-weekly', $purchaseReceipt);
        $monthlyUrl  = route('purchase-receipts.print-monthly', $purchaseReceipt);

        return view('purchase-receipts.print-report', compact(
            'receipts', 'project', 'periodLabel', 'reportTitle', 'reportType',
            'periodYear', 'periodStartBalance', 'periodEndBalance', 'backUrl', 'weeklyUrl', 'monthlyUrl'
        ));
    }

    public function printMonthly(PurchaseReceipt $purchaseReceipt)
    {
        $this->authorize('view purchase receipts');

        $date  = $purchaseReceipt->receipt_date ?? now();
        $month = $date->month;
        $year  = $date->year;

        $startOfMonth = $date->copy()->startOfMonth();
        $endOfMonth   = $date->copy()->endOfMonth();

        $project = $purchaseReceipt->project;

        $receipts = PurchaseReceipt::with(['project', 'supplier', 'creator', 'items.material.unit'])
            ->where('project_id', $purchaseReceipt->project_id)
            ->where('payment_status', 'paid')
            ->whereYear('receipt_date', $year)
            ->whereMonth('receipt_date', $month)
            ->orderBy('receipt_date')
            ->orderBy('id')
            ->get();

        $bulanId = [
            1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
            7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember',
        ];
        $namaBulan = $bulanId[$month] ?? '';

        $periodLabel = $namaBulan . ' ' . $year;
        $reportTitle = 'PENGELUARAN KAS OPERASIONAL ' . strtoupper($project?->name ?? '') . ' BULAN ' . strtoupper($namaBulan) . ' ' . $year;
        $reportType  = 'monthly';
        $periodYear  = $year;

        $balances = $this->calculatePeriodBalances($project, $startOfMonth, $endOfMonth, (float)$receipts->sum('total_amount'));
        $periodStartBalance = $balances['periodStartBalance'];
        $periodEndBalance   = $balances['periodEndBalance'];

        $backUrl    = route('purchase-receipts.show', $purchaseReceipt);
        $weeklyUrl  = route('purchase-receipts.print-weekly', $purchaseReceipt);
        $monthlyUrl = route('purchase-receipts.print-monthly', $purchaseReceipt);

        return view('purchase-receipts.print-report', compact(
            'receipts', 'project', 'periodLabel', 'reportTitle', 'reportType',
            'periodYear', 'periodStartBalance', 'periodEndBalance', 'backUrl', 'weeklyUrl', 'monthlyUrl'
        ));
    }

    public function weeklyReport(Request $request)
    {
        $this->authorize('view purchase receipts');

        $user = auth()->user();
        $isRoleAdminPOProyek = $user && $user->hasAnyRole(['Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', 'Admin Pengadaan Proyek']) && !$user->hasAnyRole(['Admin Pusat', 'Admin Pengadaan', 'Admin Pengadaan', 'Owner', 'Super Admin']);
        $userProjectIds = $isRoleAdminPOProyek ? $user->warehouses()->whereNotNull('project_id')->pluck('project_id')->filter()->unique()->toArray() : [];

        $projectId = $request->project_id;
        if (empty($projectId) && !empty($userProjectIds)) {
            $projectId = $userProjectIds[0];
        }

        $project = null;
        if (!empty($projectId)) {
            $project = Project::find($projectId);
        } elseif (!$request->has('project_id')) {
            $project = Project::orderBy('name')->first();
        }

        if ($request->filled('date')) {
            $date = \Carbon\Carbon::parse($request->date);
        } elseif ($request->filled('year') && $request->filled('week')) {
            $date = \Carbon\Carbon::now()->setISODate((int)$request->year, (int)$request->week);
        } else {
            $date = now();
        }

        $startOfWeek = $date->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
        $endOfWeek   = $date->copy()->endOfWeek(\Carbon\Carbon::SUNDAY);
        $weekNumber  = $date->isoWeek();

        $query = PurchaseReceipt::with(['project', 'supplier', 'creator', 'items.material.unit'])
            ->where('payment_status', 'paid')
            ->whereBetween('receipt_date', [$startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d')]);

        if ($project) {
            $query->where('project_id', $project->id);
        } elseif ($isRoleAdminPOProyek && !empty($userProjectIds)) {
            $query->whereIn('project_id', $userProjectIds);
        }

        $receipts = $query->orderBy('receipt_date')->orderBy('id')->get();

        $bulanId = [
            1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
            7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember',
        ];
        $bulanStart = $bulanId[$startOfWeek->month] ?? '';
        $bulanEnd   = $bulanId[$endOfWeek->month]   ?? '';

        $periodLabel  = 'Minggu ke-' . $weekNumber . ' (' . $startOfWeek->format('d') . ' ' . $bulanStart . ' — ' . $endOfWeek->format('d') . ' ' . $bulanEnd . ' ' . $endOfWeek->format('Y') . ')';
        $projectNameStr = $project ? strtoupper($project->name) : 'SEMUA PROYEK';
        $reportTitle  = 'LAPORAN KAS OPERASIONAL MINGGUAN ' . $projectNameStr . ' ' . $startOfWeek->format('Y');
        $reportType   = 'weekly';
        $periodYear   = $date->year;

        $balances = $this->calculatePeriodBalances($project, $startOfWeek, $endOfWeek, (float)$receipts->sum('total_amount'));
        $periodStartBalance = $balances['periodStartBalance'];
        $periodEndBalance   = $balances['periodEndBalance'];

        $backUrl     = route('purchase-receipts.index', array_filter(['project_id' => $project?->id]));
        $weeklyUrl   = route('purchase-receipts.weekly-report', array_filter(['project_id' => $project?->id, 'year' => $startOfWeek->year, 'week' => $weekNumber]));
        $monthlyUrl  = route('purchase-receipts.monthly-report', array_filter(['project_id' => $project?->id, 'year' => $startOfWeek->year, 'month' => $startOfWeek->month]));

        return view('purchase-receipts.print-report', compact(
            'receipts', 'project', 'periodLabel', 'reportTitle', 'reportType',
            'periodYear', 'periodStartBalance', 'periodEndBalance', 'backUrl', 'weeklyUrl', 'monthlyUrl'
        ));
    }

    public function monthlyReport(Request $request)
    {
        $this->authorize('view purchase receipts');

        $user = auth()->user();
        $isRoleAdminPOProyek = $user && $user->hasAnyRole(['Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', 'Admin Pengadaan Proyek']) && !$user->hasAnyRole(['Admin Pusat', 'Admin Pengadaan', 'Admin Pengadaan', 'Owner', 'Super Admin']);
        $userProjectIds = $isRoleAdminPOProyek ? $user->warehouses()->whereNotNull('project_id')->pluck('project_id')->filter()->unique()->toArray() : [];

        $projectId = $request->project_id;
        if (empty($projectId) && !empty($userProjectIds)) {
            $projectId = $userProjectIds[0];
        }

        $project = null;
        if (!empty($projectId)) {
            $project = Project::find($projectId);
        } elseif (!$request->has('project_id')) {
            $project = Project::orderBy('name')->first();
        }

        $year  = (int) ($request->year ?? now()->year);
        $month = (int) ($request->month ?? ($request->filled('date') ? \Carbon\Carbon::parse($request->date)->month : now()->month));

        $startOfMonth = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endOfMonth   = $startOfMonth->copy()->endOfMonth();

        $query = PurchaseReceipt::with(['project', 'supplier', 'creator', 'items.material.unit'])
            ->where('payment_status', 'paid')
            ->whereYear('receipt_date', $year)
            ->whereMonth('receipt_date', $month);

        if ($project) {
            $query->where('project_id', $project->id);
        } elseif ($isRoleAdminPOProyek && !empty($userProjectIds)) {
            $query->whereIn('project_id', $userProjectIds);
        }

        $receipts = $query->orderBy('receipt_date')->orderBy('id')->get();

        $bulanId = [
            1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
            7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember',
        ];
        $namaBulan = $bulanId[$month] ?? '';

        $periodLabel    = $namaBulan . ' ' . $year;
        $projectNameStr = $project ? strtoupper($project->name) : 'SEMUA PROYEK';
        $reportTitle    = 'PENGELUARAN KAS OPERASIONAL ' . $projectNameStr . ' BULAN ' . strtoupper($namaBulan) . ' ' . $year;
        $reportType     = 'monthly';
        $periodYear     = $year;

        $balances = $this->calculatePeriodBalances($project, $startOfMonth, $endOfMonth, (float)$receipts->sum('total_amount'));
        $periodStartBalance = $balances['periodStartBalance'];
        $periodEndBalance   = $balances['periodEndBalance'];

        $backUrl    = route('purchase-receipts.index', array_filter(['project_id' => $project?->id]));
        $weeklyUrl  = route('purchase-receipts.weekly-report', array_filter(['project_id' => $project?->id, 'year' => $year, 'week' => now()->isoWeek()]));
        $monthlyUrl = route('purchase-receipts.monthly-report', array_filter(['project_id' => $project?->id, 'year' => $year, 'month' => $month]));

        return view('purchase-receipts.print-report', compact(
            'receipts', 'project', 'periodLabel', 'reportTitle', 'reportType',
            'periodYear', 'periodStartBalance', 'periodEndBalance', 'backUrl', 'weeklyUrl', 'monthlyUrl'
        ));
    }

    public function exportWeekly(Request $request)
    {
        $this->authorize('view purchase receipts');

        $user = auth()->user();
        $isRoleAdminPOProyek = $user && $user->hasAnyRole(['Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', 'Admin Pengadaan Proyek', 'Admin Pengadaan Proyek']) && !$user->hasAnyRole(['Admin Pusat', 'Admin Pengadaan', 'Admin Pengadaan', 'Owner', 'Super Admin']);
        $userProjectIds = $isRoleAdminPOProyek ? $user->warehouses()->whereNotNull('project_id')->pluck('project_id')->filter()->unique()->toArray() : [];

        $projectId = $request->project_id;
        if (empty($projectId) && !empty($userProjectIds)) {
            $projectId = $userProjectIds[0];
        }

        $project = null;
        if (!empty($projectId)) {
            $project = Project::find($projectId);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->start_date)->startOfDay();
            $endDate   = \Carbon\Carbon::parse($request->end_date)->endOfDay();
        } elseif ($request->filled('date')) {
            $date = \Carbon\Carbon::parse($request->date);
            $startDate = $date->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->startOfDay();
            $endDate   = $date->copy()->endOfWeek(\Carbon\Carbon::SUNDAY)->endOfDay();
        } elseif ($request->filled('year') && $request->filled('week')) {
            $date = \Carbon\Carbon::now()->setISODate((int)$request->year, (int)$request->week);
            $startDate = $date->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->startOfDay();
            $endDate   = $date->copy()->endOfWeek(\Carbon\Carbon::SUNDAY)->endOfDay();
        } else {
            $startDate = now()->startOfWeek(\Carbon\Carbon::MONDAY)->startOfDay();
            $endDate   = now()->endOfWeek(\Carbon\Carbon::SUNDAY)->endOfDay();
        }

        $query = PurchaseReceipt::with(['project', 'supplier', 'creator', 'items.material.unit'])
            ->where('payment_status', 'paid')
            ->whereBetween('receipt_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);

        if ($project) {
            $query->where('project_id', $project->id);
        } elseif ($isRoleAdminPOProyek && !empty($userProjectIds)) {
            $query->whereIn('project_id', $userProjectIds);
        }

        $receipts = $query->orderBy('receipt_date')->orderBy('id')->get();

        $balances = $this->calculatePeriodBalances($project, $startDate, $endDate, (float)$receipts->sum('total_amount'));
        $periodStartBalance = $balances['periodStartBalance'];
        $periodEndBalance   = $balances['periodEndBalance'];

        $projectNameSlug = $project ? Str::slug($project->name) : 'semua-proyek';
        $filename = "Rekap-Nota-{$projectNameSlug}-{$startDate->format('Ymd')}-sd-{$endDate->format('Ymd')}.xlsx";

        return Excel::download(new WeeklyPurchaseReceiptExport($receipts, $project, $startDate, $endDate, $periodStartBalance, $periodEndBalance), $filename);
    }

    /**
     * Helper menghitung saldo awal dan saldo sisa untuk nota tunggal.
     */
    protected function calculateSingleReceiptBalances(PurchaseReceipt $purchaseReceipt): array
    {
        if (
            in_array($purchaseReceipt->payment_status, ['waiting_balance', 'piutang'], true)
            || ($purchaseReceipt->payment_status === 'paid' && $purchaseReceipt->settlement_source === 'central_payment')
        ) {
            $currentBalance = $purchaseReceipt->project ? (float) $purchaseReceipt->project->operational_balance : 0.0;
            return [
                'saldoAwal' => $currentBalance,
                'saldoSisa' => $currentBalance,
            ];
        }

        $refNumber = $purchaseReceipt->receipt_number ?: "NOTA-{$purchaseReceipt->id}";
        $balanceLog = ProjectBalanceLog::where('project_id', $purchaseReceipt->project_id)
            ->where(function($q) use ($refNumber, $purchaseReceipt) {
                $q->where('reference_number', $refNumber)
                  ->orWhere('reference_number', "NOTA-{$purchaseReceipt->id}")
                  ->orWhere('notes', 'like', "%#{$refNumber}%")
                  ->orWhere('notes', 'like', "%#{$purchaseReceipt->id}%");
            })
            ->latest('id')
            ->first();

        $saldoAwal = $balanceLog ? (float)$balanceLog->balance_before : (
            $purchaseReceipt->project
                ? (float)$purchaseReceipt->project->operational_balance + (float)$purchaseReceipt->total_amount
                : (float)$purchaseReceipt->total_amount
        );
        $saldoSisa = $balanceLog ? (float)$balanceLog->balance_after : ($saldoAwal - (float)$purchaseReceipt->total_amount);

        return [
            'saldoAwal' => $saldoAwal,
            'saldoSisa' => $saldoSisa,
        ];
    }

    /**
     * Helper menghitung saldo awal dan saldo akhir periode kas proyek.
     */
    protected function calculatePeriodBalances(?Project $project, $startDate, $endDate, float $grandTotal): array
    {
        if (!$project) {
            return ['periodStartBalance' => 0.0, 'periodEndBalance' => 0.0];
        }

        $startStr = $startDate->copy()->startOfDay();
        $endStr   = $endDate->copy()->endOfDay();

        $firstLog = ProjectBalanceLog::where('project_id', $project->id)
            ->whereBetween('created_at', [$startStr, $endStr])
            ->oldest('id')
            ->first();

        $lastLog = ProjectBalanceLog::where('project_id', $project->id)
            ->whereBetween('created_at', [$startStr, $endStr])
            ->latest('id')
            ->first();

        if ($firstLog) {
            $startBal = (float) $firstLog->balance_before;
        } else {
            $priorLog = ProjectBalanceLog::where('project_id', $project->id)
                ->where('created_at', '<', $startStr)
                ->latest('id')
                ->first();
            $startBal = $priorLog ? (float) $priorLog->balance_after : ((float) $project->operational_balance + $grandTotal);
        }

        if ($lastLog) {
            $endBal = (float) $lastLog->balance_after;
        } else {
            $endBal = $startBal - $grandTotal;
        }

        return [
            'periodStartBalance' => $startBal,
            'periodEndBalance'   => $endBal,
        ];
    }

    public function updateStatus(Request $request, PurchaseReceipt $purchaseReceipt)
    {
        $this->authorize('create purchase receipts');

        $validated = $request->validate([
            'payment_status' => 'required|in:unpaid,paid,cancelled',
        ]);

        if ($purchaseReceipt->payment_status === 'waiting_balance' && $validated['payment_status'] === 'paid') {
            return $this->processWaitingBalance($purchaseReceipt);
        }

        if ($purchaseReceipt->payment_status === 'piutang' && $validated['payment_status'] === 'paid') {
            return $this->settlePiutang($request, $purchaseReceipt);
        }

        $purchaseReceipt->update([
            'payment_status' => $validated['payment_status'],
        ]);

        $label = $purchaseReceipt->status_label;
        $noNota = $purchaseReceipt->receipt_number ? "No. {$purchaseReceipt->receipt_number}" : "ID #{$purchaseReceipt->id}";

        return back()->with('success', "Status nota {$noNota} berhasil diubah menjadi: {$label}.");
    }

    /**
     * Pastikan Admin Pengadaan Proyek hanya memproses nota milik proyek yang ditugaskan.
     */
    protected function authorizeProjectScope(PurchaseReceipt $purchaseReceipt): void
    {
        $user = auth()->user();
        $isRoleAdminPOProyek = $user && $user->hasAnyRole(['Admin Pengadaan Proyek']) && !$user->hasAnyRole(['Admin Pusat', 'Admin Pengadaan', 'Owner', 'Super Admin']);
        if ($isRoleAdminPOProyek) {
            $userProjectIds = $user->warehouses()->whereNotNull('project_id')->pluck('project_id')->filter()->unique()->toArray();
            if (!empty($userProjectIds) && !in_array($purchaseReceipt->project_id, $userProjectIds)) {
                abort(403, 'Anda tidak memiliki wewenang memproses nota proyek ini.');
            }
        }
    }

    /**
     * Proses nota berstatus MENUNGGU SALDO ketika saldo kas proyek sudah mencukupi.
     * Menjamin pengurangan saldo bersifat atomik dan hanya dilakukan satu kali.
     */
    public function processWaitingBalance(PurchaseReceipt $purchaseReceipt)
    {
        $this->authorize('create purchase receipts');
        $this->authorizeProjectScope($purchaseReceipt);
        $user = auth()->user();

        DB::beginTransaction();
        try {
            $receipt = PurchaseReceipt::where('id', $purchaseReceipt->id)->lockForUpdate()->firstOrFail();

            if ($receipt->payment_status !== 'waiting_balance') {
                DB::rollBack();
                return back()->with('error', 'Nota ini sudah diproses sebelumnya atau tidak berstatus Menunggu Saldo.');
            }

            if ($receipt->is_talangan) {
                $receipt->update([
                    'payment_status'   => 'paid',
                    'balance_shortage' => 0,
                    'processed_at'     => now(),
                    'processed_by'     => $user->id,
                ]);
                DB::commit();
                return back()->with('success', 'Nota talangan pribadi berhasil ditandai sebagai Tercatat.');
            }

            $project = Project::where('id', $receipt->project_id)->lockForUpdate()->firstOrFail();
            $balanceBefore = (float) $project->operational_balance;
            $amount = (float) $receipt->total_amount;

            if ($balanceBefore < ($amount - 0.001)) {
                $shortage = round($amount - $balanceBefore, 2);
                $receipt->update(['balance_shortage' => $shortage]);
                DB::commit();

                return back()->with('error', 'Saldo kas proyek belum mencukupi! Saldo tersedia: Rp ' . number_format($balanceBefore, 0, ',', '.') . ', Nominal nota: Rp ' . number_format($amount, 0, ',', '.') . ', Kekurangan: Rp ' . number_format($shortage, 0, ',', '.') . '.');
            }

            $balanceAfter = max(0, round($balanceBefore - $amount, 2));
            $project->update(['operational_balance' => $balanceAfter]);

            $logNotes = 'Pelunasan Nota Menunggu Saldo #' . ($receipt->receipt_number ?? $receipt->id) . ($receipt->supplier_name ? ' - Toko: ' . $receipt->supplier_name : '');

            ProjectBalanceLog::create([
                'project_id'       => $project->id,
                'user_id'          => $user->id,
                'type'             => 'payment_deduction',
                'amount'           => $amount,
                'balance_before'   => $balanceBefore,
                'balance_after'    => $balanceAfter,
                'reference_number' => $receipt->receipt_number ?? "NOTA-{$receipt->id}",
                'notes'            => $logNotes,
            ]);

            $receipt->update([
                'payment_status'   => 'paid',
                'balance_shortage' => 0,
                'processed_at'     => now(),
                'processed_by'     => $user->id,
            ]);

            DB::commit();

            return back()->with('success', 'Nota #' . ($receipt->receipt_number ?? $receipt->id) . ' berhasil diproses (TERCATAT). Saldo kas dipotong Rp ' . number_format($amount, 0, ',', '.') . '. Sisa saldo: Rp ' . number_format($balanceAfter, 0, ',', '.') . '.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses nota: ' . $e->getMessage());
        }
    }

    /**
     * Lunasi nota berstatus PIUTANG melalui Kas Operasional Proyek atau Pembayaran Pusat.
     */
    public function settlePiutang(Request $request, PurchaseReceipt $purchaseReceipt)
    {
        $this->authorize('create purchase receipts');
        $this->authorizeProjectScope($purchaseReceipt);

        $validated = $request->validate([
            'settlement_source' => 'nullable|string|in:project_cash,central_payment',
        ]);
        $settlementSource = $validated['settlement_source'] ?? 'project_cash';
        $user = auth()->user();

        DB::beginTransaction();
        try {
            $receipt = PurchaseReceipt::where('id', $purchaseReceipt->id)->lockForUpdate()->firstOrFail();

            if ($receipt->payment_status !== 'piutang') {
                DB::rollBack();
                return back()->with('error', 'Nota ini tidak berstatus Piutang atau sudah dilunasi sebelumnya.');
            }

            $amount = (float) $receipt->total_amount;
            $noNota = $receipt->receipt_number ?? $receipt->id;

            if ($settlementSource === 'central_payment') {
                $receipt->update([
                    'payment_status'    => 'paid',
                    'settlement_source' => 'central_payment',
                    'balance_shortage'  => 0,
                    'processed_at'      => now(),
                    'processed_by'      => $user->id,
                ]);
                DB::commit();

                $projName = $receipt->project?->name ?? $receipt->project_name ?? 'Proyek';
                return back()->with('success', "Pelunasan Piutang Nota #{$noNota} berhasil dicatat sebagai Pembayaran Pusat. Saldo kas proyek '{$projName}' tidak terpotong.");
            }

            $project = Project::where('id', $receipt->project_id)->lockForUpdate()->firstOrFail();
            $balanceBefore = (float) $project->operational_balance;

            $balanceAfter = round($balanceBefore - $amount, 2);
            $project->update(['operational_balance' => $balanceAfter]);

            $logNotes = 'Pelunasan Piutang Nota #' . $noNota . ($receipt->supplier_name ? ' - Toko: ' . $receipt->supplier_name : '');

            ProjectBalanceLog::create([
                'project_id'       => $project->id,
                'user_id'          => $user->id,
                'type'             => 'payment_deduction',
                'amount'           => $amount,
                'balance_before'   => $balanceBefore,
                'balance_after'    => $balanceAfter,
                'reference_number' => $receipt->receipt_number ?? "NOTA-{$receipt->id}",
                'notes'            => $logNotes,
            ]);

            $receipt->update([
                'payment_status'    => 'paid',
                'settlement_source' => 'project_cash',
                'balance_shortage'  => 0,
                'processed_at'      => now(),
                'processed_by'      => $user->id,
            ]);

            DB::commit();

            $formattedRem = ($balanceAfter < 0 ? '-Rp ' : 'Rp ') . number_format(abs($balanceAfter), 0, ',', '.');
            return back()->with('success', "Piutang Nota #{$noNota} berhasil dilunasi via Kas Proyek! Saldo kas dipotong Rp " . number_format($amount, 0, ',', '.') . ". Sisa saldo: {$formattedRem}.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal melunasi piutang nota: ' . $e->getMessage());
        }
    }

    /**
     * Periksa & selesaikan nota berstatus MENUNGGU SALDO secara FIFO ketika saldo kas proyek bertambah.
     * Harus dipanggil di dalam DB::transaction aktif.
     */
    public static function settleWaitingReceiptsForProject(int $projectId, int $userId): array
    {
        $project = Project::where('id', $projectId)->lockForUpdate()->first();
        if (!$project) {
            return ['settled_count' => 0, 'settled_amount' => 0.0];
        }

        $waitingReceipts = PurchaseReceipt::where('project_id', $projectId)
            ->where('payment_status', 'waiting_balance')
            ->where('payment_source', 'project_cash')
            ->orderBy('receipt_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $settledCount = 0;
        $settledAmount = 0.0;

        foreach ($waitingReceipts as $receipt) {
            $currentBalance = (float) $project->operational_balance;
            $amount = (float) $receipt->total_amount;

            if ($currentBalance >= ($amount - 0.001)) {
                $balanceAfter = max(0, round($currentBalance - $amount, 2));
                $project->update(['operational_balance' => $balanceAfter]);

                $logNotes = 'Pelunasan Otomatis Nota Menunggu Saldo #' . ($receipt->receipt_number ?? $receipt->id) . ($receipt->supplier_name ? ' - Toko: ' . $receipt->supplier_name : '');

                ProjectBalanceLog::create([
                    'project_id'       => $project->id,
                    'user_id'          => $userId,
                    'type'             => 'payment_deduction',
                    'amount'           => $amount,
                    'balance_before'   => $currentBalance,
                    'balance_after'    => $balanceAfter,
                    'reference_number' => $receipt->receipt_number ?? "NOTA-{$receipt->id}",
                    'notes'            => $logNotes,
                ]);

                $receipt->update([
                    'payment_status'   => 'paid',
                    'balance_shortage' => 0,
                    'processed_at'     => now(),
                    'processed_by'     => $userId,
                ]);

                $settledCount++;
                $settledAmount += $amount;
            } else {
                $receipt->update([
                    'balance_shortage' => round($amount - $currentBalance, 2),
                ]);
            }
        }

        return [
            'settled_count'  => $settledCount,
            'settled_amount' => $settledAmount,
        ];
    }

    public function destroy(PurchaseReceipt $purchaseReceipt)
    {
        $this->authorize('delete purchase receipts');

        $hasReceivedToWarehouse = $purchaseReceipt->items()->where('qty_received', '>', 0)->exists()
            || $purchaseReceipt->goodsReceipts()->exists();

        if ($hasReceivedToWarehouse) {
            return back()->with('error', 'Nota Pembelian tidak dapat dihapus karena item Material/Alat pada nota ini sudah diproses ke Penerimaan Barang (Goods Receipt) gudang proyek.');
        }

        DB::beginTransaction();
        try {
            $refunded = false;
            // Refund balance only if the receipt actually deducted project cash
            if ($purchaseReceipt->deducted_project_cash && (float)$purchaseReceipt->total_amount > 0 && $purchaseReceipt->project_id) {
                $project = Project::where('id', $purchaseReceipt->project_id)->lockForUpdate()->first();
                if ($project) {
                    $before = (float) $project->operational_balance;
                    $after = $before + (float) $purchaseReceipt->total_amount;
                    $project->update(['operational_balance' => $after]);

                    ProjectBalanceLog::create([
                        'project_id'       => $project->id,
                        'user_id'          => auth()->id(),
                        'type'             => 'topup',
                        'amount'           => (float) $purchaseReceipt->total_amount,
                        'balance_before'   => $before,
                        'balance_after'    => $after,
                        'reference_number' => $purchaseReceipt->receipt_number ?? "VOID-{$purchaseReceipt->id}",
                        'notes'            => 'Pengembalian saldo kas atas penghapusan nota harian #' . ($purchaseReceipt->receipt_number ?? $purchaseReceipt->id),
                    ]);
                    $refunded = true;
                }
            }

            if ($purchaseReceipt->image_path) {
                if (Storage::disk('private')->exists($purchaseReceipt->image_path)) {
                    Storage::disk('private')->delete($purchaseReceipt->image_path);
                } elseif (Storage::disk('local')->exists($purchaseReceipt->image_path)) {
                    Storage::disk('local')->delete($purchaseReceipt->image_path);
                } elseif (Storage::disk('public')->exists($purchaseReceipt->image_path)) {
                    Storage::disk('public')->delete($purchaseReceipt->image_path);
                }
            }
            $purchaseReceipt->delete();

            DB::commit();

            return redirect()->route('purchase-receipts.index')
                ->with('success', $refunded
                    ? 'Nota Pembelian berhasil dihapus dan saldo kas dikembalikan.'
                    : 'Nota Pembelian berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus nota: ' . $e->getMessage());
        }
    }

    /**
     * Handle receipt upload using SecureUploadService (Anti-PHP2Shell, Randomized UUID/Hash, Private Storage).
     */
    protected function handleReceiptUpload($file): string
    {
        return SecureUploadService::processAndStore($file, 'purchase_receipts', 'private');
    }

    /**
     * Tampilkan berkas nota secara aman dari private storage.
     */
    public function file(PurchaseReceipt $purchaseReceipt)
    {
        $this->authorize('view purchase receipts');

        if (!$purchaseReceipt->image_path) {
            abort(404, 'File nota tidak ditemukan.');
        }

        $path = $purchaseReceipt->image_path;
        $disk = null;

        if (Storage::disk('private')->exists($path)) {
            $disk = Storage::disk('private');
        } elseif (Storage::disk('local')->exists($path)) {
            $disk = Storage::disk('local');
        } elseif (Storage::disk('public')->exists($path)) {
            $disk = Storage::disk('public');
        }

        if (!$disk) {
            abort(404, 'Berkas fisik nota tidak ditemukan di server.');
        }

        $mimeType = $disk->mimeType($path) ?: 'application/octet-stream';
        $fileContents = $disk->get($path);

        return response($fileContents, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    }
}


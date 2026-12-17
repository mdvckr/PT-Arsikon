<?php

namespace App\Exports;

use App\Models\Category;
use App\Models\Material;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MaterialTypeGroupExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithCustomStartCell, WithTitle
{
    protected ?Category $category;
    protected ?string $typeName;
    protected ?Warehouse $warehouse;
    protected array $filterWarehouseIds;
    protected ?Collection $cachedRows = null;
    protected array $mergeSpans = [];

    public function __construct(?Category $category, ?string $typeName, ?Warehouse $warehouse, array $filterWarehouseIds = [])
    {
        $this->category = $category;
        $this->typeName = $typeName;
        $this->warehouse = $warehouse;
        $this->filterWarehouseIds = $filterWarehouseIds;
    }

    public function title(): string
    {
        $safeName = $this->typeName ? substr(preg_replace('/[^A-Za-z0-9_\-]/', '_', $this->typeName), 0, 25) : 'Kelompok';
        return 'Rekap ' . $safeName;
    }

    public function startCell(): string
    {
        return 'A6';
    }

    public function collection(): Collection
    {
        if ($this->cachedRows !== null) {
            return $this->cachedRows;
        }

        $query = Material::query()->with([
            'unit',
            'supplier',
            'category',
            'inventories' => function ($iq) {
                if (!empty($this->filterWarehouseIds)) {
                    $iq->whereIn('warehouse_id', $this->filterWarehouseIds);
                }
                $iq->with('warehouse');
            },
            'stockMutations' => function ($smq) {
                if (!empty($this->filterWarehouseIds)) {
                    $smq->whereIn('warehouse_id', $this->filterWarehouseIds);
                }
                $smq->latest();
            },
        ]);

        if ($this->category) {
            $query->where('category_id', $this->category->id);
        }

        if (!empty($this->typeName)) {
            if ($this->typeName === 'Umum / Lainnya') {
                $query->where(function ($q) {
                    $q->whereNull('type')->orWhere('type', '')->orWhere('type', 'Umum / Lainnya');
                });
            } else {
                $query->where('type', $this->typeName);
            }
        }

        $materials = $query->orderBy('name')->get();
        $rows = collect();
        $this->mergeSpans = [];
        $no = 1;
        $currentExcelRow = 7;

        foreach ($materials as $m) {
            $stockSisa = (int) round((float) $m->inventories->sum('quantity'));
            $pemakaian = (int) round((float) abs($m->stockMutations->where('qty_change', '<', 0)->sum('qty_change')));
            $totalIn   = (int) round((float) $m->stockMutations->where('qty_change', '>', 0)->sum('qty_change'));
            $totalStock = $totalIn > 0 ? max($totalIn, $stockSisa + $pemakaian) : ($stockSisa + $pemakaian);

            $stages = $m->getDynamicIncomingStages($this->filterWarehouseIds ?: null);
            if ($stages->isEmpty() && !empty($m->incoming_stages)) {
                $stages = collect($m->incoming_stages);
            }

            $stageItems = [];
            foreach ($stages as $stg) {
                $stageItems[] = [
                    'ref'   => $stg['reference'] ?? ($stg['stage'] ?? 'PO/GR'),
                    'date'  => !empty($stg['date']) ? Carbon::parse($stg['date'])->format('d/m/Y') : '-',
                    'qty'   => (int) round((float) ($stg['received_qty'] ?? ($stg['qty'] ?? 0))),
                    'label' => $stg['status_label'] ?? 'Masuk',
                ];
            }

            if (empty($stageItems)) {
                $stageItems[] = [
                    'ref'   => '-',
                    'date'  => '-',
                    'qty'   => 0,
                    'label' => '-',
                ];
            }

            $startRowForMaterial = $currentExcelRow;
            foreach ($stageItems as $idx => $stgItem) {
                $isFirst = ($idx === 0);
                $rows->push([
                    'no'           => $isFirst ? $no : null,
                    'sku'          => $isFirst ? ($m->sku ?: '-') : null,
                    'name'         => $isFirst ? ($m->name . ($m->size ? " ({$m->size})" : '')) : null,
                    'brand'        => $isFirst ? ($m->brand ?: '-') : null,
                    'supplier'     => $isFirst ? ($m->display_supplier_name ?: '-') : null,
                    'unit'         => $isFirst ? ($m->unit?->code ?? ($m->unit?->name ?? '-')) : null,
                    'stage_ref'    => $stgItem['ref'],
                    'stage_date'   => $stgItem['date'],
                    'stage_qty'    => $stgItem['qty'],
                    'stage_status' => $stgItem['label'],
                    'total_in'     => $isFirst ? $totalStock : null,
                    'pemakaian'    => $isFirst ? $pemakaian : null,
                    'sisa_stock'   => $isFirst ? $stockSisa : null,
                    'status_stock' => $isFirst ? ($stockSisa > 0 ? 'TERSEDIA' : 'HABIS') : null,
                ]);
                $currentExcelRow++;
            }

            if (count($stageItems) > 1) {
                $this->mergeSpans[] = [$startRowForMaterial, $currentExcelRow - 1];
            }
            $no++;
        }

        $this->cachedRows = $rows;
        return $rows;
    }

    public function headings(): array
    {
        return [
            'NO',
            'KODE SKU',
            'NAMA MATERIAL & SPESIFIKASI',
            'MEREK',
            'SUPPLIER',
            'SATUAN',
            'REFERENSI JADWAL (PO / GR)',
            'TGL JADWAL',
            'QTY TAHAP',
            'STATUS KEDATANGAN',
            'TOTAL MASUK',
            'PEMAKAIAN',
            'SISA STOK',
            'STATUS STOK',
        ];
    }

    public function map($row): array
    {
        return [
            $row['no'],
            $row['sku'],
            $row['name'],
            $row['brand'],
            $row['supplier'],
            $row['unit'],
            $row['stage_ref'],
            $row['stage_date'],
            $row['stage_qty'],
            $row['stage_status'],
            $row['total_in'],
            $row['pemakaian'],
            $row['sisa_stock'],
            $row['status_stock'],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $gudangName = $this->warehouse ? $this->warehouse->name : 'Semua Gudang Terdaftar';
        $kelompokName = $this->typeName ?: 'Umum / Lainnya';
        $kategoriName = $this->category ? $this->category->name : 'Semua Kategori';
        $tglEkspor = now()->translatedFormat('d F Y, H:i') . ' WIB';

        // 1. Kop Header Dokumen Resmi PT Arsikon Cipta Karya
        $sheet->mergeCells('A1:N1');
        $sheet->setCellValue('A1', 'PT. ARSIKON CIPTA KARYA');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF1E3A8A'));

        $sheet->mergeCells('A2:N2');
        $sheet->setCellValue('A2', 'LAPORAN REKAPITULASI MATERIAL PER KELOMPOK BARANG');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);

        $sheet->mergeCells('A3:N3');
        $sheet->setCellValue('A3', "Kelompok: {$kelompokName}  |  Kategori: {$kategoriName}  |  Gudang: {$gudangName}");
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(9.5)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF0F172A'));

        $sheet->mergeCells('A4:N4');
        $sheet->setCellValue('A4', "Tanggal Unduh: {$tglEkspor}");
        $sheet->getStyle('A4')->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF64748B'));

        // 2. Table Headings (Row 6)
        $sheet->getStyle('A6:N6')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);
        $sheet->getRowDimension(6)->setRowHeight(26);

        $totalDataRows = $this->cachedRows ? $this->cachedRows->count() : 0;
        $startDataRow = 7;
        $lastDataRow = $startDataRow + max(1, $totalDataRows) - 1;

        if ($totalDataRows > 0) {
            $dataRange = "A{$startDataRow}:N{$lastDataRow}";
            $sheet->getStyle($dataRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFCBD5E1'));
            $sheet->getStyle($dataRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle("A{$startDataRow}:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$startDataRow}:B{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$startDataRow}:F{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H{$startDataRow}:H{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I{$startDataRow}:I{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("I{$startDataRow}:I{$lastDataRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("K{$startDataRow}:M{$lastDataRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("N{$startDataRow}:N{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            foreach ($this->mergeSpans as [$rStart, $rEnd]) {
                foreach (['A', 'B', 'C', 'D', 'E', 'F', 'K', 'L', 'M', 'N'] as $col) {
                    $sheet->mergeCells("{$col}{$rStart}:{$col}{$rEnd}");
                }
            }

            // Summary Row
            $summaryRow = $lastDataRow + 1;
            $sheet->mergeCells("A{$summaryRow}:J{$summaryRow}");
            $sheet->setCellValue("A{$summaryRow}", 'TOTAL REKAPITULASI KELOMPOK:');
            $sheet->setCellValue("K{$summaryRow}", "=SUM(K{$startDataRow}:K{$lastDataRow})");
            $sheet->setCellValue("L{$summaryRow}", "=SUM(L{$startDataRow}:L{$lastDataRow})");
            $sheet->setCellValue("M{$summaryRow}", "=SUM(M{$startDataRow}:M{$lastDataRow})");

            $sheet->getStyle("A{$summaryRow}:N{$summaryRow}")->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEF3C7']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
            ]);
            $sheet->getStyle("A{$summaryRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("K{$summaryRow}:M{$summaryRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getRowDimension($summaryRow)->setRowHeight(22);
        }

        return [];
    }
}

<?php

namespace App\Exports;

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

class WeeklyMaterialUsageExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithCustomStartCell, WithTitle
{
    protected Collection $usages;
    protected Carbon $weekStart;
    protected Carbon $weekEnd;
    protected int $isoWeek;
    protected string $warehouseLabel;
    protected ?Collection $cachedRows = null;

    public function __construct(
        Collection $usages,
        Carbon $weekStart,
        Carbon $weekEnd,
        int $isoWeek,
        string $warehouseLabel = 'Semua Gudang'
    ) {
        $this->usages = $usages;
        $this->weekStart = $weekStart;
        $this->weekEnd = $weekEnd;
        $this->isoWeek = $isoWeek;
        $this->warehouseLabel = $warehouseLabel;
    }

    public function title(): string
    {
        return "Minggu Ke-{$this->isoWeek}";
    }

    public function startCell(): string
    {
        return 'A5';
    }

    public function headings(): array
    {
        return [
            'NO',
            'TANGGAL',
            'NO. PEMAKAIAN',
            'GUDANG / SITE',
            'PROYEK',
            'PEMAKAI',
            'ZONA / PEKERJAAN',
            'KODE MATERIAL',
            'NAMA MATERIAL',
            'KATEGORI',
            'JUMLAH',
            'SATUAN',
            'PETUGAS',
            'STATUS',
            'KETERANGAN',
        ];
    }

    public function collection(): Collection
    {
        if ($this->cachedRows !== null) {
            return $this->cachedRows;
        }

        $rows = collect();
        $no = 1;

        foreach ($this->usages as $usage) {
            $items = $usage->items;
            if ($items->isEmpty()) {
                continue;
            }

            foreach ($items as $item) {
                $isCustom = $item->isCustom();
                $rows->push([
                    'no' => $no++,
                    'date' => Carbon::parse($usage->usage_date)->format('d/m/Y'),
                    'usage_number' => $usage->usage_number,
                    'warehouse' => $usage->warehouse?->name ?? '-',
                    'project' => $usage->project?->name ?? '-',
                    'recipient' => $usage->recipient_name ?? '-',
                    'job_section' => $usage->job_section ?: '-',
                    'code' => $isCustom ? 'CUSTOM' : ($item->material?->sku ?? '-'),
                    'material_name' => $item->displayName(),
                    'category' => $isCustom ? 'Custom' : ($item->material?->category?->name ?? 'Umum'),
                    'quantity' => (float) $item->quantity,
                    'unit' => $item->displayUnit(),
                    'issued_by' => $usage->issuedBy?->name ?? '-',
                    'status' => $usage->status === 'cancelled' ? 'Dibatalkan' : 'Selesai',
                    'notes' => $item->notes ?: ($usage->notes ?: '-'),
                ]);
            }
        }

        $this->cachedRows = $rows;
        return $this->cachedRows;
    }

    public function map($row): array
    {
        return [
            $row['no'],
            $row['date'],
            $row['usage_number'],
            $row['warehouse'],
            $row['project'],
            $row['recipient'],
            $row['job_section'],
            $row['code'],
            $row['material_name'],
            $row['category'],
            $row['quantity'],
            $row['unit'],
            $row['issued_by'],
            $row['status'],
            $row['notes'],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $rowCount = $this->collection()->count();
        $lastRow = max(5, 5 + $rowCount);

        // Title & Subtitle
        $sheet->mergeCells('A1:O1');
        $sheet->setCellValue('A1', 'PT ARSIKON CIPTA KARYA — REKAP PEMAKAIAN MATERIAL MINGGUAN');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '0F172A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->mergeCells('A2:O2');
        $periodText = "Minggu Ke-{$this->isoWeek} ({$this->weekStart->translatedFormat('d M Y')} - {$this->weekEnd->translatedFormat('d M Y')})";
        $sheet->setCellValue('A2', "Periode: {$periodText}   |   Gudang: {$this->warehouseLabel}   |   Total Transaksi: {$this->usages->count()}");
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 10, 'color' => ['rgb' => '475569']],
        ]);

        $sheet->mergeCells('A3:O3');
        $sheet->setCellValue('A3', 'Diekspor pada: ' . now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB');
        $sheet->getStyle('A3')->applyFromArray([
            'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '64748B']],
        ]);

        // Table Header (Row 5)
        $sheet->getStyle('A5:O5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(24);

        if ($rowCount > 0) {
            $sheet->getStyle("A6:O{$lastRow}")->applyFromArray([
                'font' => ['size' => 10, 'color' => ['rgb' => '0F172A']],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']],
                ],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B6:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("K6:K{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("K6:K{$lastRow}")->getNumberFormat()->setFormatCode('#,##0.##');
            $sheet->getStyle("N6:N{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return [];
    }
}

<?php

namespace App\Exports;

use App\Models\MaterialRequest;
use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WeeklyMaterialRequestExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithCustomStartCell
{
    protected Collection $requests;
    protected Carbon $startDate;
    protected Carbon $endDate;
    protected ?Project $project;
    protected ?Collection $cachedRows = null;
    protected array $weekHeaderRows = [];
    protected array $weekSubtotalRows = [];
    protected ?int $grandTotalRow = null;

    public function __construct(
        Collection $requests,
        ?Carbon $startDate = null,
        ?Carbon $endDate = null,
        ?Project $project = null
    ) {
        $this->requests  = $requests;
        $this->startDate = $startDate ?? now('Asia/Jakarta')->startOfWeek(Carbon::MONDAY);
        $this->endDate   = $endDate ?? now('Asia/Jakarta')->endOfWeek(Carbon::SUNDAY);
        $this->project   = $project;
    }

    public function collection(): Collection
    {
        if ($this->cachedRows !== null) {
            return $this->cachedRows;
        }

        $rows = collect();
        $this->weekHeaderRows = [];
        $this->weekSubtotalRows = [];

        $currentRow = 6;

        $grouped = $this->requests->groupBy(function (MaterialRequest $mr) {
            $dt = $mr->created_at ? Carbon::parse($mr->created_at, 'Asia/Jakarta') : Carbon::now('Asia/Jakarta');
            $weekStart = $dt->copy()->startOfWeek(Carbon::MONDAY);
            $weekEnd   = $dt->copy()->endOfWeek(Carbon::SUNDAY);
            $weekNum   = $dt->weekOfMonth;
            return "MINGGU KE-{$weekNum} ({$weekStart->format('d/m/Y')} — {$weekEnd->format('d/m/Y')})";
        });

        $globalIndex = 0;

        foreach ($grouped as $weekLabel => $mrsInWeek) {
            $this->weekHeaderRows[] = $currentRow;
            $rows->push([
                'type'           => 'week_header',
                'no'             => $weekLabel,
                'tanggal'        => '',
                'no_mr'          => '',
                'pemohon'        => '',
                'sumber'         => '',
                'proyek'         => '',
                'item_name'      => '',
                'spec'           => '',
                'qty_requested'  => '',
                'qty_approved'   => '',
                'unit_name'      => '',
                'needed_at'      => '',
                'usage_location' => '',
                'status'         => '',
                'approved_by'    => '',
                'notes'          => '',
            ]);
            $currentRow++;

            foreach ($mrsInWeek as $mr) {
                $globalIndex++;
                $items = $mr->items;
                $dateStr = $mr->created_at ? Carbon::parse($mr->created_at, 'Asia/Jakarta')->format('d/m/Y') : '-';
                $neededStr = $mr->needed_at ? Carbon::parse($mr->needed_at)->format('d/m/Y') : '-';
                $pemohon = $mr->requestedBy?->name ?? '-';
                $sumber = $mr->fromWarehouse?->name ?? 'Pengadaan';
                $proyek = $mr->toWarehouse?->project?->name ?? $mr->toWarehouse?->name ?? '-';
                $approvedBy = $mr->approvedBy?->name ?? '-';
                $statusLabel = self::statusLabel($mr);

                if ($items->isEmpty()) {
                    $rows->push([
                        'type'           => 'data',
                        'no'             => $globalIndex,
                        'tanggal'        => $dateStr,
                        'no_mr'          => $mr->request_number,
                        'pemohon'        => $pemohon,
                        'sumber'         => $sumber,
                        'proyek'         => $proyek,
                        'item_name'      => '(Tidak ada rincian item)',
                        'spec'           => '-',
                        'qty_requested'  => 0,
                        'qty_approved'   => 0,
                        'unit_name'      => '-',
                        'needed_at'      => $neededStr,
                        'usage_location' => '-',
                        'status'         => $statusLabel,
                        'approved_by'    => $approvedBy,
                        'notes'          => $mr->notes ?: '-',
                    ]);
                    $currentRow++;
                    continue;
                }

                foreach ($items as $idx => $item) {
                    $isFirst = $idx === 0;
                    $rows->push([
                        'type'           => 'data',
                        'no'             => $isFirst ? $globalIndex : '',
                        'tanggal'        => $isFirst ? $dateStr : '',
                        'no_mr'          => $isFirst ? $mr->request_number : '',
                        'pemohon'        => $isFirst ? $pemohon : '',
                        'sumber'         => $isFirst ? $sumber : '',
                        'proyek'         => $isFirst ? $proyek : '',
                        'item_name'      => $item->displayName(),
                        'spec'           => $item->specification ?: '-',
                        'qty_requested'  => (float) $item->qty_requested,
                        'qty_approved'   => (float) $item->qty_approved,
                        'unit_name'      => $item->displayUnit(),
                        'needed_at'      => $item->usage_date ? Carbon::parse($item->usage_date)->format('d/m/Y') : $neededStr,
                        'usage_location' => $item->usage_location ?: '-',
                        'status'         => $isFirst ? $statusLabel : '',
                        'approved_by'    => $isFirst ? $approvedBy : '',
                        'notes'          => $item->displayNotes() ?: ($isFirst ? ($mr->notes ?: '-') : '-'),
                    ]);
                    $currentRow++;
                }
            }

            $this->weekSubtotalRows[] = $currentRow;
            $rows->push([
                'type'           => 'week_subtotal',
                'no'             => "TOTAL {$weekLabel}: {$mrsInWeek->count()} PO Lapangan",
                'tanggal'        => '',
                'no_mr'          => '',
                'pemohon'        => '',
                'sumber'         => '',
                'proyek'         => '',
                'item_name'      => '',
                'spec'           => '',
                'qty_requested'  => '',
                'qty_approved'   => '',
                'unit_name'      => '',
                'needed_at'      => '',
                'usage_location' => '',
                'status'         => '',
                'approved_by'    => '',
                'notes'          => '',
            ]);
            $currentRow++;
        }

        if ($this->requests->isNotEmpty()) {
            $this->grandTotalRow = $currentRow;
            $rows->push([
                'type'           => 'grand_total',
                'no'             => "GRAND TOTAL: {$this->requests->count()} PO Lapangan",
                'tanggal'        => '',
                'no_mr'          => '',
                'pemohon'        => '',
                'sumber'         => '',
                'proyek'         => '',
                'item_name'      => '',
                'spec'           => '',
                'qty_requested'  => '',
                'qty_approved'   => '',
                'unit_name'      => '',
                'needed_at'      => '',
                'usage_location' => '',
                'status'         => '',
                'approved_by'    => '',
                'notes'          => '',
            ]);
        }

        $this->cachedRows = $rows;
        return $this->cachedRows;
    }

    public function startCell(): string
    {
        return 'A5';
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal Order',
            'No. PO Lapangan',
            'Pemohon',
            'Sumber',
            'Tujuan / Proyek',
            'Nama Material / Barang',
            'Spesifikasi',
            'Qty Diminta',
            'Qty Disetujui',
            'Satuan',
            'Tgl Dibutuhkan',
            'Alokasi',
            'Status',
            'Diproses Oleh',
            'Keterangan',
        ];
    }

    public function map($row): array
    {
        return [
            $row['no'],
            $row['tanggal'],
            $row['no_mr'],
            $row['pemohon'],
            $row['sumber'],
            $row['proyek'],
            $row['item_name'],
            $row['spec'],
            $row['qty_requested'] !== '' ? (float) $row['qty_requested'] : '',
            $row['qty_approved'] !== '' ? (float) $row['qty_approved'] : '',
            $row['unit_name'],
            $row['needed_at'],
            $row['usage_location'],
            $row['status'],
            $row['approved_by'],
            $row['notes'],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $this->collection();

        $sheet->mergeCells('A1:P1');
        $sheet->setCellValue('A1', 'PT. ARSIKON CIPTA KARYA');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new Color('FF0F172A'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:P2');
        $sheet->setCellValue('A2', 'REKAPITULASI PO LAPANGAN MINGGUAN');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new Color('FFB45309'));
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A3:P3');
        $projectName = $this->project ? $this->project->name : 'Semua Proyek';
        $periodText = $this->startDate->translatedFormat('d F Y') . ' s/d ' . $this->endDate->translatedFormat('d F Y');
        $sheet->setCellValue('A3', "Proyek: {$projectName} | Periode: {$periodText} | Dicetak: " . now('Asia/Jakarta')->translatedFormat('d F Y H:i') . ' WIB');
        $sheet->getStyle('A3')->getFont()->setSize(9.5)->setItalic(true)->setColor(new Color('FF64748B'));
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle('A5:P5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'EA580C'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'C2410C'],
                ],
            ],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(28);

        foreach ($this->weekHeaderRows as $wRow) {
            $sheet->mergeCells("A{$wRow}:P{$wRow}");
            $sheet->getStyle("A{$wRow}:P{$wRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E293B'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                    'indent'     => 1,
                ],
            ]);
            $sheet->getRowDimension($wRow)->setRowHeight(24);
        }

        foreach ($this->weekSubtotalRows as $sRow) {
            $sheet->mergeCells("A{$sRow}:P{$sRow}");
            $sheet->getStyle("A{$sRow}:P{$sRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '0F172A'], 'size' => 9.5],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFF7ED'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_RIGHT,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'top'    => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FDBA74']],
                    'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'F59E0B']],
                ],
            ]);
            $sheet->getRowDimension($sRow)->setRowHeight(22);
        }

        if ($this->grandTotalRow) {
            $gRow = $this->grandTotalRow;
            $sheet->mergeCells("A{$gRow}:P{$gRow}");
            $sheet->getStyle("A{$gRow}:P{$gRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0F766E'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_RIGHT,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
            ]);
            $sheet->getRowDimension($gRow)->setRowHeight(24);
        }

        $totalDataRows = $this->cachedRows->count();
        if ($totalDataRows > 0) {
            $startDataRow = 6;
            $endDataRow   = 5 + $totalDataRows;
            $dataRange    = "A{$startDataRow}:P{$endDataRow}";

            $sheet->getStyle($dataRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle($dataRange)->getAlignment()->setWrapText(true);
            $sheet->getStyle("A{$startDataRow}:B{$endDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I{$startDataRow}:J{$endDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("I{$startDataRow}:J{$endDataRow}")->getNumberFormat()->setFormatCode('#,##0.##');
            $sheet->getStyle("K{$startDataRow}:L{$endDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("N{$startDataRow}:N{$endDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($dataRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('FFCBD5E1'));
        }

        return [];
    }

    public static function statusLabel(MaterialRequest $mr): string
    {
        if ($mr->status === 'approved' && $mr->purchaseOrders && $mr->purchaseOrders->isNotEmpty()) {
            return 'Menunggu Kiriman';
        }

        return match ($mr->status) {
            'draft'               => 'Draft',
            'submitted'           => 'Menunggu Persetujuan',
            'approved'            => 'Disetujui',
            'partially_fulfilled' => 'Sebagian Terpenuhi',
            'fulfilled'           => 'Selesai',
            'rejected'            => 'Ditolak',
            'cancelled'           => 'Dibatalkan',
            default               => ucfirst((string) $mr->status),
        };
    }
}

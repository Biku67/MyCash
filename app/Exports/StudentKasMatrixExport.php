<?php

namespace App\Exports;

use App\Models\Kelas;
use App\Services\KasTransactionService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentKasMatrixExport implements FromCollection, WithHeadings, WithStyles, WithTitle, ShouldAutoSize
{
    protected string $kodeKelas;
    protected ?Kelas $kelas;
    protected array $matrixData;
    protected int $rowCount = 0;

    public function __construct(string $kodeKelas)
    {
        $this->kodeKelas = $kodeKelas;
        $this->kelas = Kelas::where('kode_kelas', $kodeKelas)->first();
        $this->matrixData = app(KasTransactionService::class)->getStudentKasMatrix($kodeKelas);
    }

    public function collection(): Collection
    {
        $students = $this->matrixData['students'];
        $periods = $this->matrixData['periods'];
        $summary = $this->matrixData['summary'];

        $rows = collect();
        $no = 1;

        foreach ($students as $student) {
            $row = [
                'no'   => $no++,
                'nis'  => \App\Support\ExportText::safe($student->nis ?? '-'),
                'nama' => \App\Support\ExportText::safe($student->nama),
            ];

            foreach ($periods as $period) {
                $statusInfo = $student->period_statuses[$period] ?? ['status' => 'belum', 'label' => '-'];
                if ($statusInfo['status'] === 'lunas') {
                    $row['period_' . $period] = 'Lunas';
                } elseif ($statusInfo['status'] === 'cicil') {
                    $row['period_' . $period] = 'Cicil (' . number_format($statusInfo['nominal'], 0, ',', '.') . ')';
                } else {
                    $row['period_' . $period] = '-';
                }
            }

            $row['total_dibayar']   = $student->contributed;
            $row['total_tunggakan'] = $student->outstanding_debt;
            $row['status']          = $student->status_label;

            $rows->push($row);
        }

        // Baris Ringkasan Total di bagian bawah
        $summaryRow = [
            'no'   => '',
            'nis'  => '',
            'nama' => 'TOTAL',
        ];

        foreach ($periods as $period) {
            $summaryRow['period_' . $period] = '';
        }

        $summaryRow['total_dibayar']   = $summary['total_terkumpul'];
        $summaryRow['total_tunggakan'] = $summary['total_tunggakan'];
        $summaryRow['status']          = $summary['kepatuhan_persen'] . '% Lunas';

        $rows->push($summaryRow);

        $this->rowCount = $rows->count() + 1; // +1 untuk header

        return $rows;
    }

    public function headings(): array
    {
        $periods = $this->matrixData['periods'];

        return array_merge(
            ['No', 'NIS', 'Nama Siswa'],
            $periods,
            ['Total Dibayar (Rp)', 'Sisa Tunggakan (Rp)', 'Status']
        );
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = $this->rowCount;
        $totalCols = 3 + count($this->matrixData['periods']) + 3;
        $lastColumnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($totalCols);

        // Header style
        $sheet->getStyle("A1:{$lastColumnLetter}1")->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 11,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0F2C59'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Footer total row style
        if ($lastRow > 1) {
            $sheet->getStyle("A{$lastRow}:{$lastColumnLetter}{$lastRow}")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 11,
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0'],
                ],
            ]);
        }

        // Border styling for all data cells
        $sheet->getStyle("A1:{$lastColumnLetter}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => '94A3B8'],
                ],
            ],
        ]);

        return [];
    }

    public function title(): string
    {
        return 'Rekap Kas Siswa ' . ($this->kelas->nama_kelas ?? $this->kodeKelas);
    }
}

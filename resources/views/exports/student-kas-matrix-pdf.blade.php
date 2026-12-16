<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Rekap Kas Siswa - {{ $kelas->nama_kelas ?? $kodeKelas }}</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 15mm 12mm 15mm 12mm;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8.5px;
            color: #1E293B;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }

        /* Kop Laporan Resmi */
        .report-header {
            text-align: center;
            border-bottom: 2px solid #0F2C59;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .institution-name {
            font-size: 10px;
            font-weight: bold;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .report-title {
            font-size: 14px;
            font-weight: bold;
            color: #0F2C59;
            text-transform: uppercase;
            margin: 3px 0;
            letter-spacing: 0.5px;
        }
        .report-subtitle {
            font-size: 9px;
            color: #64748B;
        }

        /* Ringkasan Parameter Kas */
        .summary-grid {
            width: 100%;
            margin-bottom: 10px;
            border-collapse: collapse;
        }
        .summary-grid td {
            border: 1px solid #CBD5E1;
            padding: 5px 8px;
            background: #F8FAFC;
            text-align: center;
        }
        .summary-label {
            font-size: 7.5px;
            text-transform: uppercase;
            color: #64748B;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .summary-val {
            font-size: 10px;
            font-weight: bold;
            color: #0F2C59;
            margin-top: 1px;
        }

        /* Tabel Matriks Pembayaran Kas */
        table.matrix-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        table.matrix-table th, table.matrix-table td {
            border: 1px solid #94A3B8;
            padding: 4px 4px;
            font-size: 8px;
        }
        table.matrix-table th {
            background-color: #0F2C59;
            color: #FFFFFF;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            font-weight: bold;
            text-align: center;
        }
        table.matrix-table tr:nth-child(even) td {
            background-color: #F8FAFC;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }

        /* Status cell badges */
        .badge-lunas {
            color: #047857;
            font-weight: bold;
        }
        .badge-cicil {
            color: #B45309;
            font-size: 7px;
        }
        .badge-belum {
            color: #94A3B8;
        }
        .status-pill-lunas {
            background-color: #D1FAE5;
            color: #065F46;
            padding: 1px 4px;
            border-radius: 3px;
            font-weight: bold;
            display: inline-block;
            font-size: 7.5px;
        }
        .status-pill-cicil {
            background-color: #FEF3C7;
            color: #92400E;
            padding: 1px 4px;
            border-radius: 3px;
            font-weight: bold;
            display: inline-block;
            font-size: 7.5px;
        }
        .status-pill-overdue {
            background-color: #FEE2E2;
            color: #991B1B;
            padding: 1px 4px;
            border-radius: 3px;
            font-weight: bold;
            display: inline-block;
            font-size: 7.5px;
        }

        /* Tanda Tangan */
        .signatures {
            margin-top: 18px;
            width: 100%;
            page-break-inside: avoid;
        }
        .signatures table {
            width: 100%;
            border: none;
        }
        .signatures td {
            border: none;
            width: 50%;
            text-align: center;
            font-size: 8.5px;
        }
    </style>
</head>
<body>

    <!-- Header / Kop Dokumen -->
    <div class="report-header">
        <div class="institution-name">Sistem Manajemen Pembukuan Kas Kelas &bull; MyCash</div>
        <div class="report-title">Rekapitulasi Iuran Kas Setiap Siswa</div>
        <div class="report-subtitle">
            Kelas: <strong>{{ $kelas->nama_kelas ?? $kodeKelas }}</strong> &bull;
            Tipe Periode: <strong>{{ ucfirst($feePeriodType) }}</strong> &bull;
            Nominal Standar: <strong>Rp {{ number_format($feeAmount, 0, ',', '.') }} / periode</strong> &bull;
            Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB
        </div>
    </div>

    <!-- Kotak Ringkasan -->
    <table class="summary-grid">
        <tr>
            <td style="width: 20%;">
                <div class="summary-label">Total Siswa</div>
                <div class="summary-val">{{ $summary['total_siswa'] }} Orang</div>
            </td>
            <td style="width: 20%;">
                <div class="summary-label">Target Kas Kelas</div>
                <div class="summary-val">Rp {{ number_format($summary['total_target'], 0, ',', '.') }}</div>
            </td>
            <td style="width: 20%;">
                <div class="summary-label">Kas Terkumpul</div>
                <div class="summary-val" style="color: #047857;">Rp {{ number_format($summary['total_terkumpul'], 0, ',', '.') }}</div>
            </td>
            <td style="width: 20%;">
                <div class="summary-label">Total Tunggakan</div>
                <div class="summary-val" style="color: #B91C1C;">Rp {{ number_format($summary['total_tunggakan'], 0, ',', '.') }}</div>
            </td>
            <td style="width: 20%;">
                <div class="summary-label">Tingkat Kepatuhan</div>
                <div class="summary-val" style="color: #0284C7;">{{ $summary['kepatuhan_persen'] }}%</div>
            </td>
        </tr>
    </table>

    <!-- Tabel Matriks Kas Siswa -->
    <table class="matrix-table">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th style="width: 60px;">NIS</th>
                <th style="text-align: left; min-width: 130px;">Nama Siswa</th>
                @foreach ($periods as $p)
                    <th style="width: {{ count($periods) > 16 ? '20px' : '30px' }};">{{ $p }}</th>
                @endforeach
                <th style="width: 70px; text-align: right;">Total Bayar</th>
                <th style="width: 70px; text-align: right;">Tunggakan</th>
                <th style="width: 55px; text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($students as $index => $student)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center font-mono">{{ $student->nis ?? '-' }}</td>
                    <td class="text-left font-bold">{{ $student->nama }}</td>
                    @foreach ($periods as $p)
                        @php
                            $st = $student->period_statuses[$p] ?? ['status' => 'belum', 'label' => '-'];
                        @endphp
                        <td class="text-center">
                            @if ($st['status'] === 'lunas')
                                <span class="badge-lunas">&#10003;</span>
                            @elseif ($st['status'] === 'cicil')
                                <span class="badge-cicil">{{ number_format($st['nominal'], 0, ',', '.') }}</span>
                            @else
                                <span class="badge-belum">-</span>
                            @endif
                        </td>
                    @endforeach
                    <td class="text-right font-bold" style="color: #047857;">
                        Rp {{ number_format($student->contributed, 0, ',', '.') }}
                    </td>
                    <td class="text-right font-bold" style="{{ $student->outstanding_debt > 0 ? 'color: #B91C1C;' : 'color: #64748B;' }}">
                        Rp {{ number_format($student->outstanding_debt, 0, ',', '.') }}
                    </td>
                    <td class="text-center">
                        @if ($student->status_label === 'Lunas')
                            <span class="status-pill-lunas">Lunas</span>
                        @elseif ($student->status_label === 'Belum Lunas')
                            <span class="status-pill-cicil">Cicil</span>
                        @else
                            <span class="status-pill-overdue">Menunggak</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 6 + count($periods) }}" class="text-center" style="padding: 15px; color: #64748B;">
                        Belum ada data siswa terdaftar pada kelas ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background-color: #E2E8F0; font-weight: bold;">
                <td colspan="3" class="text-center">TOTAL KESELURUHAN</td>
                @foreach ($periods as $p)
                    <td></td>
                @endforeach
                <td class="text-right" style="color: #047857;">
                    Rp {{ number_format($summary['total_terkumpul'], 0, ',', '.') }}
                </td>
                <td class="text-right" style="color: #B91C1C;">
                    Rp {{ number_format($summary['total_tunggakan'], 0, ',', '.') }}
                </td>
                <td class="text-center">{{ $summary['kepatuhan_persen'] }}%</td>
            </tr>
        </tfoot>
    </table>

    <!-- Tanda Tangan -->
    <div class="signatures">
        <table>
            <tr>
                <td>
                    <p style="margin-bottom: 2px;">Mengetahui,</p>
                    <p style="font-weight: bold; margin-top: 0;">Wali Kelas {{ $kelas->nama_kelas ?? '' }}</p>
                    <div style="height: 45px;"></div>
                    <p style="font-weight: bold; text-decoration: underline; margin-bottom: 0;">
                        {{ $waliKelas->nama ?? ($kelas->waliKelas->nama ?? '..........................................') }}
                    </p>
                    <p style="color: #64748B; margin-top: 2px; font-size: 8px;">
                        NIP: {{ $waliKelas->nip ?? ($kelas->waliKelas->nip ?? '-') }}
                    </p>
                </td>
                <td>
                    <p style="margin-bottom: 2px;">Dibuat Oleh,</p>
                    <p style="font-weight: bold; margin-top: 0;">Bendahara Kelas</p>
                    <div style="height: 45px;"></div>
                    <p style="font-weight: bold; text-decoration: underline; margin-bottom: 0;">
                        {{ $bendahara->nama ?? 'Bendahara Kelas' }}
                    </p>
                    <p style="color: #64748B; margin-top: 2px; font-size: 8px;">
                        Status: Bendahara Aktif
                    </p>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Kas Kelas {{ $kelas->nama_kelas ?? '' }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1E293B;
            line-height: 1.4;
            margin: 20px;
        }

        /* Kop Laporan Resmi */
        .report-header {
            text-align: center;
            border-bottom: 2px solid #0F2C59;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }
        .institution-name {
            font-size: 11px;
            font-weight: bold;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .report-title {
            font-size: 15px;
            font-weight: bold;
            color: #0F2C59;
            text-transform: uppercase;
            margin: 4px 0;
            letter-spacing: 0.5px;
        }
        .report-subtitle {
            font-size: 10px;
            color: #64748B;
        }

        /* Informasi Meta Laporan */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .meta-table td {
            padding: 3px 6px;
            font-size: 10px;
            border: none;
        }

        /* Kotak Ringkasan Saldo (Grid Formal) */
        .summary-box {
            width: 100%;
            margin-bottom: 15px;
            border-collapse: collapse;
        }
        .summary-box td {
            border: 1px solid #94A3B8;
            padding: 8px 10px;
            background: #F8FAFC;
            width: 25%;
        }
        .summary-title {
            font-size: 8.5px;
            text-transform: uppercase;
            color: #475569;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .summary-amount {
            font-size: 12px;
            font-weight: bold;
            color: #0F2C59;
            margin-top: 3px;
        }

        /* Tabel Mutasi Utama */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #94A3B8;
            padding: 6px 8px;
            text-align: left;
        }
        table.data-table th {
            background-color: #0F2C59;
            color: #FFFFFF;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: bold;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #F8FAFC;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }

        /* Bagian Tanda Tangan Resmi */
        .signatures {
            margin-top: 30px;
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
            font-size: 10px;
            vertical-align: top;
        }
        .signature-line {
            margin-top: 60px;
            font-weight: bold;
            text-decoration: underline;
            color: #0F2C59;
        }
        .signature-title {
            color: #475569;
            font-size: 9px;
            margin-top: 2px;
        }

        .footer {
            margin-top: 25px;
            text-align: right;
            font-size: 8.5px;
            color: #64748B;
            border-top: 1px solid #CBD5E1;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    @php
        $resolvedBendahara = null;
        if ($bendahara instanceof \App\Models\Bendahara) {
            $resolvedBendahara = $bendahara;
        } elseif ($bendahara instanceof \Illuminate\Support\Collection) {
            $resolvedBendahara = $bendahara->first();
        } elseif (isset($kelas) && $kelas->relationLoaded('bendahara')) {
            $resolvedBendahara = $kelas->bendahara->first();
        } elseif (isset($kelas)) {
            $resolvedBendahara = $kelas->bendahara()->first();
        }
        $bendaharaNama = $resolvedBendahara->nama ?? 'Bendahara Kelas';

        $resolvedWaliKelas = null;
        if ($waliKelas instanceof \App\Models\WaliKelas) {
            $resolvedWaliKelas = $waliKelas;
        } elseif ($waliKelas instanceof \Illuminate\Support\Collection) {
            $resolvedWaliKelas = $waliKelas->first();
        } elseif (isset($kelas) && $kelas->relationLoaded('waliKelas')) {
            $resolvedWaliKelas = $kelas->waliKelas;
        } elseif (isset($kelas)) {
            $resolvedWaliKelas = $kelas->waliKelas()->first();
        }
        $waliKelasNama = $resolvedWaliKelas->nama ?? '(..........................................)';
        $waliKelasNip = $resolvedWaliKelas->nip ?? '-';
    @endphp

    <!-- Kop Dokumen Laporan -->
    <div class="report-header">
        <div class="institution-name">Sistem Informasi Pengelolaan Kas Kelas &bull; MyCash</div>
        <div class="report-title">Laporan Kas Kelas</div>
        <div class="report-subtitle">Kelas {{ $kelas->nama_kelas ?? '-' }}</div>
    </div>

    <!-- Informasi Detail / Meta Laporan -->
    <table class="meta-table">
        <tr>
            <td style="width: 16%; font-weight: bold; color: #475569;">Periode Laporan</td>
            <td style="width: 34%;">: {{ \Carbon\Carbon::parse($startDate)->format('d F Y') }} s.d. {{ \Carbon\Carbon::parse($endDate)->format('d F Y') }}</td>
            <td style="width: 16%; font-weight: bold; color: #475569;">Wali Kelas</td>
            <td style="width: 34%;">: {{ $waliKelasNama }}</td>
        </tr>
        <tr>
            <td style="font-weight: bold; color: #475569;">Waktu Cetak</td>
            <td>: {{ now()->translatedFormat('d F Y, H:i') }} WIB</td>
            <td style="font-weight: bold; color: #475569;">Bendahara</td>
            <td>: {{ $bendaharaNama }}</td>
        </tr>
    </table>

    <!-- Ringkasan Saldo (Grid Kotak Laporan) -->
    <table class="summary-box">
        <tr>
            <td>
                <div class="summary-title">Saldo Awal Periode</div>
                <div class="summary-amount">Rp {{ number_format($saldoAwal, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-title">Total Pemasukan</div>
                <div class="summary-amount">+Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-title">Total Pengeluaran</div>
                <div class="summary-amount">-Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-title">Saldo Kas Akhir</div>
                <div class="summary-amount">Rp {{ number_format($saldoAkhir, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <!-- Tabel Rincian Mutasi Transaksi -->
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 25px;">No</th>
                <th style="width: 65px;">Tanggal</th>
                <th style="width: 90px;">Kategori</th>
                <th>Keterangan / Rincian Transaksi</th>
                <th class="text-right" style="width: 75px;">Masuk (Rp)</th>
                <th class="text-right" style="width: 75px;">Keluar (Rp)</th>
                <th class="text-right" style="width: 80px;">Saldo (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center" style="color: #64748B;">-</td>
                <td style="color: #64748B;">{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}</td>
                <td style="color: #64748B; font-weight: bold;">SALDO AWAL</td>
                <td style="color: #64748B; font-style: italic;">Akumulasi kas sebelum periode laporan</td>
                <td class="text-right">-</td>
                <td class="text-right">-</td>
                <td class="text-right font-bold" style="color: #0F2C59;">Rp {{ number_format($saldoAwal, 0, ',', '.') }}</td>
            </tr>

            @forelse($transactions as $index => $tx)
                @php
                    $isIncome = $tx->jenis_transaksi === 'pemasukan';
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($tx->tanggal_transaksi)->format('d/m/Y') }}</td>
                    <td>{{ $tx->kategori->nama_kategori ?? '-' }}</td>
                    <td>
                        {{ $tx->keterangan ?? '-' }}
                        @if($studentName = $tx->detailTransaksi->first()?->siswa?->nama)
                            <br><span style="font-size: 8.5px; color: #64748B;">(Siswa: {{ $studentName }})</span>
                        @endif
                    </td>
                    <td class="text-right {{ $isIncome ? 'font-bold' : '' }}">
                        {{ $isIncome ? number_format($tx->total_nominal, 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-right {{ !$isIncome ? 'font-bold' : '' }}">
                        {{ !$isIncome ? number_format($tx->total_nominal, 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-right font-bold" style="color: #0F2C59;">
                        Rp {{ number_format($tx->running_balance, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 20px; color: #94A3B8;">
                        Tidak ada catatan transaksi kas pada rentang tanggal ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background-color: #F1F5F9; font-weight: bold;">
                <td colspan="4" class="text-right">TOTAL MUTASI PERIODE INI :</td>
                <td class="text-right">+Rp {{ number_format($totalIncome, 0, ',', '.') }}</td>
                <td class="text-right">-Rp {{ number_format($totalExpense, 0, ',', '.') }}</td>
                <td class="text-right" style="color: #0F2C59;">Rp {{ number_format($saldoAkhir, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <!-- Bagian Tanda Tangan Resmi Lembaga/Kelas -->
    <div class="signatures">
        <table>
            <tr>
                <td>
                    <p>Mengetahui,</p>
                    <p>Wali Kelas {{ $kelas->nama_kelas ?? '' }}</p>
                    <div class="signature-line">{{ $waliKelasNama }}</div>
                    <div class="signature-title">NIP: {{ $waliKelasNip }}</div>
                </td>
                <td>
                    <p>Dibuat Oleh,</p>
                    <p>Bendahara Kelas</p>
                    <div class="signature-line">{{ $bendaharaNama }}</div>
                    <div class="signature-title">Bendahara Kelas {{ $kelas->nama_kelas ?? '' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Laporan kas ini dicetak secara otomatis melalui Sistem MyCash pada {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>

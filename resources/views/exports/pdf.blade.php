<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            color: #1E293B;
            line-height: 1.45;
            margin: 25px;
        }

        /* Kop Laporan Resmi */
        .report-header {
            text-align: center;
            border-bottom: 2px solid #0F2C59;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .institution-name {
            font-size: 12px;
            font-weight: bold;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .report-title {
            font-size: 16px;
            font-weight: bold;
            color: #0F2C59;
            text-transform: uppercase;
            margin: 5px 0 3px 0;
            letter-spacing: 0.5px;
        }
        .report-subtitle {
            font-size: 10px;
            color: #64748B;
        }

        /* Tabel Data Formal */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #94A3B8;
            padding: 6px 8px;
            text-align: left;
        }
        table.data-table th {
            background-color: #0F2C59;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #F8FAFC;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }

        /* Status Styling */
        .badge-lunas { color: #047857; font-weight: bold; }
        .badge-pending { color: #B45309; font-weight: bold; }
        .badge-overdue { color: #B91C1C; font-weight: bold; }

        .footer {
            margin-top: 30px;
            text-align: right;
            font-size: 9px;
            color: #64748B;
            border-top: 1px solid #CBD5E1;
            padding-top: 8px;
        }
    </style>
</head>
<body>

    <div class="report-header">
        <div class="institution-name">Sistem Pengelolaan Kas Kelas &bull; MyCash</div>
        <div class="report-title">{{ $title }}</div>
        <div class="report-subtitle">Kelas: {{ $kelas->nama_kelas ?? '-' }} &bull; Periode Cetak: {{ now()->format('d F Y, H:i') }} WIB</div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                @foreach($headings as $heading)
                    <th class="{{ in_array($heading, ['No', 'NIS']) ? 'text-center' : (str_contains($heading, '(Rp)') ? 'text-right' : '') }}">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                <tr>
                    @foreach($row as $idx => $cell)
                        <td class="{{ $idx === 0 || $idx === 2 ? 'text-center' : (str_contains($headings[$idx] ?? '', '(Rp)') ? 'text-right' : '') }}">
                            @php
                                $headerName = strtolower($headings[$idx] ?? '');
                                $isStatusCol = in_array($headerName, ['status', 'status pembayaran', 'status akun']);
                            @endphp
                            @if($isStatusCol)
                                @if(in_array($cell, ['Up to Date', 'Lunas', 'Aktif']))
                                    <span class="badge-lunas">{{ $cell }}</span>
                                @elseif(in_array($cell, ['Pending', 'Cicil']))
                                    <span class="badge-pending">{{ $cell }}</span>
                                @else
                                    <span class="badge-overdue">{{ $cell }}</span>
                                @endif
                            @else
                                {{ $cell }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini diterbitkan secara resmi dan otomatis melalui aplikasi manajemen kas kelas <strong>MyCash</strong>.
    </div>
</body>
</html>

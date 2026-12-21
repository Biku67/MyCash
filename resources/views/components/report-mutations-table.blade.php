@props([
    'transactions',
])

<div tabindex="0" role="region" aria-label="Tabel rincian mutasi kas" class="p-1.5 sm:p-5 overflow-x-auto w-full">
    <table id="transactionsTable" class="w-full table-clean text-left border-collapse text-xs sm:text-sm">
        <thead>
            <tr>
                <th class="hidden md:table-cell w-10 text-center">No</th>
                <th class="w-20 sm:w-28 whitespace-nowrap">Tanggal</th>
                <th class="hidden md:table-cell min-w-[130px]">Kategori</th>
                <th>Deskripsi</th>
                <th class="hidden md:table-cell w-24 text-center">Tipe</th>
                <th class="text-right w-24 sm:w-32 whitespace-nowrap">Jumlah</th>
                <th class="hidden md:table-cell text-right w-36 whitespace-nowrap">Saldo Berjalan</th>
                <th class="text-right whitespace-nowrap w-px">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($transactions as $tx)
                @php
                    $catName = $tx->kategori->nama_kategori ?? '-';
                    $isIncome = $tx->jenis_transaksi === 'pemasukan';
                    $studentNames = $tx->detailTransaksi->pluck('siswa.nama')->filter()->unique()->join(', ');
                    $allocations = $tx->detailTransaksi
                        ->filter(fn ($d) => !empty($d->periode))
                        ->map(fn ($d) => [
                            'periode' => $d->periode,
                            'nominal' => 'Rp ' . number_format($d->nominal, 0, ',', '.'),
                        ])
                        ->values()
                        ->all();
                    $detailPayload = [
                        'tanggal' => \Carbon\Carbon::parse($tx->tanggal_transaksi)->translatedFormat('d M Y'),
                        'jenis' => $tx->jenis_transaksi,
                        'jenis_label' => $isIncome ? 'Pemasukan' : 'Pengeluaran',
                        'kategori' => $catName,
                        'keterangan' => $tx->keterangan ?? '-',
                        'nominal_formatted' => ($isIncome ? '+ ' : '- ') . 'Rp ' . number_format($tx->total_nominal, 0, ',', '.'),
                        'running_balance_formatted' => 'Rp ' . number_format($tx->running_balance, 0, ',', '.'),
                        'student_names' => $studentNames ?: null,
                        'allocations' => $allocations,
                        'bendahara' => $tx->bendahara->nama ?? 'Bendahara',
                        'created_at' => $tx->created_at ? \Carbon\Carbon::parse($tx->created_at)->format('d M Y, H:i') : '-',
                    ];
                @endphp
                <tr class="cursor-pointer md:cursor-default hover:bg-slate-50/60 transition-colors">
                    <td data-label="No" class="hidden md:table-cell w-10 text-center text-xs text-slate-400 font-mono">
                        {{ $loop->iteration }}
                    </td>
                    <td data-label="Tanggal" class="whitespace-nowrap text-[11px] sm:text-sm font-medium text-slate-700">
                        {{ \Carbon\Carbon::parse($tx->tanggal_transaksi)->translatedFormat('d M Y') }}
                    </td>
                    <td data-label="Kategori" class="hidden md:table-cell whitespace-nowrap">
                        @if($catName === 'Uang Kas')
                            <span class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-teal-50 text-teal-700 border border-teal-200/60 inline-flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-teal-500"></span>{{ $catName }}
                            </span>
                        @elseif($isIncome)
                            <span class="px-2.5 py-1 text-xs font-medium rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/60 inline-flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>{{ $catName }}
                            </span>
                        @else
                            <span class="px-2.5 py-1 text-xs font-medium rounded-lg bg-red-50 text-red-700 border border-red-200/60 inline-flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>{{ $catName }}
                            </span>
                        @endif
                    </td>
                    <td data-label="Deskripsi" class="text-xs sm:text-sm text-slate-800">
                        <div class="max-w-[115px] sm:max-w-[260px] md:max-w-none">
                            <span class="font-medium text-slate-900 block truncate md:whitespace-normal">{{ $tx->keterangan ?? '-' }}</span>
                            @if($studentNames)
                                <span class="text-[11px] text-slate-400 mt-0.5 inline-flex items-center gap-1 max-w-full truncate">
                                    <span class="material-symbols-outlined text-xs flex-shrink-0">person</span>
                                    <span class="truncate">{{ $studentNames }}</span>
                                </span>
                            @endif
                        </div>
                    </td>
                    <td data-label="Tipe" class="hidden md:table-cell whitespace-nowrap text-center">
                        @if($isIncome)
                            <span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/60 inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-xs">arrow_downward</span>Pemasukan
                            </span>
                        @else
                            <span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-rose-50 text-rose-600 border border-rose-200/60 inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-xs">arrow_upward</span>Pengeluaran
                            </span>
                        @endif
                    </td>
                    <td data-label="Jumlah" class="whitespace-nowrap text-right text-[11px] sm:text-sm font-bold {{ $isIncome ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $isIncome ? '+' : '-' }}Rp {{ number_format($tx->total_nominal, 0, ',', '.') }}
                    </td>
                    <td data-label="Saldo Berjalan" class="hidden md:table-cell whitespace-nowrap text-right text-xs sm:text-sm font-bold text-slate-900 font-heading">
                        Rp {{ number_format($tx->running_balance, 0, ',', '.') }}
                    </td>
                    <td data-label="Aksi" class="whitespace-nowrap text-right">
                        <button type="button"
                                onclick="openReportTxDetailFromRow(this)"
                                data-detail="{{ json_encode($detailPayload) }}"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] sm:text-xs font-semibold text-navy hover:text-navy-dark bg-navy/5 hover:bg-navy/10 border border-navy/15 rounded-lg transition-all shadow-2xs"
                                title="Lihat Rincian Mutasi"
                                aria-label="Lihat rincian mutasi kas">
                            <span class="material-symbols-outlined text-sm text-navy">visibility</span>
                            <span>Detail</span>
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="py-12 text-center text-slate-400">
                        <span class="material-symbols-outlined text-4xl text-slate-300 block mb-2">receipt_long</span>
                        Tidak ada transaksi yang sesuai dengan filter pada rentang tanggal ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Native Modal Dialog: Rincian Mutasi Kas Laporan -->
<dialog id="reportTxDetailDialog" closedby="any" aria-labelledby="report-tx-detail-title"
        class="app-dialog m-auto w-[calc(100%-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-left shadow-2xl">
    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
        <div class="flex items-center gap-2.5 min-w-0">
            <div id="reportTxIconWrap" class="w-9 h-9 rounded-xl bg-navy/10 text-navy flex items-center justify-center flex-shrink-0">
                <span id="reportTxIcon" class="material-symbols-outlined text-xl">receipt_long</span>
            </div>
            <div class="min-w-0">
                <h1 id="report-tx-detail-title" class="text-base font-bold text-slate-900 font-heading truncate">Rincian Mutasi Kas</h1>
                <p id="reportTxDate" class="text-[11px] text-slate-500 font-mono mt-0.5">-</p>
            </div>
        </div>
        <button type="button" onclick="closeReportTxDetail()"
                class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center transition-colors flex-shrink-0"
                aria-label="Tutup rincian mutasi kas">
            <span class="material-symbols-outlined text-lg">close</span>
        </button>
    </div>

    <div class="p-5 space-y-4 text-xs sm:text-sm max-h-[70dvh] overflow-y-auto">
        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5 space-y-2.5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Nominal Mutasi</span>
                    <p id="reportTxAmount" class="text-lg sm:text-xl font-extrabold font-mono mt-0.5 text-slate-900">Rp 0</p>
                </div>
                <span id="reportTxTypeBadge" class="px-2.5 py-1 text-xs font-semibold rounded-lg inline-flex items-center gap-1 flex-shrink-0">-</span>
            </div>
            <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between gap-3">
                <span class="text-[11px] font-semibold text-slate-500">Saldo Berjalan Setelah Transaksi</span>
                <span id="reportTxBalance" class="text-xs sm:text-sm font-extrabold text-slate-900 font-heading">Rp 0</span>
            </div>
        </div>

        <dl class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden bg-white">
            <div class="px-3.5 py-2.5 flex items-start justify-between gap-3">
                <dt class="text-xs font-semibold text-slate-500 flex-shrink-0">Kategori</dt>
                <dd id="reportTxCategory" class="text-xs font-semibold text-slate-800 text-right">-</dd>
            </div>
            <div class="px-3.5 py-2.5">
                <dt class="text-xs font-semibold text-slate-500 mb-1">Deskripsi / Keterangan</dt>
                <dd id="reportTxDescription" class="text-xs sm:text-sm text-slate-800 leading-relaxed break-words">-</dd>
            </div>
            <div id="reportTxStudentRow" class="px-3.5 py-2.5 flex items-start justify-between gap-3 hidden">
                <dt class="text-xs font-semibold text-slate-500 flex-shrink-0">Siswa</dt>
                <dd id="reportTxStudent" class="text-xs font-semibold text-slate-800 text-right">-</dd>
            </div>
            <div id="reportTxAllocationsRow" class="px-3.5 py-2.5 hidden">
                <dt class="text-xs font-semibold text-slate-500 mb-1.5">Alokasi Periode Kas</dt>
                <dd id="reportTxAllocations" class="flex flex-wrap gap-1.5"></dd>
            </div>
            <div class="px-3.5 py-2.5 flex items-start justify-between gap-3">
                <dt class="text-xs font-semibold text-slate-500 flex-shrink-0">Dicatat Oleh</dt>
                <dd id="reportTxRecorder" class="text-xs font-medium text-slate-700 text-right">-</dd>
            </div>
            <div class="px-3.5 py-2.5 flex items-start justify-between gap-3">
                <dt class="text-xs font-semibold text-slate-500 flex-shrink-0">Waktu Input</dt>
                <dd id="reportTxCreatedAt" class="text-xs font-mono text-slate-500 text-right">-</dd>
            </div>
        </dl>
    </div>

    <div class="flex items-center justify-end border-t border-slate-100 bg-slate-50/70 px-5 py-3.5 rounded-b-2xl">
        <button type="button" onclick="closeReportTxDetail()" autofocus
                class="btn-navy px-4 py-2 text-xs font-semibold rounded-xl">
            Tutup
        </button>
    </div>
</dialog>

@pushOnce('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tableBody = document.querySelector('#transactionsTable tbody');
    if (tableBody) {
        tableBody.addEventListener('click', function(e) {
            if (window.innerWidth >= 768) return;
            if (e.target.closest('a, button')) return;
            const tr = e.target.closest('tr');
            const source = tr ? tr.querySelector('button[data-detail]') : null;
            if (!source) return;
            try {
                openReportTxDetail(JSON.parse(source.dataset.detail));
            } catch (_) {}
        });
    }

    const dlg = document.getElementById('reportTxDetailDialog');
    if (dlg && typeof window.setupDialogLightDismiss === 'function') {
        window.setupDialogLightDismiss(dlg);
    }
});

function openReportTxDetailFromRow(btn) {
    if (!btn || !btn.dataset.detail) return;
    try {
        openReportTxDetail(JSON.parse(btn.dataset.detail));
    } catch (_) {}
}

function openReportTxDetail(detail) {
    const dialog = document.getElementById('reportTxDetailDialog');
    if (!dialog || !detail) return;

    const isIncome = detail.jenis === 'pemasukan';
    document.getElementById('reportTxDate').textContent = detail.tanggal || '-';
    document.getElementById('reportTxCategory').textContent = detail.kategori || '-';
    document.getElementById('reportTxDescription').textContent = detail.keterangan || '-';
    document.getElementById('reportTxBalance').textContent = detail.running_balance_formatted || 'Rp 0';
    document.getElementById('reportTxRecorder').textContent = detail.bendahara || 'Bendahara';
    document.getElementById('reportTxCreatedAt').textContent = detail.created_at || '-';

    const amountEl = document.getElementById('reportTxAmount');
    amountEl.textContent = detail.nominal_formatted || 'Rp 0';
    amountEl.className = 'text-lg sm:text-xl font-extrabold font-mono mt-0.5 ' + (isIncome ? 'text-status-lunas' : 'text-status-menunggak');

    const iconWrap = document.getElementById('reportTxIconWrap');
    const iconEl = document.getElementById('reportTxIcon');
    iconWrap.className = 'w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 ' + (isIncome ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600');
    iconEl.textContent = isIncome ? 'arrow_downward' : 'arrow_upward';

    const badgeEl = document.getElementById('reportTxTypeBadge');
    badgeEl.textContent = detail.jenis_label || '-';
    badgeEl.className = 'px-2.5 py-1 text-xs font-semibold rounded-lg inline-flex items-center gap-1 flex-shrink-0 ' +
        (isIncome ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/60' : 'bg-rose-50 text-rose-600 border border-rose-200/60');

    const studentRow = document.getElementById('reportTxStudentRow');
    const studentEl = document.getElementById('reportTxStudent');
    if (detail.student_names) {
        studentEl.textContent = detail.student_names;
        studentRow.classList.remove('hidden');
    } else {
        studentRow.classList.add('hidden');
    }

    const allocRow = document.getElementById('reportTxAllocationsRow');
    const allocContainer = document.getElementById('reportTxAllocations');
    allocContainer.replaceChildren();
    if (Array.isArray(detail.allocations) && detail.allocations.length > 0) {
        detail.allocations.forEach((item) => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-semibold bg-teal-50 text-teal-800 border border-teal-200/70';
            chip.textContent = `${item.periode}: ${item.nominal}`;
            allocContainer.appendChild(chip);
        });
        allocRow.classList.remove('hidden');
    } else {
        allocRow.classList.add('hidden');
    }

    if (typeof window.setupDialogLightDismiss === 'function') {
        window.setupDialogLightDismiss(dialog);
    }
    if (!dialog.open) {
        dialog.showModal();
    }
}

function closeReportTxDetail() {
    const dialog = document.getElementById('reportTxDetailDialog');
    if (dialog && dialog.open) {
        dialog.close();
    }
}
</script>
@endPushOnce

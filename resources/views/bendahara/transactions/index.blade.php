<x-app-layout>
@section('page-title', 'Transaksi Kas')

<!-- Page Header -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 font-heading">Transaksi Kas</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Catat dan pantau mutasi pemasukan serta pengeluaran kas kelas.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
        <a href="{{ route('bendahara.transactions.logs') }}" class="py-2.5 px-4 text-xs sm:text-sm inline-flex items-center justify-center gap-1.5 bg-white hover:bg-slate-50 text-slate-700 rounded-xl font-semibold transition-all border border-slate-200">
            <span class="material-symbols-outlined text-base text-slate-500">history</span>
            <span>Riwayat Log</span>
            @if(isset($logsCount) && $logsCount > 0)
                <span class="px-1.5 py-0.2 text-[10px] font-bold bg-navy text-white rounded-full">{{ $logsCount }}</span>
            @endif
        </a>
        <a id="tour-bendahara-btn-create-tx" href="{{ route('bendahara.transactions.create') }}" class="btn-navy py-2.5 px-4 text-xs sm:text-sm inline-flex items-center justify-center gap-1.5 rounded-xl transition-all">
            <span class="material-symbols-outlined text-base">add</span>
            <span>Catat Transaksi</span>
        </a>
    </div>
</div>

<!-- DataTables Card (Table layout on both mobile and desktop) -->
<div class="card overflow-hidden">
    <div tabindex="0" role="region" aria-label="Tabel transaksi kas kelas" class="p-1.5 sm:p-5 overflow-x-auto w-full">
        <table id="transactionsTable" class="w-full table-clean text-left border-collapse text-xs sm:text-sm">
            <thead>
                <tr>
                    <th class="hidden md:table-cell w-12 text-center">No</th>
                    <th class="w-20 sm:w-28 whitespace-nowrap">Tanggal</th>
                    <th class="hidden md:table-cell w-40">Kategori</th>
                    <th>Deskripsi</th>
                    <th class="hidden md:table-cell w-28 text-center">Tipe</th>
                    <th class="text-right w-24 sm:w-36 whitespace-nowrap">Jumlah</th>
                    <th class="text-right whitespace-nowrap w-px">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- Native Modal Dialog: Rincian / Detail Transaksi -->
<dialog id="transactionDetailDialog" closedby="any" aria-labelledby="tx-detail-title"
        class="app-dialog m-auto w-[calc(100%-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-left shadow-2xl">
    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
        <div class="flex items-center gap-2.5 min-w-0">
            <div id="txDetailIconWrap" class="w-9 h-9 rounded-xl bg-navy/10 text-navy flex items-center justify-center flex-shrink-0">
                <span id="txDetailIcon" class="material-symbols-outlined text-xl">receipt_long</span>
            </div>
            <div class="min-w-0">
                <h1 id="tx-detail-title" class="text-base font-bold text-slate-900 font-heading truncate">Rincian Transaksi</h1>
                <p id="txDetailDate" class="text-[11px] text-slate-500 font-mono mt-0.5">-</p>
            </div>
        </div>
        <button type="button" onclick="closeTransactionDetail()"
                class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center transition-colors flex-shrink-0"
                aria-label="Tutup rincian transaksi">
            <span class="material-symbols-outlined text-lg">close</span>
        </button>
    </div>

    <div class="p-5 space-y-4 text-xs sm:text-sm max-h-[70dvh] overflow-y-auto">
        <!-- Nominal & Status Highlight -->
        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5 flex items-center justify-between gap-3">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Nominal Transaksi</span>
                <p id="txDetailAmount" class="text-lg sm:text-xl font-extrabold font-mono mt-0.5 text-slate-900">Rp 0</p>
            </div>
            <span id="txDetailTypeBadge" class="px-2.5 py-1 text-xs font-semibold rounded-lg inline-flex items-center gap-1 flex-shrink-0">-</span>
        </div>

        <!-- Detail Fields -->
        <dl class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden bg-white">
            <div class="px-3.5 py-2.5 flex items-start justify-between gap-3">
                <dt class="text-xs font-semibold text-slate-500 flex-shrink-0">Kategori</dt>
                <dd id="txDetailCategory" class="text-xs font-semibold text-slate-800 text-right">-</dd>
            </div>
            <div class="px-3.5 py-2.5">
                <dt class="text-xs font-semibold text-slate-500 mb-1">Deskripsi / Keterangan</dt>
                <dd id="txDetailDescription" class="text-xs sm:text-sm text-slate-800 leading-relaxed break-words">-</dd>
            </div>
            <div id="txDetailStudentRow" class="px-3.5 py-2.5 flex items-start justify-between gap-3 hidden">
                <dt class="text-xs font-semibold text-slate-500 flex-shrink-0">Siswa</dt>
                <dd id="txDetailStudent" class="text-xs font-semibold text-slate-800 text-right">-</dd>
            </div>
            <div id="txDetailAllocationsRow" class="px-3.5 py-2.5 hidden">
                <dt class="text-xs font-semibold text-slate-500 mb-1.5">Alokasi Periode Kas</dt>
                <dd id="txDetailAllocations" class="flex flex-wrap gap-1.5"></dd>
            </div>
            <div class="px-3.5 py-2.5 flex items-start justify-between gap-3">
                <dt class="text-xs font-semibold text-slate-500 flex-shrink-0">Dicatat Oleh</dt>
                <dd id="txDetailRecorder" class="text-xs font-medium text-slate-700 text-right">-</dd>
            </div>
            <div class="px-3.5 py-2.5 flex items-start justify-between gap-3">
                <dt class="text-xs font-semibold text-slate-500 flex-shrink-0">Waktu Input</dt>
                <dd id="txDetailCreatedAt" class="text-xs font-mono text-slate-500 text-right">-</dd>
            </div>
        </dl>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-3.5 rounded-b-2xl">
        <div class="flex items-center gap-2">
            <a id="txDetailEditBtn" href="#"
               class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-700 hover:text-slate-900 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl transition-all shadow-2xs">
                <span class="material-symbols-outlined text-sm text-slate-500">edit</span>
                <span>Edit</span>
            </a>
            <button type="button" id="txDetailDeleteBtn"
                    class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-rose-600 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200/70 rounded-xl transition-all shadow-2xs">
                <span class="material-symbols-outlined text-sm text-rose-500">delete</span>
                <span>Hapus</span>
            </button>
        </div>
        <button type="button" onclick="closeTransactionDetail()" autofocus
                class="btn-navy px-4 py-2 text-xs font-semibold rounded-xl">
            Tutup
        </button>
    </div>
</dialog>

<!-- Hidden Form for Delete Action -->
<form id="deleteTransactionForm" method="POST" style="display:none;">
    @csrf
    @method('DELETE')
    <input type="hidden" name="reason" id="deleteReasonInput">
</form>

@push('scripts')
<script>
let transactionsDataTable = null;

$(document).ready(function() {
    transactionsDataTable = $('#transactionsTable').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: "{{ route('bendahara.transactions.index') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'hidden md:table-cell text-center text-xs text-gray-400 font-mono' },
            { data: 'tanggal_transaksi', name: 'tanggal_transaksi', className: 'whitespace-nowrap text-[11px] sm:text-sm font-medium text-gray-700' },
            { data: 'category_badge', name: 'kategori.nama_kategori', orderable: false, className: 'hidden md:table-cell whitespace-nowrap' },
            { data: 'keterangan_display', name: 'keterangan', className: 'text-xs sm:text-sm text-gray-800 max-w-[130px] sm:max-w-none truncate sm:whitespace-normal' },
            { data: 'type_badge', name: 'jenis_transaksi', className: 'hidden md:table-cell whitespace-nowrap text-center' },
            { data: 'amount_display', name: 'total_nominal', className: 'whitespace-nowrap text-right text-[11px] sm:text-sm font-bold' },
            { data: 'actions', name: 'actions', className: 'whitespace-nowrap text-right', orderable: false, searchable: false }
        ],
        createdRow: function(row, data, dataIndex) {
            const labels = ['No', 'Tanggal', 'Kategori', 'Deskripsi', 'Tipe', 'Jumlah', 'Aksi'];
            $('td', row).each(function(i) {
                if (labels[i]) $(this).attr('data-label', labels[i]);
            });
            $(row).addClass('cursor-pointer md:cursor-default hover:bg-slate-50/80 transition-colors');
        },
        language: {
            search: "",
            searchPlaceholder: "Cari transaksi kas...",
            lengthMenu: "Tampilkan _MENU_ entri",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ entri",
            infoEmpty: "Menampilkan 0 entri",
            infoFiltered: "(disaring dari _MAX_ total)",
            paginate: {
                first: "«",
                last: "»",
                next: "›",
                previous: "‹"
            },
            emptyTable: "Belum ada transaksi kas yang dicatat",
            zeroRecords: "Tidak ada transaksi yang cocok"
        },
        dom: '<"flex flex-col sm:flex-row justify-between items-stretch sm:items-center mb-3 gap-2.5"lf>rt<"flex flex-col sm:flex-row justify-between items-center mt-3 gap-2.5"ip>',
        pageLength: 10,
        order: [[1, 'desc']],
        drawCallback: function() {
            $('.dataTables_paginate').addClass('flex justify-center sm:justify-end gap-1 mt-2 sm:mt-0');
        }
    });

    // Tap/klik baris di tampilan mobile untuk membuka pop up rincian transaksi
    $('#transactionsTable tbody').on('click', 'tr', function(e) {
        if (window.innerWidth >= 768) return;
        if ($(e.target).closest('a, button').length) return;
        const rowData = transactionsDataTable ? transactionsDataTable.row(this).data() : null;
        if (rowData && rowData.detail_payload) {
            openTransactionDetail(rowData.detail_payload);
        }
    });

    // Light-dismiss fallback untuk browser tanpa dukungan atribut closedby="any" (mis. Safari)
    const detailDialog = document.getElementById('transactionDetailDialog');
    if (detailDialog && !('closedBy' in HTMLDialogElement.prototype)) {
        const isOutsideDialog = (e, dialog) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        let pressedOutside = false;
        detailDialog.addEventListener('pointerdown', (e) => {
            pressedOutside = isOutsideDialog(e, detailDialog);
        });
        detailDialog.addEventListener('pointerup', (e) => {
            if (pressedOutside && isOutsideDialog(e, detailDialog)) {
                detailDialog.close();
            }
            pressedOutside = false;
        });
    }
});

function openTransactionDetailFromRow(btn) {
    if (!transactionsDataTable) return;
    const tr = $(btn).closest('tr');
    const rowData = transactionsDataTable.row(tr).data();
    if (rowData && rowData.detail_payload) {
        openTransactionDetail(rowData.detail_payload);
    }
}

function confirmDeleteFromRow(btn) {
    if (!transactionsDataTable) return;
    const tr = $(btn).closest('tr');
    const rowData = transactionsDataTable.row(tr).data();
    if (rowData && rowData.detail_payload) {
        const d = rowData.detail_payload;
        confirmDeleteTransaction(d.delete_url, d.keterangan || '-', d.raw_amount || '0', d.student_name || '');
    }
}

function escapeHtmlText(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

function openTransactionDetail(detail) {
    const dialog = document.getElementById('transactionDetailDialog');
    if (!dialog || !detail) return;

    const isIncome = detail.jenis === 'pemasukan';
    document.getElementById('txDetailDate').textContent = detail.tanggal || '-';
    document.getElementById('txDetailCategory').textContent = detail.kategori || '-';
    document.getElementById('txDetailDescription').textContent = detail.keterangan || '-';
    document.getElementById('txDetailRecorder').textContent = detail.bendahara || 'Bendahara';
    document.getElementById('txDetailCreatedAt').textContent = detail.created_at || '-';

    const amountEl = document.getElementById('txDetailAmount');
    amountEl.textContent = (isIncome ? '+ ' : '- ') + (detail.nominal_formatted || 'Rp 0');
    amountEl.className = 'text-lg sm:text-xl font-extrabold font-mono mt-0.5 ' + (isIncome ? 'text-status-lunas' : 'text-status-menunggak');

    const iconWrap = document.getElementById('txDetailIconWrap');
    const iconEl = document.getElementById('txDetailIcon');
    iconWrap.className = 'w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 ' + (isIncome ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600');
    iconEl.textContent = isIncome ? 'arrow_downward' : 'arrow_upward';

    const badgeEl = document.getElementById('txDetailTypeBadge');
    badgeEl.textContent = detail.jenis_label || '-';
    badgeEl.className = 'px-2.5 py-1 text-xs font-semibold rounded-lg inline-flex items-center gap-1 flex-shrink-0 ' +
        (isIncome ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/60' : 'bg-rose-50 text-rose-600 border border-rose-200/60');

    const studentRow = document.getElementById('txDetailStudentRow');
    const studentEl = document.getElementById('txDetailStudent');
    if (detail.student_name) {
        studentEl.textContent = detail.student_nis ? `${detail.student_name} (${detail.student_nis})` : detail.student_name;
        studentRow.classList.remove('hidden');
    } else {
        studentRow.classList.add('hidden');
    }

    const allocRow = document.getElementById('txDetailAllocationsRow');
    const allocContainer = document.getElementById('txDetailAllocations');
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

    document.getElementById('txDetailEditBtn').href = detail.edit_url || '#';
    const deleteBtn = document.getElementById('txDetailDeleteBtn');
    deleteBtn.onclick = function() {
        closeTransactionDetail();
        confirmDeleteTransaction(detail.delete_url, detail.keterangan || '-', detail.raw_amount || '0', detail.student_name || '');
    };

    if (!dialog.open) {
        dialog.showModal();
    }
}

function closeTransactionDetail() {
    const dialog = document.getElementById('transactionDetailDialog');
    if (dialog && dialog.open) {
        dialog.close();
    }
}

function confirmDeleteTransaction(deleteUrl, description, amount, user = '') {
    const safeDesc = escapeHtmlText(description);
    const safeUser = escapeHtmlText(user);
    const safeAmount = escapeHtmlText(amount);
    const userDetail = safeUser ? ` (${safeUser})` : '';
    Swal.fire({
        title: 'Hapus Transaksi?',
        html: `<p class="text-xs sm:text-sm text-gray-600 mb-2">Anda akan menghapus transaksi:<br><strong class="text-gray-900">${safeDesc}${userDetail}</strong> (Rp ${safeAmount}).</p><p class="text-[11px] text-red-500 font-medium mb-2">Tindakan ini akan membatalkan alokasi kas terkait dan terekam di riwayat log.</p><p class="text-xs font-semibold text-gray-700 text-left">Alasan Penghapusan <span class="text-red-500">*</span>:</p>`,
        input: 'text',
        inputPlaceholder: 'Tulis alasan penghapusan (wajib diisi)...',
        inputAttributes: {
            autocapitalize: 'off',
            required: 'required',
            class: 'swal2-input text-sm'
        },
        inputValidator: (value) => {
            if (!value || !value.trim()) {
                return 'Alasan penghapusan wajib diisi!';
            }
        },
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#DC2626',
        cancelButtonColor: '#6B7280',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        showLoaderOnConfirm: true,
        preConfirm: (reason) => {
            if (!reason || !reason.trim()) {
                Swal.showValidationMessage('Alasan penghapusan wajib diisi!');
                return false;
            }
            const form = document.getElementById('deleteTransactionForm');
            form.action = deleteUrl;
            document.getElementById('deleteReasonInput').value = reason.trim();
            form.submit();
        }
    });
}
</script>
@endpush
</x-app-layout>

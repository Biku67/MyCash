<x-app-layout>
@section('page-title', 'Data Siswa')

<div class="space-y-6">
    <!-- Header Page Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 font-heading tracking-tight">Data Siswa Kelas</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Kelola data siswa dan akun kelas 
                <span class="font-semibold text-slate-700">{{ $kelas ? $kelas->nama_kelas : 'Belum Ditugaskan' }}</span>.
            </p>
        </div>
        
        <div class="flex flex-wrap items-center gap-2.5">
            @if($kelas)
                <a href="{{ route('wali-kelas.students.create') }}" class="btn-navy py-2.5 px-4 text-xs sm:text-sm font-semibold rounded-xl inline-flex items-center gap-2 shadow-sm transition-all">
                    <span class="material-symbols-outlined text-base">person_add</span>
                    <span>Tambah Siswa</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Quick Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="card p-5 border border-slate-200/80 rounded-2xl shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500">Total Siswa Terdaftar</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1 font-heading">{{ $totalSiswa }} Siswa</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-xl">groups</span>
            </div>
        </div>

        <div class="card p-5 border border-slate-200/80 rounded-2xl shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500">Kelas yang Diampu</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1 font-heading">{{ $kelas ? $kelas->nama_kelas : '-' }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-xl">school</span>
            </div>
        </div>

        <div class="card p-5 border border-slate-200/80 rounded-2xl shadow-sm flex items-center justify-between">
            <div class="min-w-0 pr-2">
                <p class="text-xs font-medium text-slate-500">Bendahara Kelas</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1 font-heading">{{ $bendaharaCount }} <span class="text-xs font-medium text-slate-500">Siswa</span></p>
                <p class="text-[11px] text-slate-500 mt-0.5 truncate" title="{{ $bendaharaNames }}">{{ $bendaharaNames }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-xl">shield_person</span>
            </div>
        </div>
    </div>

    <!-- DataTables Card (Table layout on both mobile and desktop) -->
    <div id="tour-wali-students-table" class="card border border-slate-200/80 rounded-2xl shadow-sm">
        <div tabindex="0" role="region" aria-label="Tabel data siswa kelas" class="p-1.5 sm:p-5 overflow-x-auto md:overflow-visible w-full">
            <table id="waliStudentsTable" class="w-full table-clean text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr>
                        <th class="hidden md:table-cell w-12 text-center">No</th>
                        <th>Nama Siswa & Akun</th>
                        <th class="w-24 sm:w-36 whitespace-nowrap">NIS</th>
                        <th class="hidden md:table-cell w-44">Kontak WhatsApp</th>
                        <th class="text-right whitespace-nowrap w-px">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Native Modal Dialog: Rincian & Aksi Siswa -->
<dialog id="waliStudentDetailDialog" closedby="any" aria-labelledby="wali-student-detail-title"
        class="app-dialog m-auto w-[calc(100%-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-left shadow-2xl">
    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
        <div class="flex items-center gap-3 min-w-0">
            <div id="waliStudentAvatar" class="w-10 h-10 rounded-full bg-navy/10 text-navy flex items-center justify-center font-bold text-sm flex-shrink-0">
                -
            </div>
            <div class="min-w-0">
                <h1 id="wali-student-detail-title" class="text-base font-bold text-slate-900 font-heading truncate">-</h1>
                <span id="waliStudentRoleBadge" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold mt-1">-</span>
            </div>
        </div>
        <button type="button" onclick="closeWaliStudentDetail()"
                class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center transition-colors flex-shrink-0"
                aria-label="Tutup rincian siswa">
            <span class="material-symbols-outlined text-lg">close</span>
        </button>
    </div>

    <div class="p-5 space-y-4 text-xs sm:text-sm max-h-[70dvh] overflow-y-auto">
        <dl class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden bg-white">
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                <dt class="text-xs font-semibold text-slate-500">NIS</dt>
                <dd id="waliStudentNis" class="text-xs font-mono font-semibold text-slate-800 bg-slate-50 px-2.5 py-0.5 rounded-md border border-slate-200/70">-</dd>
            </div>
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                <dt class="text-xs font-semibold text-slate-500 flex-shrink-0">Email Akun</dt>
                <dd id="waliStudentEmail" class="text-xs font-medium text-slate-700 truncate text-right">-</dd>
            </div>
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                <dt class="text-xs font-semibold text-slate-500 flex-shrink-0">Kontak WhatsApp</dt>
                <dd id="waliStudentPhone" class="text-xs font-mono text-slate-700 text-right">-</dd>
            </div>
        </dl>

        <!-- Quick Management Actions (Mobile & Desktop) -->
        <div class="space-y-2 pt-1">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pengelolaan Akun</p>
            <div class="grid grid-cols-2 gap-2">
                <form id="waliStudentRoleForm" method="POST" class="m-0 col-span-2">
                    @csrf
                    <button type="submit" id="waliStudentRoleBtn"
                            class="w-full flex items-center justify-center gap-2 px-3 py-2.5 text-xs font-semibold rounded-xl border transition-colors">
                        <span id="waliStudentRoleIcon" class="material-symbols-outlined text-base">shield_person</span>
                        <span id="waliStudentRoleLabel">Jadikan Bendahara</span>
                    </button>
                </form>

                <form id="waliStudentResetForm" method="POST" class="m-0">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center justify-center gap-1.5 px-3 py-2.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl transition-colors">
                        <span class="material-symbols-outlined text-base text-amber-500">lock_reset</span>
                        <span>Reset Sandi</span>
                    </button>
                </form>

                <a id="waliStudentEditBtn" href="#"
                   class="w-full flex items-center justify-center gap-1.5 px-3 py-2.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl transition-colors">
                    <span class="material-symbols-outlined text-base text-slate-500">edit</span>
                    <span>Edit Data</span>
                </a>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-3.5 rounded-b-2xl">
        <form id="waliStudentDeleteForm" method="POST" class="m-0">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-rose-600 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200/70 rounded-xl transition-colors">
                <span class="material-symbols-outlined text-sm text-rose-500">delete</span>
                <span>Hapus Siswa</span>
            </button>
        </form>
        <button type="button" onclick="closeWaliStudentDetail()" autofocus
                class="btn-navy px-4 py-2 text-xs font-semibold rounded-xl">
            Tutup
        </button>
    </div>
</dialog>

@push('scripts')
<style>
    /* Pastikan baris DataTables dan container tidak clip menu dropdown desktop */
    #tour-wali-students-table { overflow: visible !important; }
    #waliStudentsTable_wrapper { overflow: visible !important; }
    #waliStudentsTable tbody tr { overflow: visible !important; }
    #waliStudentsTable tbody td { overflow: visible !important; }
    .action-dropdown-wrap { position: relative; }
    .action-dropdown { z-index: 50; }
</style>
<script>
let waliStudentsDataTable = null;

$(document).ready(function() {
    waliStudentsDataTable = $('#waliStudentsTable').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: "{{ route('wali-kelas.students.index') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'hidden md:table-cell text-center text-xs text-gray-400 font-mono' },
            { data: 'student_info', name: 'nama' },
            { data: 'nis_badge', name: 'nis', className: 'whitespace-nowrap' },
            { data: 'contact', name: 'no_hp', className: 'hidden md:table-cell' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right whitespace-nowrap' }
        ],
        createdRow: function(row, data, dataIndex) {
            const labels = ['No', 'Nama Siswa & Akun', 'NIS', 'Kontak WhatsApp', 'Aksi'];
            $('td', row).each(function(i) {
                if (labels[i]) $(this).attr('data-label', labels[i]);
            });
            $(row).addClass('cursor-pointer md:cursor-default hover:bg-slate-50/80 transition-colors');
        },
        dom: '<"flex flex-col sm:flex-row justify-between items-stretch sm:items-center mb-3 gap-2.5"lf>rt<"flex flex-col sm:flex-row justify-between items-center mt-3 gap-2.5"ip>',
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Cari nama atau NIS siswa...",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ siswa",
            infoEmpty: "Tidak ada data",
            zeroRecords: "Tidak ditemukan siswa yang cocok",
            paginate: {
                previous: "←",
                next: "→"
            }
        }
    });

    $('#waliStudentsTable tbody').on('click', 'tr', function(e) {
        if (window.innerWidth >= 768) return;
        if ($(e.target).closest('a, button, form').length) return;
        const rowData = waliStudentsDataTable ? waliStudentsDataTable.row(this).data() : null;
        if (rowData && rowData.detail_payload) {
            openWaliStudentDetail(rowData.detail_payload);
        }
    });

    const dlg = document.getElementById('waliStudentDetailDialog');
    if (dlg && typeof window.setupDialogLightDismiss === 'function') {
        window.setupDialogLightDismiss(dlg);
    }
});

function openWaliStudentDetailFromRow(btn) {
    if (!waliStudentsDataTable) return;
    const tr = $(btn).closest('tr');
    const rowData = waliStudentsDataTable.row(tr).data();
    if (rowData && rowData.detail_payload) {
        openWaliStudentDetail(rowData.detail_payload);
    }
}

function openWaliStudentDetail(detail) {
    const dialog = document.getElementById('waliStudentDetailDialog');
    if (!dialog || !detail) return;

    document.getElementById('waliStudentAvatar').textContent = detail.initial || '-';
    document.getElementById('wali-student-detail-title').textContent = detail.nama || '-';
    document.getElementById('waliStudentNis').textContent = detail.nis || '-';
    document.getElementById('waliStudentEmail').textContent = detail.email || '-';
    document.getElementById('waliStudentPhone').textContent = detail.no_hp || '-';
    document.getElementById('waliStudentEditBtn').href = detail.edit_url || '#';

    const roleBadge = document.getElementById('waliStudentRoleBadge');
    const roleForm = document.getElementById('waliStudentRoleForm');
    const roleBtn = document.getElementById('waliStudentRoleBtn');
    const roleIcon = document.getElementById('waliStudentRoleIcon');
    const roleLabel = document.getElementById('waliStudentRoleLabel');

    if (detail.is_bendahara) {
        roleBadge.textContent = 'Bendahara Kelas';
        roleBadge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 mt-1';
        roleForm.action = detail.revoke_url;
        roleForm.onsubmit = (e) => confirmRevokeBendahara(e, detail.nama);
        roleBtn.className = 'w-full flex items-center justify-center gap-2 px-3 py-2.5 text-xs font-semibold rounded-xl border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100 transition-colors';
        roleIcon.textContent = 'person_remove';
        roleLabel.textContent = 'Cabut Status Bendahara';
    } else {
        roleBadge.textContent = 'Siswa Reguler';
        roleBadge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200 mt-1';
        roleForm.action = detail.appoint_url;
        roleForm.onsubmit = (e) => confirmAppointBendahara(e, detail.nama);
        roleBtn.className = 'w-full flex items-center justify-center gap-2 px-3 py-2.5 text-xs font-semibold rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 transition-colors';
        roleIcon.textContent = 'shield_person';
        roleLabel.textContent = 'Jadikan Bendahara Kelas';
    }

    const resetForm = document.getElementById('waliStudentResetForm');
    resetForm.action = detail.reset_url;
    resetForm.onsubmit = (e) => confirmResetPasswordStudent(e, detail.nama, detail.nis);

    const deleteForm = document.getElementById('waliStudentDeleteForm');
    deleteForm.action = detail.delete_url;
    deleteForm.onsubmit = (e) => confirmDeleteStudent(e, detail.nama);

    if (typeof window.setupDialogLightDismiss === 'function') {
        window.setupDialogLightDismiss(dialog);
    }
    if (!dialog.open) {
        dialog.showModal();
    }
}

function closeWaliStudentDetail() {
    const dialog = document.getElementById('waliStudentDetailDialog');
    if (dialog && dialog.open) {
        dialog.close();
    }
}

function escapeWaliHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

function confirmResetPasswordStudent(event, name, nis) {
    event.preventDefault();
    closeWaliStudentDetail();
    const form = event.target;
    const safeName = escapeWaliHtml(name);
    const safeNis = escapeWaliHtml(nis);
    Swal.fire({
        title: 'Reset Password Siswa?',
        html: `Password login untuk siswa <strong>${safeName}</strong> akan direset ke nomor NIS default: <br><span class="font-mono text-base font-bold text-navy mt-1.5 inline-block bg-slate-100 px-3 py-1 rounded-lg border border-slate-200">${safeNis}</span>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#1B4F72',
        cancelButtonColor: '#64748B',
        confirmButtonText: 'Ya, Reset Password',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
    return false;
}

function confirmAppointBendahara(event, name) {
    event.preventDefault();
    closeWaliStudentDetail();
    const form = event.target;
    const safeName = escapeWaliHtml(name);
    Swal.fire({
        title: 'Tunjuk Sebagai Bendahara?',
        html: `Apakah Anda yakin ingin menunjuk <strong>${safeName}</strong> sebagai Bendahara Kelas?<br><span class="text-xs text-slate-500 mt-2 block">Siswa akan mendapatkan hak akses Bendahara untuk mengelola kas kelas.</span>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#059669',
        cancelButtonColor: '#64748B',
        confirmButtonText: 'Ya, Tunjuk Bendahara',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
    return false;
}

function confirmRevokeBendahara(event, name) {
    event.preventDefault();
    closeWaliStudentDetail();
    const form = event.target;
    const safeName = escapeWaliHtml(name);
    Swal.fire({
        title: 'Cabut Status Bendahara?',
        html: `Apakah Anda yakin ingin mencabut status Bendahara dari <strong>${safeName}</strong>?<br><span class="text-xs text-rose-500 mt-2 block">Hak akses bendahara akan dicabut dan akun kembali menjadi siswa reguler.</span>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#DC2626',
        cancelButtonColor: '#6B7280',
        confirmButtonText: 'Ya, Cabut Status',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
    return false;
}

function confirmDeleteStudent(event, name) {
    event.preventDefault();
    closeWaliStudentDetail();
    const form = event.target;
    const safeName = escapeWaliHtml(name);
    Swal.fire({
        title: 'Hapus Siswa?',
        html: `Apakah Anda yakin ingin menghapus siswa <strong>${safeName}</strong>?<br><span class="text-xs text-gray-500 mt-2 block">Catatan: Siswa hanya dapat dihapus apabila belum memiliki riwayat transaksi kas.</span>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#DC2626',
        cancelButtonColor: '#6B7280',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
    return false;
}

// Dropdown toggle untuk kolom Aksi Siswa (Desktop)
function toggleActionDropdown(btn) {
    const wrap = btn.closest('.action-dropdown-wrap');
    const dropdown = wrap.querySelector('.action-dropdown');
    const isHidden = dropdown.classList.contains('hidden');

    document.querySelectorAll('.action-dropdown').forEach(d => {
        d.classList.add('hidden');
        d.classList.remove('bottom-full', 'mb-1.5');
        d.classList.add('top-full', 'mt-1.5');
        d.style.left = '';
        d.style.right = '';
    });

    if (isHidden) {
        dropdown.classList.remove('hidden');

        const btnRect = btn.getBoundingClientRect();
        const dropdownHeight = 200;
        const spaceBelow = window.innerHeight - btnRect.bottom;

        if (spaceBelow < dropdownHeight && btnRect.top > dropdownHeight) {
            dropdown.classList.remove('top-full', 'mt-1.5');
            dropdown.classList.add('bottom-full', 'mb-1.5');
        } else {
            dropdown.classList.remove('bottom-full', 'mb-1.5');
            dropdown.classList.add('top-full', 'mt-1.5');
        }

        dropdown.style.right = '0';
        dropdown.style.left = 'auto';
    }
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.action-dropdown-wrap')) {
        document.querySelectorAll('.action-dropdown').forEach(d => {
            d.classList.add('hidden');
        });
    }
});
</script>
@endpush
</x-app-layout>

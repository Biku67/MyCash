<x-app-layout>
@section('page-title', 'Kategori Kas')

<div x-data="{
    showCreateModal: false,
    showEditModal: false,
    editId: null,
    editNama: '',
    editTipe: 'pemasukan',
    editHasTransactions: false,
    editActionUrl: ''
}"
@edit-category.window="
    editId = $event.detail.id;
    editNama = $event.detail.nama_kategori;
    editTipe = $event.detail.tipe;
    editHasTransactions = $event.detail.transaksi_kas_count > 0;
    editActionUrl = '{{ url('/bendahara/categories') }}/' + $event.detail.id;
    showEditModal = true;
"
class="space-y-6">

    <!-- Header Page Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 font-heading tracking-tight">Kategori Kas Kelas</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Kelola daftar kategori pemasukan dan pengeluaran kas kelas 
                <span class="font-semibold text-slate-700">{{ $kelas ? $kelas->nama_kelas : 'Anda' }}</span>.
            </p>
        </div>
        
        <div class="flex flex-wrap items-center gap-2.5">
            <button @click="showCreateModal = true" class="btn-navy py-2.5 px-4 text-xs sm:text-sm font-semibold rounded-xl inline-flex items-center gap-2 shadow-sm transition-all">
                <span class="material-symbols-outlined text-base">add</span>
                <span>Tambah Kategori</span>
            </button>
        </div>
    </div>

    <!-- Quick Stats Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
        <div class="card p-4 sm:p-5 border border-slate-200/80 rounded-2xl shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] sm:text-xs font-medium text-slate-500">Total Kategori</p>
                <p class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1 font-heading">{{ $totalCategories }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-xl">category</span>
            </div>
        </div>

        <div class="card p-4 sm:p-5 border border-slate-200/80 rounded-2xl shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] sm:text-xs font-medium text-slate-500">Pemasukan</p>
                <p class="text-xl sm:text-2xl font-extrabold text-emerald-600 mt-1 font-heading">{{ $incomeCount }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-xl">arrow_downward</span>
            </div>
        </div>

        <div class="card p-4 sm:p-5 border border-slate-200/80 rounded-2xl shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] sm:text-xs font-medium text-slate-500">Pengeluaran</p>
                <p class="text-xl sm:text-2xl font-extrabold text-rose-600 mt-1 font-heading">{{ $expenseCount }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-xl">arrow_upward</span>
            </div>
        </div>

        <div class="card p-4 sm:p-5 border border-slate-200/80 rounded-2xl shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] sm:text-xs font-medium text-slate-500">Kustom Kelas</p>
                <p class="text-xl sm:text-2xl font-extrabold text-indigo-600 mt-1 font-heading">{{ $customCount }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-xl">tune</span>
            </div>
        </div>
    </div>

    <!-- Info Banner -->
    <div class="p-4 rounded-2xl bg-blue-50/70 border border-blue-200/80 text-blue-900 flex items-start gap-3 shadow-xs">
        <span class="material-symbols-outlined text-blue-600 mt-0.5 text-xl flex-shrink-0">info</span>
        <div class="text-xs sm:text-sm leading-relaxed">
            <span class="font-semibold text-blue-950">Petunjuk Penggunaan:</span>
            Kategori berlabel <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 font-semibold text-[11px]">Sistem</span> merupakan kategori standar yang dapat digunakan bersama. Anda dapat menambahkan <strong>Kategori Kustom</strong> khusus untuk kelas Anda yang otomatis tersedia pada pilihan saat mencatat transaksi dan laporan kas.
        </div>
    </div>

    <!-- Yajra DataTables Card -->
    <div class="card overflow-hidden border border-slate-200/80 rounded-2xl shadow-sm">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 font-heading">Daftar Kategori Kas</h2>
                <p class="text-xs text-slate-500">Kelola dan pantau seluruh kategori kas yang tersedia.</p>
            </div>
        </div>

        <div class="p-2 sm:p-5 overflow-x-visible sm:overflow-x-auto w-full">
            <table id="categoriesTable" class="w-full table-clean table-responsive-cards text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Nama Kategori</th>
                        <th class="w-36">Jenis Transaksi</th>
                        <th class="w-36">Cakupan / Asal</th>
                        <th class="w-32 text-center">Riwayat Kas</th>
                        <th class="text-right whitespace-nowrap w-px">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Kategori -->
    <div x-show="showCreateModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4"
         style="display: none;">
        
        <div @click.away="showCreateModal = false" class="card bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200/80">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-navy/10 text-navy flex items-center justify-center">
                        <span class="material-symbols-outlined text-xl">category</span>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 font-heading">Tambah Kategori Baru</h3>
                </div>
                <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600">
                    <span class="material-symbols-outlined text-xl">close</span>
                </button>
            </div>

            <form method="POST" action="{{ route('bendahara.categories.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Kategori <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_kategori" required maxlength="100"
                           class="input-clean w-full px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-800 bg-white border border-slate-200 rounded-xl"
                           placeholder="Contoh: Kas Wisata / Perlengkapan Mading">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Transaksi <span class="text-rose-500">*</span></label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition-colors">
                            <input type="radio" name="tipe" value="pemasukan" class="text-navy focus:ring-navy" checked>
                            <span class="text-xs font-semibold text-emerald-700">Pemasukan</span>
                        </label>
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition-colors">
                            <input type="radio" name="tipe" value="pengeluaran" class="text-navy focus:ring-navy">
                            <span class="text-xs font-semibold text-rose-700">Pengeluaran</span>
                        </label>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="btn-navy py-2 px-4 text-xs font-semibold rounded-xl inline-flex items-center gap-1.5 shadow-sm">
                        <span class="material-symbols-outlined text-sm">save</span>
                        <span>Simpan Kategori</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Kategori -->
    <div x-show="showEditModal" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4"
         style="display: none;">
        
        <div @click.away="showEditModal = false" class="card bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200/80">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-navy/10 text-navy flex items-center justify-center">
                        <span class="material-symbols-outlined text-xl">edit_note</span>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 font-heading">Edit Kategori</h3>
                </div>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600">
                    <span class="material-symbols-outlined text-xl">close</span>
                </button>
            </div>

            <form method="POST" :action="editActionUrl" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Kategori <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_kategori" x-model="editNama" required maxlength="100"
                           class="input-clean w-full px-3.5 py-2.5 text-xs sm:text-sm font-medium text-slate-800 bg-white border border-slate-200 rounded-xl">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Transaksi <span class="text-rose-500">*</span></label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition-colors"
                               :class="{ 'opacity-60 cursor-not-allowed': editHasTransactions }">
                            <input type="radio" name="tipe" value="pemasukan" x-model="editTipe" :disabled="editHasTransactions" class="text-navy focus:ring-navy">
                            <span class="text-xs font-semibold text-emerald-700">Pemasukan</span>
                        </label>
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition-colors"
                               :class="{ 'opacity-60 cursor-not-allowed': editHasTransactions }">
                            <input type="radio" name="tipe" value="pengeluaran" x-model="editTipe" :disabled="editHasTransactions" class="text-navy focus:ring-navy">
                            <span class="text-xs font-semibold text-rose-700">Pengeluaran</span>
                        </label>
                    </div>
                    <template x-if="editHasTransactions">
                        <p class="text-[11px] text-amber-600 mt-1 flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs">info</span>
                            Jenis tidak dapat diubah karena kategori sudah digunakan dalam transaksi kas.
                        </p>
                    </template>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="btn-navy py-2 px-4 text-xs font-semibold rounded-xl inline-flex items-center gap-1.5 shadow-sm">
                        <span class="material-symbols-outlined text-sm">save</span>
                        <span>Perbarui Kategori</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    $('#categoriesTable').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: "{{ route('bendahara.categories.index') }}",
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center text-xs text-slate-400 font-mono' },
            { data: 'category_name', name: 'nama_kategori' },
            { data: 'type_badge', name: 'tipe', className: 'whitespace-nowrap' },
            { data: 'source_badge', name: 'kode_kelas', className: 'whitespace-nowrap' },
            { data: 'usage_badge', name: 'transaksi_kas_count', orderable: false, searchable: false, className: 'text-center whitespace-nowrap' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right whitespace-nowrap' }
        ],
        createdRow: function(row, data, dataIndex) {
            const labels = ['No', 'Nama Kategori', 'Jenis Transaksi', 'Cakupan', 'Riwayat Kas', 'Aksi'];
            $('td', row).each(function(i) {
                if (labels[i]) $(this).attr('data-label', labels[i]);
            });
        },
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Cari nama kategori...",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ kategori",
            infoEmpty: "Tidak ada data kategori",
            infoFiltered: "(disaring dari _MAX_ total)",
            paginate: {
                previous: "←",
                next: "→"
            },
            emptyTable: "Belum ada kategori yang tercatat",
            zeroRecords: "Tidak ada kategori yang cocok"
        },
        dom: '<"flex flex-col sm:flex-row justify-between items-center mb-4 gap-3"lf>rt<"flex flex-col sm:flex-row justify-between items-center mt-4 gap-3"ip>',
        pageLength: 10
    });
});

window.openEditCategory = function(cat) {
    window.dispatchEvent(new CustomEvent('edit-category', { detail: cat }));
};

function confirmDeleteCategory(event, name, hasTransactions) {
    event.preventDefault();
    const form = event.target;

    if (hasTransactions) {
        Swal.fire({
            title: 'Kategori Tidak Dapat Dihapus',
            text: `Kategori "${name}" sudah digunakan dalam catatan transaksi kas kelas. Hapus atau ubah transaksi terkait terlebih dahulu jika ingin menghapus kategori ini.`,
            icon: 'warning',
            confirmButtonColor: '#1B4F72',
            confirmButtonText: 'Mengerti'
        });
        return false;
    }

    Swal.fire({
        title: 'Hapus Kategori?',
        html: `Apakah Anda yakin ingin menghapus kategori <strong>${name}</strong>? Tindakan ini tidak dapat dibatalkan.`,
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
</script>
@endpush
</x-app-layout>

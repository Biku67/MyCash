<x-app-layout>
@section('page-title', 'Checklist Kas Siswa')

<div class="space-y-6">
    <!-- Header Page Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 font-heading">Checklist Kas Siswa</h1>
                @if($kelas)
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        Kelas {{ $kelas->nama_kelas ?? $kelas->kode_kelas }}
                    </span>
                @endif
            </div>
            @if($kelas)
                <p class="text-slate-400 text-xs sm:text-sm mt-1" id="studentCount">{{ $students->count() }} siswa terdaftar dalam kelas ini</p>
            @endif
        </div>
    </div>

    @if(!$kelas)
        <div class="card p-12 text-center text-slate-400 border border-slate-200/80 rounded-2xl shadow-sm">
            <span class="material-symbols-outlined text-5xl mb-2 text-slate-300">school</span>
            <h3 class="text-base font-bold text-slate-700">Belum Ada Kelas</h3>
            <p class="text-xs text-slate-500 mt-1">Anda belum ditugaskan sebagai wali kelas. Silakan hubungi admin sekolah.</p>
        </div>
    @else
        <!-- Multi-Class Selector Pills (if wali kelas manages > 1 class) -->
        @if(isset($kelasList) && $kelasList->count() > 1)
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <span class="text-xs text-slate-500 font-semibold whitespace-nowrap">Pilih Kelas:</span>
                @foreach($kelasList as $k)
                    <a href="{{ route('wali-kelas.checklist.index', ['kode_kelas' => $k->kode_kelas]) }}" 
                       class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap {{ $selectedKodeKelas === $k->kode_kelas ? 'bg-navy text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        {{ $k->nama_kelas ?? $k->kode_kelas }}
                    </a>
                @endforeach
            </div>
        @endif

        <!-- Parameter Info Card Banner -->
        <div id="tour-wali-checklist-banner" class="card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div>
                    <p class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Ketentuan Iuran Kelas</p>
                    <p class="text-sm font-bold text-slate-800 font-heading mt-0.5">
                        Periode: <span class="text-navy font-semibold">{{ $feePeriodType === 'mingguan' ? 'Mingguan (M1 - M24)' : ($kelas->bulan_mulai ?? 'Jan') . ' - ' . ($kelas->bulan_selesai ?? 'Des') . ' · ' . count($periods) . ' Bulan' }}</span> 
                        <span class="text-slate-300 mx-1.5">&bull;</span> 
                        Nominal Standar: <span class="text-emerald-600 font-bold">Rp {{ number_format($feeAmount, 0, ',', '.') }}</span>
                    </p>
                </div>
            </div>
            <div class="text-xs text-slate-600 flex items-center gap-2 bg-slate-50 px-3.5 py-2 rounded-xl border border-slate-200/60">
                <span class="material-symbols-outlined text-teal-600 text-base flex-shrink-0">sync</span>
                <span>Status pembayaran terisi <b>otomatis</b> berdasarkan catatan kas dari bendahara kelas.</span>
            </div>
        </div>

        <!-- Mobile Compact Table & Detail Dialog (< md) -->
        <x-checklist-mobile-table
            :students="$students"
            :periods="$periods"
            containerId="tour-wali-checklist-mobile"
            :showSearch="true"
            :isBendaharaTour="false"
            emptyText="Belum ada data siswa di kelas ini."
        />

        <!-- Matrix Checklist Kas Card (Desktop View) -->
        <div id="tour-wali-checklist-matrix" class="card overflow-hidden hidden md:block">
            <div class="p-4 sm:p-5 overflow-x-auto w-full">
                <table id="studentsTable" class="w-full table-clean text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-navy/5 text-navy border-b border-navy/10">
                            <th class="w-8 text-center !py-2.5 !px-1 font-bold text-[11px] uppercase tracking-wider">No</th>
                            <th class="min-w-[130px] max-w-[160px] !py-2.5 !px-2 font-bold text-[11px] uppercase tracking-wider">Nama Siswa</th>
                            <th class="min-w-[70px] !py-2.5 !px-1.5 font-bold text-[11px] uppercase tracking-wider">NIS</th>
                            @foreach($periods as $period)
                                <th class="text-center min-w-[36px] lg:min-w-[42px] !px-0.5 !py-2 font-bold text-[10px] uppercase tracking-wider">
                                    <span class="block leading-tight text-slate-700 font-extrabold">{{ $period }}</span>
                                </th>
                            @endforeach
                            <th class="min-w-[95px] !py-2.5 !px-2 text-right font-bold text-[11px] uppercase tracking-wider">Total Dibayar</th>
                            <th class="min-w-[95px] !py-2.5 !px-2 text-right font-bold text-[11px] uppercase tracking-wider">Belum Dibayar</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Dimuat via AJAX Yajra DataTables --}}
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<script>
$(document).ready(function() {
    $('#studentsTable').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        pageLength: 15,
        ajax: {
            url: "{{ route('wali-kelas.checklist.index') }}",
            data: function(d) {
                d.kode_kelas = "{{ $selectedKodeKelas }}";
            }
        },
        columns: [
            { 
                data: 'DT_RowIndex', 
                name: 'DT_RowIndex', 
                orderable: false, 
                searchable: false, 
                className: 'text-center font-medium text-gray-500 !py-2 !px-1 text-xs' 
            },
            { 
                data: 'student_info', 
                name: 'nama', 
                orderable: true, 
                searchable: true, 
                className: '!py-2 !px-2' 
            },
            { 
                data: 'nis_formatted', 
                name: 'nis', 
                orderable: true, 
                searchable: true, 
                className: '!py-2 !px-1.5' 
            },
            @foreach($periods as $index => $period)
            { 
                data: 'period_{{ $index }}', 
                name: 'period_{{ $index }}', 
                orderable: false, 
                searchable: false, 
                className: 'text-center align-middle !px-0.5 !py-1.5' 
            },
            @endforeach
            { 
                data: 'total_contributed', 
                name: 'contributed', 
                orderable: true, 
                searchable: false, 
                className: '!py-2 !px-2 text-right' 
            },
            { 
                data: 'total_debt', 
                name: 'outstanding_debt', 
                orderable: true, 
                searchable: false, 
                className: '!py-2 !px-2 text-right' 
            }
        ],
        createdRow: function(row, data, dataIndex) {
            $(row).addClass('hover:bg-navy/5 transition-colors duration-150 border-b border-slate-100');
            $('td', row).each(function() {
                if ($(this).find('.bg-emerald-100\\/90, span:contains("✓")').length) {
                    $(this).addClass('bg-emerald-50/50');
                } else if ($(this).find('.bg-amber-100, .partial-badge').length) {
                    $(this).addClass('bg-amber-50/60');
                }
            });
        },
        dom: '<"flex flex-col sm:flex-row justify-between items-center mb-4 gap-3"lf>rt<"flex flex-col sm:flex-row justify-between items-center mt-4 gap-3"ip>',
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Cari siswa atau NIS...",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ siswa",
            infoEmpty: "Tidak ada data",
            zeroRecords: "Tidak ada siswa yang sesuai",
            paginate: {
                previous: "←",
                next: "→"
            }
        }
    });
});
</script>
</x-app-layout>

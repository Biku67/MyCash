@props([
    'students',
    'periods' => [],
    'containerId' => 'checklist-mobile-container',
    'showSearch' => true,
    'isBendaharaTour' => false,
    'emptyText' => 'Belum ada data siswa di kelas ini.',
])

@php
    $mobileStudentsPayload = $students->map(function ($s) use ($periods) {
        $totalPeriods = count($periods);
        $paidCount = count($s->paid_periods ?? []);
        $pct = $totalPeriods > 0 ? round(($paidCount / $totalPeriods) * 100) : 0;

        $periodItems = collect($periods)->map(function ($p) use ($s) {
            $isPaid = in_array($p, $s->paid_periods ?? []);
            $partial = (float) ($s->partial_periods[$p] ?? 0);
            return [
                'period' => $p,
                'status' => $isPaid ? 'paid' : ($partial > 0 ? 'partial' : 'unpaid'),
                'partial_short' => $partial >= 1000 ? round($partial / 1000, 1) . 'k' : (string) $partial,
                'partial_formatted' => 'Rp ' . number_format($partial, 0, ',', '.'),
            ];
        })->values()->all();

        $statusKey = $s->outstanding_debt <= 0 ? 'lunas' : ($s->contributed > 0 ? 'dicicil' : 'menunggak');

        return [
            'id' => $s->id,
            'nama' => $s->nama,
            'initial' => strtoupper(substr($s->nama, 0, 1)),
            'nis' => $s->nis ?? '-',
            'contact' => $s->user->email ?? $s->no_hp ?? '-',
            'contributed_formatted' => 'Rp ' . number_format($s->contributed, 0, ',', '.'),
            'outstanding_formatted' => 'Rp ' . number_format($s->outstanding_debt, 0, ',', '.'),
            'paid_count' => $paidCount,
            'total_periods' => $totalPeriods,
            'pct' => $pct,
            'status_key' => $statusKey,
            'status_label' => $statusKey === 'lunas' ? 'Lunas' : ($statusKey === 'dicicil' ? 'Dicicil' : 'Menunggak'),
            'periods' => $periodItems,
        ];
    })->values();
@endphp

<!-- Mobile Compact Checklist Table (< md) + Native Detail Dialog -->
<div class="block md:hidden mb-6" x-data="{
    searchQuery: '',
    currentPage: 1,
    pageSize: 8,
    studentsList: {{ Js::from($mobileStudentsPayload) }},
    selected: null,
    get filtered() {
        if (!this.searchQuery) return this.studentsList;
        const q = this.searchQuery.toLowerCase().trim();
        return this.studentsList.filter(s =>
            (s.nama && s.nama.toLowerCase().includes(q)) ||
            (s.nis && s.nis.toLowerCase().includes(q))
        );
    },
    get totalPages() {
        return Math.max(1, Math.ceil(this.filtered.length / this.pageSize));
    },
    get paginatedIds() {
        const start = (this.currentPage - 1) * this.pageSize;
        return this.filtered.slice(start, start + this.pageSize).map(s => s.id);
    },
    isShown(id) {
        return this.paginatedIds.includes(id);
    },
    openDetail(id) {
        const found = this.studentsList.find(s => s.id === id);
        if (!found) return;
        this.selected = found;
        this.$nextTick(() => {
            const dlg = this.$refs.detailDialog;
            if (!dlg) return;
            if (typeof window.setupDialogLightDismiss === 'function') {
                window.setupDialogLightDismiss(dlg);
            }
            if (!dlg.open) dlg.showModal();
        });
    },
    closeDetail() {
        if (this.$refs.detailDialog && this.$refs.detailDialog.open) {
            this.$refs.detailDialog.close();
        }
    },
    nextPage() {
        if (this.currentPage < this.totalPages) {
            this.currentPage++;
            this.scrollToMobileTop();
        }
    },
    prevPage() {
        if (this.currentPage > 1) {
            this.currentPage--;
            this.scrollToMobileTop();
        }
    },
    setPage(p) {
        this.currentPage = p;
        this.scrollToMobileTop();
    },
    scrollToMobileTop() {
        const el = document.getElementById('{{ $containerId }}');
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}">
    @if($showSearch)
        <!-- Quick Live Search -->
        <div class="mb-3">
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-lg pointer-events-none">search</span>
                <input type="text"
                       x-model="searchQuery"
                       @input="currentPage = 1"
                       placeholder="Cari nama atau NIS siswa..."
                       class="w-full pl-9 pr-3 py-2.5 text-xs bg-white border border-gray-200 rounded-xl focus:border-teal-accent focus:ring-1 focus:ring-teal-accent outline-none shadow-sm transition-all"
                       aria-label="Cari siswa untuk checklist kas">
            </div>
        </div>
    @endif

    <!-- Mobile Table Container -->
    <div id="{{ $containerId }}" class="card overflow-hidden border border-slate-200/80 shadow-sm">
        <div tabindex="0" role="region" aria-label="Tabel checklist kas siswa" class="overflow-x-auto w-full">
            <table class="w-full table-clean text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-navy/5 text-navy border-b border-navy/10">
                        <th class="!py-2.5 !px-2.5 font-bold text-[10px] uppercase tracking-wider">Siswa</th>
                        <th class="!py-2.5 !px-1.5 font-bold text-[10px] uppercase tracking-wider text-center">Status</th>
                        <th class="!py-2.5 !px-2 font-bold text-[10px] uppercase tracking-wider text-right">Kas</th>
                        <th class="!py-2.5 !px-2.5 font-bold text-[10px] uppercase tracking-wider text-right w-px">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $student)
                        @php
                            $totalPeriods = count($periods);
                            $paidCount = count($student->paid_periods ?? []);
                            $pct = $totalPeriods > 0 ? round(($paidCount / $totalPeriods) * 100) : 0;
                        @endphp
                        <tr x-show="isShown({{ $student->id }})"
                            @click="if (!$event.target.closest('button, a')) openDetail({{ $student->id }})"
                            class="cursor-pointer hover:bg-navy/5 transition-colors">
                            <td class="!py-2.5 !px-2.5">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="w-7 h-7 rounded-full bg-navy/10 text-navy flex items-center justify-center font-bold text-[11px] flex-shrink-0 select-none">
                                        {{ strtoupper(substr($student->nama, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0 max-w-[95px]">
                                        <p class="font-bold text-slate-800 text-[11px] truncate leading-tight">{{ $student->nama }}</p>
                                        <p class="text-[10px] text-slate-400 font-mono truncate mt-0.5">{{ $student->nis ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="!py-2.5 !px-1.5 text-center whitespace-nowrap">
                                @if($student->outstanding_debt <= 0)
                                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Lunas
                                    </span>
                                @elseif($student->contributed > 0)
                                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-amber-50 text-amber-700 border border-amber-200/70 inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Dicicil
                                    </span>
                                @else
                                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-rose-50 text-rose-700 border border-rose-200/70 inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Menunggak
                                    </span>
                                @endif
                                <span class="block text-[9px] font-semibold text-slate-400 mt-0.5">{{ $paidCount }}/{{ $totalPeriods }} ({{ $pct }}%)</span>
                            </td>
                            <td class="!py-2.5 !px-2 text-right whitespace-nowrap">
                                <span @if($isBendaharaTour && $loop->first) id="tour-bendahara-col-paid-mobile" @endif
                                      class="block font-bold text-status-lunas text-[11px] leading-tight total-paid-{{ $student->id }}">
                                    Rp {{ number_format($student->contributed, 0, ',', '.') }}
                                </span>
                                <span @if($isBendaharaTour && $loop->first) id="tour-bendahara-col-debt-mobile" @endif
                                      class="block font-semibold text-status-menunggak text-[10px] leading-tight mt-0.5 total-debt-{{ $student->id }}">
                                    Sisa: Rp {{ number_format($student->outstanding_debt, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="!py-2.5 !px-2.5 text-right whitespace-nowrap">
                                <button type="button"
                                        @if($isBendaharaTour && $loop->first) id="tour-bendahara-col-periods-mobile" @endif
                                        @click.stop="openDetail({{ $student->id }})"
                                        class="inline-flex items-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-navy bg-navy/5 hover:bg-navy/10 border border-navy/15 rounded-lg transition-colors"
                                        aria-label="Lihat rincian kas {{ $student->nama }}">
                                    <span class="material-symbols-outlined text-sm">visibility</span>
                                    <span>Detail</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-gray-400">
                                <span class="material-symbols-outlined text-3xl mb-1 text-gray-300 block">group_off</span>
                                <p class="text-xs">{{ $emptyText }}</p>
                            </td>
                        </tr>
                    @endforelse

                    {{-- Empty Search Results Row --}}
                    <tr x-show="studentsList.length > 0 && filtered.length === 0" style="display: none;">
                        <td colspan="4" class="py-8 text-center text-gray-400">
                            <span class="material-symbols-outlined text-3xl mb-1 text-gray-300 block">search_off</span>
                            <p class="text-xs font-semibold text-gray-600">Tidak ditemukan siswa</p>
                            <p class="text-[11px] text-gray-400 mt-0.5">Coba ubah kata kunci pencarian nama atau NIS.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Pagination Bar --}}
    <div x-show="filtered.length > pageSize" class="mt-3 pt-3 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-2.5" style="display: none;">
        <div class="text-[11px] text-slate-500 font-medium text-center">
            Menampilkan <span class="font-bold text-slate-800" x-text="((currentPage - 1) * pageSize) + 1"></span> -
            <span class="font-bold text-slate-800" x-text="Math.min(currentPage * pageSize, filtered.length)"></span> dari
            <span class="font-bold text-slate-800" x-text="filtered.length"></span> siswa
        </div>

        <nav aria-label="Navigasi halaman tabel checklist kas" class="flex items-center gap-1 select-none">
            <button type="button"
                    @click="prevPage()"
                    :disabled="currentPage === 1"
                    class="min-w-[34px] h-8 px-2 rounded-lg flex items-center justify-center border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 disabled:opacity-30 disabled:pointer-events-none transition-colors"
                    aria-label="Halaman sebelumnya">
                <span class="material-symbols-outlined text-sm">chevron_left</span>
            </button>

            <template x-for="p in totalPages" :key="p">
                <button type="button"
                        @click="setPage(p)"
                        x-show="totalPages <= 5 || Math.abs(p - currentPage) <= 1 || p === 1 || p === totalPages"
                        :class="currentPage === p
                            ? 'bg-navy text-white font-bold shadow-2xs border-navy'
                            : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50'"
                        class="min-w-[34px] h-8 px-2 rounded-lg text-xs flex items-center justify-center transition-all border"
                        :aria-current="currentPage === p ? 'page' : false"
                        :aria-label="'Halaman ' + p"
                        x-text="p">
                </button>
            </template>

            <button type="button"
                    @click="nextPage()"
                    :disabled="currentPage === totalPages"
                    class="min-w-[34px] h-8 px-2 rounded-lg flex items-center justify-center border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 disabled:opacity-30 disabled:pointer-events-none transition-colors"
                    aria-label="Halaman berikutnya">
                <span class="material-symbols-outlined text-sm">chevron_right</span>
            </button>
        </nav>
    </div>

    <!-- Native Modal Dialog: Rincian Checklist Kas Siswa -->
    <dialog id="{{ $containerId }}-dialog" x-ref="detailDialog" closedby="any"
            aria-labelledby="{{ $containerId }}-dialog-title"
            class="app-dialog m-auto w-[calc(100%-1.5rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-left shadow-2xl">
        <template x-if="selected">
            <div>
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-navy/10 text-navy flex items-center justify-center font-bold text-sm flex-shrink-0"
                             x-text="selected.initial"></div>
                        <div class="min-w-0">
                            <h1 id="{{ $containerId }}-dialog-title" class="text-sm font-bold text-slate-900 font-heading truncate" x-text="selected.nama"></h1>
                            <p class="text-[11px] text-slate-400 font-mono truncate" x-text="'NIS: ' + selected.nis"></p>
                        </div>
                    </div>
                    <button type="button" @click="closeDetail()"
                            class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 inline-flex items-center justify-center transition-colors flex-shrink-0"
                            aria-label="Tutup rincian checklist siswa">
                        <span class="material-symbols-outlined text-lg">close</span>
                    </button>
                </div>

                <div class="p-5 space-y-4 max-h-[70dvh] overflow-y-auto">
                    <!-- Summary Strip -->
                    <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] text-slate-500 truncate" x-text="selected.contact"></span>
                            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full inline-flex items-center gap-1 flex-shrink-0"
                                  :class="selected.status_key === 'lunas'
                                      ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/60'
                                      : (selected.status_key === 'dicicil'
                                          ? 'bg-amber-50 text-amber-700 border border-amber-200/60'
                                          : 'bg-rose-50 text-rose-700 border border-rose-200/60')">
                                <span x-text="selected.status_label"></span>
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-1 border-t border-slate-200/60">
                            <div>
                                <span class="text-[10px] text-slate-400 uppercase font-semibold block">Total Dibayar</span>
                                <span class="font-bold text-status-lunas text-xs" x-text="selected.contributed_formatted"></span>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] text-slate-400 uppercase font-semibold block">Sisa Tagihan</span>
                                <span class="font-bold text-status-menunggak text-xs" x-text="selected.outstanding_formatted"></span>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <div class="flex items-center gap-2 pt-1">
                            <div class="flex-1 bg-slate-200/80 rounded-full h-2 overflow-hidden">
                                <div class="h-2 rounded-full transition-all duration-300"
                                     :class="selected.pct >= 100 ? 'bg-emerald-500' : (selected.pct > 0 ? 'bg-gradient-to-r from-amber-400 to-teal-accent' : 'bg-gray-300')"
                                     :style="'width: ' + selected.pct + '%'"></div>
                            </div>
                            <span class="text-[10px] font-bold text-slate-600 flex-shrink-0"
                                  x-text="selected.paid_count + '/' + selected.total_periods + ' (' + selected.pct + '%)'"></span>
                        </div>
                    </div>

                    <!-- Rincian Grid Periode -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider"
                                  x-text="'Status Periode (' + selected.total_periods + ')'"></span>
                            <span class="text-[10px] font-semibold text-slate-500"
                                  x-text="selected.paid_count + '/' + selected.total_periods + ' Terbayar'"></span>
                        </div>
                        <div class="grid grid-cols-4 gap-1.5">
                            <template x-for="item in selected.periods" :key="item.period">
                                <div class="flex items-center justify-between px-2 py-1.5 rounded-lg border select-none"
                                     :class="item.status === 'paid'
                                         ? 'bg-emerald-50/90 text-emerald-800 border-emerald-300/80'
                                         : (item.status === 'partial'
                                             ? 'bg-amber-50/90 text-amber-800 border-amber-300/80'
                                             : 'bg-gray-50/80 text-gray-400 border-gray-200/60')">
                                    <div class="min-w-0 pr-1">
                                        <span class="text-[10px] font-bold block leading-none truncate"
                                              :class="item.status === 'paid' ? 'text-emerald-900' : (item.status === 'partial' ? 'text-amber-900' : 'text-gray-500')"
                                              x-text="item.period"></span>
                                        <span x-show="item.status === 'partial'"
                                              class="text-[7px] font-semibold text-amber-700 block leading-none mt-0.5"
                                              x-text="item.partial_short"></span>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <span x-show="item.status === 'paid'" class="w-4 h-4 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] font-bold leading-none">✓</span>
                                        <span x-show="item.status === 'partial'" class="w-4 h-4 rounded-full bg-amber-500 text-white flex items-center justify-center text-[8px] font-bold leading-none">½</span>
                                        <span x-show="item.status === 'unpaid'" class="w-4 h-4 rounded-full bg-gray-200 text-gray-400 flex items-center justify-center text-[10px] font-bold leading-none">-</span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t border-slate-100 bg-slate-50/70 px-5 py-3 rounded-b-2xl">
                    <button type="button" @click="closeDetail()" autofocus
                            class="btn-navy px-4 py-2 text-xs font-semibold rounded-xl">
                        Tutup
                    </button>
                </div>
            </div>
        </template>
    </dialog>
</div>

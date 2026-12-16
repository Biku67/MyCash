<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKelasRequest;
use App\Http\Requests\UpdateKelasRequest;
use Illuminate\Http\Request;
use App\Models\Kelas;
use App\Models\WaliKelas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class KelasController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $kelasList = Kelas::with(['waliKelas', 'bendahara', 'siswa'])
                ->select('kelas.*');

            return DataTables::of($kelasList)
                ->addIndexColumn()
                ->addColumn('kelas_info', function ($k) {
                    $nama = e($k->nama_kelas);
                    $kode = e($k->kode_kelas);
                    return '
                    <div>
                        <p class="font-semibold text-gray-900 text-xs sm:text-sm">' . $nama . '</p>
                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-navy/10 text-navy mt-0.5">' . $kode . '</span>
                    </div>';
                })
                ->addColumn('wali_kelas_name', function ($k) {
                    if ($k->waliKelas) {
                        return '
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-base text-gray-400">person</span>
                            <div>
                                <span class="font-medium text-gray-800 text-xs sm:text-sm">' . e($k->waliKelas->nama) . '</span>
                                <p class="text-[10px] text-gray-400 font-mono">' . ($k->waliKelas->nip ? 'NIP: ' . e($k->waliKelas->nip) : '-') . '</p>
                            </div>
                        </div>';
                    }
                    return '<span class="text-xs text-gray-400 italic">Belum ditentukan</span>';
                })
                ->addColumn('bendahara_count', function ($k) {
                    $count = $k->bendahara->count();
                    $names = $k->bendahara->pluck('nama')->implode(', ');
                    if ($count > 0) {
                        return '
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-teal-accent/15 text-teal-accent-dark">' . $count . ' Bendahara</span>
                            <p class="text-[11px] text-gray-400 truncate max-w-[150px] mt-0.5" title="' . e($names) . '">' . e($names) . '</p>
                        </div>';
                    }
                    return '<span class="text-xs text-gray-400 italic">Belum ada</span>';
                })
                ->addColumn('siswa_count', function ($k) {
                    $count = $k->siswa->count();
                    return '<span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">' . $count . ' Siswa</span>';
                })
                ->addColumn('fee_parameters', function ($k) {
                    $tipe = $k->tipe_periode === 'mingguan'
                        ? 'Mingguan (M1-M24)'
                        : 'Bulanan (' . ($k->bulan_mulai ?? 'Jan') . ' - ' . ($k->bulan_selesai ?? 'Des') . ')';
                    $nominal = 'Rp ' . number_format($k->nominal_standar, 0, ',', '.');
                    return '
                    <div class="text-xs">
                        <span class="font-semibold text-gray-800">' . $nominal . '</span>
                        <p class="text-[10px] text-gray-400">' . $tipe . '</p>
                    </div>';
                })
                ->addColumn('actions', function ($k) {
                    $editUrl = route('admin.kelas.edit', $k->id);
                    $deleteUrl = route('admin.kelas.destroy', $k->id);
                    $nama = htmlspecialchars($k->nama_kelas, ENT_QUOTES, 'UTF-8');

                    return '
                    <div class="flex items-center justify-end gap-1.5 whitespace-nowrap">
                        <a href="' . $editUrl . '" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-slate-900 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-all shadow-xs" title="Edit Kelas">
                            <span class="material-symbols-outlined text-sm text-slate-500">edit</span>
                            <span>Edit</span>
                        </a>
                        <form method="POST" action="' . $deleteUrl . '" onsubmit="return confirmDeleteKelas(event, \'' . $nama . '\')" class="m-0 inline-flex">
                            ' . csrf_field() . '
                            ' . method_field('DELETE') . '
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:text-rose-700 bg-rose-50/70 hover:bg-rose-100/70 border border-rose-200/60 rounded-lg transition-all shadow-xs" title="Hapus Kelas">
                                <span class="material-symbols-outlined text-sm text-rose-500">delete</span>
                                <span>Hapus</span>
                            </button>
                        </form>
                    </div>';
                })
                ->rawColumns(['kelas_info', 'wali_kelas_name', 'bendahara_count', 'siswa_count', 'fee_parameters', 'actions'])
                ->make(true);
        }

        $totalKelas = Kelas::count();
        $totalSiswa = \App\Models\Siswa::count();
        $totalWaliKelas = WaliKelas::count();

        return view('admin.kelas.index', compact('totalKelas', 'totalSiswa', 'totalWaliKelas'));
    }

    public function create()
    {
        $waliKelasList = WaliKelas::orderBy('nama', 'asc')->get();
        return view('admin.kelas.create', compact('waliKelasList'));
    }

    public function store(StoreKelasRequest $request)
    {   
        $validated = $request->validated();
        $validated['tipe_periode'] = $validated['tipe_periode'] ?? 'bulanan';
        $validated['nominal_standar'] = $validated['nominal_standar'] ?? 20000;

        try {
            Kelas::create($validated);
            return redirect()->route('admin.kelas.index')->with('success', "Data Kelas {$validated['nama_kelas']} ({$validated['kode_kelas']}) berhasil ditambahkan.");
        } catch (\Throwable $e) {
            Log::error('Gagal menambahkan kelas: ' . $e->getMessage(), ['exception' => $e, 'data' => $validated]);
            return back()->withInput()->with('error', 'Gagal menambahkan kelas: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $kelas = Kelas::with('waliKelas')->findOrFail($id);
        $waliKelasList = WaliKelas::orderBy('nama', 'asc')->get();
        return view('admin.kelas.edit', compact('kelas', 'waliKelasList'));
    }

    public function update(UpdateKelasRequest $request, $id)
    {
        $kelas = Kelas::findOrFail($id);
        $validated = $request->validated();

        if (!isset($validated['tipe_periode'])) {
            $validated['tipe_periode'] = $kelas->tipe_periode;
        }
        if (!isset($validated['nominal_standar'])) {
            $validated['nominal_standar'] = $kelas->nominal_standar;
        }

        $oldKode = $kelas->kode_kelas;
        $newKode = $validated['kode_kelas'];

        try {
            if ($oldKode !== $newKode) {
                DB::transaction(function () use ($kelas, $validated, $oldKode, $newKode) {
                    // 1. Create a temporary bridge key
                    $tempKode = 'TMP_' . strtoupper(substr(md5(uniqid()), 0, 10));
                    DB::table('kelas')->insert([
                        'kode_kelas'      => $tempKode,
                        'nama_kelas'      => 'BRIDGE_TEMP',
                        'tipe_periode'    => $kelas->tipe_periode,
                        'nominal_standar' => $kelas->nominal_standar,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);

                    // 2. Point all children to temp bridge key
                    \App\Models\Siswa::where('kode_kelas', $oldKode)->update(['kode_kelas' => $tempKode]);
                    \App\Models\Bendahara::where('kode_kelas', $oldKode)->update(['kode_kelas' => $tempKode]);
                    \App\Models\TransaksiKas::where('kode_kelas', $oldKode)->update(['kode_kelas' => $tempKode]);
                    \App\Models\Pengumuman::where('kode_kelas', $oldKode)->update(['kode_kelas' => $tempKode]);

                    // 3. Update original kelas to new code (preserves original ID)
                    $kelas->update($validated);

                    // 4. Point children from bridge key to new code
                    \App\Models\Siswa::where('kode_kelas', $tempKode)->update(['kode_kelas' => $newKode]);
                    \App\Models\Bendahara::where('kode_kelas', $tempKode)->update(['kode_kelas' => $newKode]);
                    \App\Models\TransaksiKas::where('kode_kelas', $tempKode)->update(['kode_kelas' => $newKode]);
                    \App\Models\Pengumuman::where('kode_kelas', $tempKode)->update(['kode_kelas' => $newKode]);
                    \App\Models\LogTransaksiKas::where('kode_kelas', $oldKode)->update(['kode_kelas' => $newKode]);

                    // 5. Clean up temporary bridge row
                    DB::table('kelas')->where('kode_kelas', $tempKode)->delete();
                });
            } else {
                $kelas->update($validated);
            }

            return redirect()->route('admin.kelas.index')->with('success', 'Data Kelas berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('Gagal memperbarui kelas: ' . $e->getMessage(), ['exception' => $e, 'kelas_id' => $id]);
            return back()->withInput()->with('error', 'Gagal memperbarui kelas: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $kelas = Kelas::withCount(['siswa', 'bendahara', 'transaksiKas'])->findOrFail($id);

        if ($kelas->siswa_count > 0 || $kelas->bendahara_count > 0 || $kelas->transaksi_kas_count > 0) {
            $details = [];
            if ($kelas->siswa_count > 0) $details[] = "{$kelas->siswa_count} data siswa";
            if ($kelas->bendahara_count > 0) $details[] = "{$kelas->bendahara_count} akun bendahara";
            if ($kelas->transaksi_kas_count > 0) $details[] = "{$kelas->transaksi_kas_count} riwayat transaksi kas";
            $detailStr = implode(', ', $details);

            return redirect()->route('admin.kelas.index')->with('error', "Kelas {$kelas->nama_kelas} tidak dapat dihapus karena masih memiliki {$detailStr}.");
        }

        try {
            $kelas->delete();
            return redirect()->route('admin.kelas.index')->with('success', 'Data Kelas berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus kelas: ' . $e->getMessage(), ['exception' => $e, 'kelas_id' => $id]);
            return redirect()->route('admin.kelas.index')->with('error', 'Gagal menghapus kelas: ' . $e->getMessage());
        }
    }
}

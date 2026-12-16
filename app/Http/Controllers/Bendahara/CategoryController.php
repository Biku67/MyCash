<?php

namespace App\Http\Controllers\Bendahara;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\JenisTransaksi;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class CategoryController extends Controller
{
    /**
     * Get active Bendahara profile.
     */
    private function getBendahara()
    {
        $bendahara = auth()->user()->bendahara;
        if (!$bendahara || !$bendahara->is_active) {
            abort(403, 'Akses ditolak. Anda bukan bendahara aktif.');
        }
        return $bendahara;
    }

    /**
     * Display list of categories available for this class.
     */
    public function index(Request $request)
    {
        $bendahara = $this->getBendahara();
        $kelas = $bendahara->kelas;

        if ($request->ajax()) {
            $categories = Kategori::forClass($bendahara->kode_kelas)
                ->withCount(['transaksiKas' => function ($q) use ($bendahara) {
                    $q->where('kode_kelas', $bendahara->kode_kelas);
                }]);

            return DataTables::of($categories)
                ->addIndexColumn()
                ->orderColumn('category_name', function ($query, $order) {
                    $query->orderBy('nama_kategori', $order);
                })
                ->orderColumn('type_badge', function ($query, $order) {
                    $query->orderBy('tipe', $order);
                })
                ->orderColumn('source_badge', function ($query, $order) {
                    $query->orderBy('kode_kelas', $order);
                })
                ->addColumn('category_name', function ($cat) {
                    $ref = ($cat->id_jenis_transaksi && $cat->jenisTransaksi)
                        ? '<span class="text-[10px] text-slate-400 font-mono block">ID Ref: #' . $cat->id_jenis_transaksi . '</span>'
                        : '';
                    return '<div class="font-semibold text-slate-800">' . e($cat->nama_kategori) . '</div>' . $ref;
                })
                ->addColumn('type_badge', function ($cat) {
                    if ($cat->tipe === 'pemasukan') {
                        return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Pemasukan
                        </span>';
                    }
                    return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Pengeluaran
                    </span>';
                })
                ->addColumn('source_badge', function ($cat) {
                    if ($cat->isCustom()) {
                        return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                            <span class="material-symbols-outlined text-[13px]">school</span>Kustom Kelas
                        </span>';
                    }
                    return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        <span class="material-symbols-outlined text-[13px]">lock</span>Sistem
                    </span>';
                })
                ->addColumn('usage_badge', function ($cat) {
                    if ($cat->transaksi_kas_count > 0) {
                        return '<span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">' . $cat->transaksi_kas_count . ' Transaksi</span>';
                    }
                    return '<span class="text-xs text-slate-400 italic">Belum ada</span>';
                })
                ->addColumn('actions', function ($cat) {
                    if ($cat->isCustom()) {
                        $jsonData = htmlspecialchars(json_encode([
                            'id'                  => $cat->id,
                            'nama_kategori'       => $cat->nama_kategori,
                            'tipe'                => $cat->tipe,
                            'transaksi_kas_count' => $cat->transaksi_kas_count,
                        ]), ENT_QUOTES, 'UTF-8');
                        $deleteUrl = route('bendahara.categories.destroy', $cat->id);
                        $safeName = htmlspecialchars($cat->nama_kategori, ENT_QUOTES, 'UTF-8');
                        $hasTx = $cat->transaksi_kas_count > 0 ? 'true' : 'false';

                        return '
                        <div class="flex items-center justify-end gap-1.5 whitespace-nowrap">
                            <button type="button"
                                    onclick="window.openEditCategory(' . $jsonData . ')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-slate-900 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-all shadow-xs"
                                    title="Edit Kategori">
                                <span class="material-symbols-outlined text-sm text-slate-500">edit</span>
                                <span>Edit</span>
                            </button>
                            <form method="POST" action="' . $deleteUrl . '" onsubmit="return confirmDeleteCategory(event, \'' . $safeName . '\', ' . $hasTx . ')" class="m-0 inline-flex">
                                ' . csrf_field() . '
                                ' . method_field('DELETE') . '
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:text-rose-700 bg-rose-50/70 hover:bg-rose-100/70 border border-rose-200/60 rounded-lg transition-all shadow-xs"
                                        title="Hapus Kategori">
                                    <span class="material-symbols-outlined text-sm text-rose-500">delete</span>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>';
                    }
                    return '<div class="flex items-center justify-end"><span class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-medium text-slate-400 bg-slate-50 border border-slate-200/60 rounded-lg font-mono italic" title="Kategori sistem tidak dapat diubah"><span class="material-symbols-outlined text-xs">lock</span>Terkunci</span></div>';
                })
                ->rawColumns(['category_name', 'type_badge', 'source_badge', 'usage_badge', 'actions'])
                ->make(true);
        }

        $allCategories = Kategori::forClass($bendahara->kode_kelas)->get();
        $totalCategories = $allCategories->count();
        $incomeCount = $allCategories->where('tipe', 'pemasukan')->count();
        $expenseCount = $allCategories->where('tipe', 'pengeluaran')->count();
        $customCount = $allCategories->whereNotNull('kode_kelas')->count();

        return view('bendahara.categories.index', compact(
            'bendahara',
            'kelas',
            'totalCategories',
            'incomeCount',
            'expenseCount',
            'customCount'
        ));
    }

    /**
     * Store a newly created custom category.
     */
    public function store(StoreCategoryRequest $request)
    {
        $bendahara = $this->getBendahara();
        $validated = $request->validated();

        try {
            $idJenisTransaksi = JenisTransaksi::getIdByKode($validated['tipe']);

            Kategori::create([
                'nama_kategori'      => trim($validated['nama_kategori']),
                'tipe'               => $validated['tipe'],
                'id_jenis_transaksi' => $idJenisTransaksi,
                'kode_kelas'         => $bendahara->kode_kelas,
            ]);

            return redirect()->route('bendahara.categories.index')
                ->with('success', "Kategori \"{$validated['nama_kategori']}\" berhasil ditambahkan.");
        } catch (\Throwable $e) {
            Log::error('Gagal menambahkan kategori: ' . $e->getMessage(), ['exception' => $e, 'data' => $validated]);
            return back()->withInput()->with('error', 'Gagal menambahkan kategori: ' . $e->getMessage());
        }
    }

    /**
     * Update an existing custom category.
     */
    public function update(UpdateCategoryRequest $request, $id)
    {
        $bendahara = $this->getBendahara();
        $kategori = Kategori::findOrFail($id);

        if ($kategori->kode_kelas !== $bendahara->kode_kelas) {
            return redirect()->route('bendahara.categories.index')
                ->with('error', 'Kategori bawaan sistem tidak dapat diubah.');
        }

        $validated = $request->validated();

        // Cegah perubahan tipe jika sudah memiliki transaksi kas
        $hasTransactions = $kategori->transaksiKas()->where('kode_kelas', $bendahara->kode_kelas)->exists();
        if ($hasTransactions && $kategori->tipe !== $validated['tipe']) {
            return redirect()->route('bendahara.categories.index')
                ->with('error', 'Jenis kategori tidak dapat diubah karena kategori ini sudah memiliki riwayat transaksi.');
        }

        try {
            $idJenisTransaksi = JenisTransaksi::getIdByKode($validated['tipe']);

            $kategori->update([
                'nama_kategori'      => trim($validated['nama_kategori']),
                'tipe'               => $validated['tipe'],
                'id_jenis_transaksi' => $idJenisTransaksi,
            ]);

            return redirect()->route('bendahara.categories.index')
                ->with('success', "Kategori \"{$kategori->nama_kategori}\" berhasil diperbarui.");
        } catch (\Throwable $e) {
            Log::error('Gagal memperbarui kategori: ' . $e->getMessage(), ['exception' => $e, 'id' => $id]);
            return back()->withInput()->with('error', 'Gagal memperbarui kategori: ' . $e->getMessage());
        }
    }

    /**
     * Delete a custom category.
     */
    public function destroy($id)
    {
        $bendahara = $this->getBendahara();
        $kategori = Kategori::findOrFail($id);

        if ($kategori->kode_kelas !== $bendahara->kode_kelas) {
            return redirect()->route('bendahara.categories.index')
                ->with('error', 'Kategori bawaan sistem tidak dapat dihapus.');
        }

        if ($kategori->transaksiKas()->exists()) {
            return redirect()->route('bendahara.categories.index')
                ->with('error', "Kategori \"{$kategori->nama_kategori}\" tidak dapat dihapus karena sudah memiliki riwayat transaksi kas.");
        }

        try {
            $nama = $kategori->nama_kategori;
            $kategori->delete();

            return redirect()->route('bendahara.categories.index')
                ->with('success', "Kategori \"{$nama}\" berhasil dihapus.");
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus kategori: ' . $e->getMessage(), ['exception' => $e, 'id' => $id]);
            return redirect()->route('bendahara.categories.index')
                ->with('error', 'Gagal menghapus kategori: ' . $e->getMessage());
        }
    }
}


<?php

namespace App\Http\Controllers\Bendahara;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Services\KasTransactionService;
use Illuminate\Http\Request;
use App\Models\TransaksiKas;
use App\Models\JenisTransaksi;
use App\Models\Kategori;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\DetailTransaksiKas;
use App\Models\LogTransaksiKas;
use App\Exports\BendaharaTransactionExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Exceptions\SaldoKasTidakCukupException;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;
use App\Services\KasNotificationService;

class TransactionController extends Controller
{
    protected KasTransactionService $transactionService;

    public function __construct(KasTransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    public function index(Request $request)
    {
        $bendahara = auth()->user()->bendahara;

        if ($request->ajax()) {
            $transactions = TransaksiKas::with(['kategori', 'jenisTransaksi', 'bendahara', 'detailTransaksi.siswa'])
                ->where('kode_kelas', $bendahara->kode_kelas);

            return DataTables::of($transactions)
                ->addIndexColumn()
                ->orderColumn('tanggal_transaksi', function ($query, $order) {
                    $query->orderBy('tanggal_transaksi', $order)->orderBy('id', 'desc');
                })
                ->orderColumn('total_nominal', function ($query, $order) {
                    $query->orderBy('total_nominal', $order);
                })
                ->orderColumn('jenis_transaksi', function ($query, $order) {
                    $query->orderBy('jenis_transaksi', $order);
                })
                ->editColumn('tanggal_transaksi', function ($tx) {
                    return Carbon::parse($tx->tanggal_transaksi)->format('d M Y');
                })
                ->addColumn('category_badge', function ($tx) {
                    $categoryName = $tx->kategori->nama_kategori ?? '-';
                    if ($categoryName === 'Uang Kas') {
                        return '<span class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-teal-50 text-teal-700 border border-teal-200/60 inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-teal-500"></span>' . e($categoryName) . '</span>';
                    } elseif ($tx->jenis_transaksi === 'pemasukan') {
                        return '<span class="px-2.5 py-1 text-xs font-medium rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/60 inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>' . e($categoryName) . '</span>';
                    } else {
                        return '<span class="px-2.5 py-1 text-xs font-medium rounded-lg bg-red-50 text-red-700 border border-red-200/60 inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>' . e($categoryName) . '</span>';
                    }
                })
                ->addColumn('keterangan_display', function ($tx) {
                    $desc = e($tx->keterangan ?? '-');
                    $studentName = $tx->detailTransaksi->first()?->siswa?->nama;
                    if ($studentName) {
                        return '<div class="max-w-[115px] sm:max-w-[260px] md:max-w-none"><span class="text-gray-800 font-medium block truncate md:whitespace-normal">' . $desc . '</span><span class="text-[11px] text-gray-400 inline-flex items-center gap-1 max-w-full truncate"><span class="material-symbols-outlined text-xs flex-shrink-0">person</span><span class="truncate">' . e($studentName) . '</span></span></div>';
                    }
                    return '<div class="max-w-[115px] sm:max-w-[260px] md:max-w-none"><span class="text-gray-800 font-medium block truncate md:whitespace-normal">' . $desc . '</span></div>';
                })
                ->addColumn('type_badge', function ($tx) {
                    if ($tx->jenis_transaksi === 'pemasukan') {
                        return '<span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/60 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">arrow_downward</span>Pemasukan</span>';
                    }
                    return '<span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-red-50 text-red-600 border border-red-200/60 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">arrow_upward</span>Pengeluaran</span>';
                })
                ->addColumn('amount_display', function ($tx) {
                    $class = $tx->jenis_transaksi === 'pemasukan' ? 'text-status-lunas' : 'text-status-menunggak';
                    $prefix = $tx->jenis_transaksi === 'pemasukan' ? '+' : '-';
                    return '<span class="font-semibold ' . $class . '"><span class="md:hidden">' . $prefix . ' </span>Rp ' . number_format($tx->total_nominal, 0, ',', '.') . '</span>';
                })
                ->addColumn('detail_payload', function ($tx) {
                    $firstDetail = $tx->detailTransaksi->first();
                    $allocations = $tx->detailTransaksi
                        ->filter(fn ($d) => !empty($d->periode))
                        ->map(fn ($d) => [
                            'periode' => $d->periode,
                            'nominal' => 'Rp ' . number_format($d->nominal, 0, ',', '.'),
                        ])
                        ->values()
                        ->all();

                    return [
                        'id' => $tx->id,
                        'tanggal' => Carbon::parse($tx->tanggal_transaksi)->format('d M Y'),
                        'jenis' => $tx->jenis_transaksi,
                        'jenis_label' => $tx->jenis_transaksi === 'pemasukan' ? 'Pemasukan' : 'Pengeluaran',
                        'kategori' => $tx->kategori->nama_kategori ?? '-',
                        'keterangan' => $tx->keterangan ?? '-',
                        'nominal_formatted' => 'Rp ' . number_format($tx->total_nominal, 0, ',', '.'),
                        'raw_amount' => number_format($tx->total_nominal, 0, ',', '.'),
                        'bendahara' => $tx->bendahara->nama ?? 'Bendahara',
                        'created_at' => $tx->created_at ? Carbon::parse($tx->created_at)->format('d M Y, H:i') : '-',
                        'student_name' => $firstDetail?->siswa?->nama,
                        'student_nis' => $firstDetail?->siswa?->nis,
                        'allocations' => $allocations,
                        'edit_url' => route('bendahara.transactions.edit', $tx->id),
                        'delete_url' => route('bendahara.transactions.destroy', $tx->id),
                    ];
                })
                ->addColumn('actions', function ($tx) {
                    $editUrl = route('bendahara.transactions.edit', $tx->id);

                    return '
                    <div class="flex items-center justify-end gap-1.5 whitespace-nowrap">
                        <button type="button" onclick="openTransactionDetailFromRow(this)" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] sm:text-xs font-semibold text-navy hover:text-navy-dark bg-navy/5 hover:bg-navy/10 border border-navy/15 rounded-lg transition-all shadow-xs" title="Lihat Rincian Transaksi" aria-label="Lihat rincian transaksi">
                            <span class="material-symbols-outlined text-sm text-navy">visibility</span>
                            <span>Detail</span>
                        </button>
                        <a href="' . $editUrl . '" class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-slate-900 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-all shadow-xs" title="Edit Transaksi">
                            <span class="material-symbols-outlined text-sm text-slate-500">edit</span>
                            <span>Edit</span>
                        </a>
                        <button type="button" onclick="confirmDeleteFromRow(this)" class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:text-rose-700 bg-rose-50/70 hover:bg-rose-100/70 border border-rose-200/60 rounded-lg transition-all shadow-xs" title="Hapus Transaksi">
                            <span class="material-symbols-outlined text-sm text-rose-500">delete</span>
                            <span>Hapus</span>
                        </button>
                    </div>';
                })
                ->rawColumns(['category_badge', 'keterangan_display', 'type_badge', 'amount_display', 'actions'])
                ->make(true);
        }

        $logsCount = LogTransaksiKas::where('kode_kelas', $bendahara->kode_kelas)
            ->where('is_read', false)
            ->count();

        return view('bendahara.transactions.index', compact('logsCount'));
    }

    /**
     * Export transactions to Excel.
     */
    public function exportExcel()
    {
        $bendahara = auth()->user()->bendahara;
        return Excel::download(
            new BendaharaTransactionExport($bendahara->kode_kelas),
            'transaksi-kas-' . $bendahara->kode_kelas . '-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    /**
     * Export transactions to PDF.
     */
    public function exportPdf()
    {
        $bendahara = auth()->user()->bendahara;
        $kelas = $bendahara->kelas;

        $transactions = TransaksiKas::where('kode_kelas', $bendahara->kode_kelas)
            ->with(['kategori', 'jenisTransaksi', 'bendahara'])
            ->orderBy('tanggal_transaksi', 'desc')
            ->get();

        $headings = ['No', 'Tanggal', 'Jenis', 'Kategori', 'Keterangan', 'Nominal (Rp)', 'Dicatat Oleh'];
        $rows = [];
        $no = 1;

        foreach ($transactions as $tx) {
            $rows[] = [
                $no++,
                Carbon::parse($tx->tanggal_transaksi)->format('d/m/Y'),
                $tx->jenisTransaksi->nama ?? ucfirst($tx->jenis_transaksi),
                $tx->kategori->nama_kategori ?? '-',
                $tx->keterangan,
                ($tx->jenis_transaksi === 'pemasukan' ? '+' : '-') . ' Rp ' . number_format($tx->total_nominal, 0, ',', '.'),
                $tx->bendahara->nama ?? 'Bendahara',
            ];
        }

        $pdf = Pdf::loadView('exports.pdf', [
            'title' => 'Laporan Transaksi Kas',
            'kelas' => $kelas,
            'headings' => $headings,
            'rows' => $rows,
        ]);

        return $pdf->download('transaksi-kas-' . $bendahara->kode_kelas . '-' . now()->format('Y-m-d') . '.pdf');
    }

    public function create()
    {
        $bendahara = auth()->user()->bendahara;
        $students = Siswa::where('kode_kelas', $bendahara->kode_kelas)->orderBy('nama', 'asc')->get();
        
        $totalIn = (float)TransaksiKas::where('kode_kelas', $bendahara->kode_kelas)->pemasukan()->sum('total_nominal');
        $totalOut = (float)TransaksiKas::where('kode_kelas', $bendahara->kode_kelas)->pengeluaran()->sum('total_nominal');
        $currentSaldo = max(0, $totalIn - $totalOut);

        $incomeCategories = Kategori::forClass($bendahara->kode_kelas)->pemasukan()->pluck('nama_kategori')->values();
        if ($incomeCategories->isEmpty()) {
            $incomeCategories = collect(['Uang Kas', 'Sumbangan / Donasi', 'Lainnya (Pemasukan)']);
        }
        
        $expenseCategories = Kategori::forClass($bendahara->kode_kelas)->pengeluaran()->pluck('nama_kategori')->values();
        if ($expenseCategories->isEmpty()) {
            $expenseCategories = collect(['Pembelian ATK', 'Kegiatan Kelas', 'Operasional Kelas', 'Lainnya (Pengeluaran)']);
        }

        return view('bendahara.transactions.create', compact('students', 'incomeCategories', 'expenseCategories', 'currentSaldo'));
    }

    public function store(StoreTransactionRequest $request)
    {
        $bendahara = auth()->user()->bendahara;
        $validated = $request->validated();

        try {
            $this->transactionService->recordTransaction($bendahara, $validated, auth()->id());

            return redirect()->route('bendahara.transactions.index')->with('success', 'Transaksi kas berhasil dicatat.');
        } catch (SaldoKasTidakCukupException $e) {
            return back()->withInput()->withErrors([
                'amount' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Pencatatan transaksi kas gagal: ' . $e->getMessage(), [
                'exception' => $e,
                'user_id' => auth()->id(),
                'data' => $validated,
            ]);

            return back()->withInput()->with('error', 'Gagal mencatat transaksi kas: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $bendahara = auth()->user()->bendahara;
        $transaction = TransaksiKas::with(['kategori', 'jenisTransaksi', 'detailTransaksi.siswa'])
            ->where('kode_kelas', $bendahara->kode_kelas)
            ->findOrFail($id);

        $students = Siswa::where('kode_kelas', $bendahara->kode_kelas)->orderBy('nama', 'asc')->get();

        $incomeCategories = Kategori::forClass($bendahara->kode_kelas)->pemasukan()->pluck('nama_kategori')->values();
        if ($incomeCategories->isEmpty()) {
            $incomeCategories = collect(['Uang Kas', 'Sumbangan / Donasi', 'Lainnya (Pemasukan)']);
        }
        
        $expenseCategories = Kategori::forClass($bendahara->kode_kelas)->pengeluaran()->pluck('nama_kategori')->values();
        if ($expenseCategories->isEmpty()) {
            $expenseCategories = collect(['Pembelian ATK', 'Kegiatan Kelas', 'Operasional Kelas', 'Lainnya (Pengeluaran)']);
        }

        // Get student id if this was a student fee payment
        $currentStudentId = $transaction->detailTransaksi->first()?->id_siswa;

        $totalIn = (float)TransaksiKas::where('kode_kelas', $bendahara->kode_kelas)->pemasukan()->sum('total_nominal');
        $totalOut = (float)TransaksiKas::where('kode_kelas', $bendahara->kode_kelas)->pengeluaran()->sum('total_nominal');
        $currentSaldo = max(0, $totalIn - $totalOut);

        return view('bendahara.transactions.edit', compact('transaction', 'students', 'currentStudentId', 'incomeCategories', 'expenseCategories', 'currentSaldo'));
    }

    public function update(UpdateTransactionRequest $request, $id)
    {
        $bendahara = auth()->user()->bendahara;
        $transaction = TransaksiKas::with(['kategori', 'jenisTransaksi', 'detailTransaksi'])
            ->where('kode_kelas', $bendahara->kode_kelas)
            ->findOrFail($id);

        $validated = $request->validated();

        try {
            $this->transactionService->updateTransaction($transaction, $bendahara, $validated, auth()->id());

            return redirect()->route('bendahara.transactions.index')->with('success', 'Transaksi kas berhasil diperbarui.');
        } catch (SaldoKasTidakCukupException $e) {
            return back()->withInput()->withErrors([
                'amount' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Pembaruan transaksi kas gagal: ' . $e->getMessage(), [
                'exception' => $e,
                'transaction_id' => $id,
                'data' => $validated,
            ]);

            return back()->withInput()->with('error', 'Gagal memperbarui transaksi: ' . $e->getMessage());
        }
    }

    public function destroy(Request $request, $id)
    {
        $bendahara = auth()->user()->bendahara;
        $transaction = TransaksiKas::with(['kategori', 'jenisTransaksi', 'detailTransaksi.siswa'])
            ->where('kode_kelas', $bendahara->kode_kelas)
            ->findOrFail($id);

        $validated = $request->validate([
            'reason' => 'required|string|max:255',
        ], [
            'reason.required' => 'Alasan penghapusan transaksi wajib diisi untuk riwayat audit log.',
        ]);

        try {
            $this->transactionService->deleteTransaction($transaction, $bendahara, $validated['reason'], auth()->id());

            if ($request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Transaksi berhasil dihapus.']);
            }

            return redirect()->route('bendahara.transactions.index')->with('success', 'Transaksi berhasil dihapus.');
        } catch (SaldoKasTidakCukupException $e) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Penghapusan transaksi kas gagal: ' . $e->getMessage(), [
                'exception' => $e,
                'transaction_id' => $id,
                'user_id' => auth()->id(),
            ]);

            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Gagal menghapus transaksi: ' . $e->getMessage()], 500);
            }

            return back()->with('error', 'Terjadi kesalahan saat menghapus transaksi: ' . $e->getMessage());
        }
    }

    public function logs(Request $request)
    {
        $bendahara = auth()->user()->bendahara;

        if ($request->ajax()) {
            $logs = LogTransaksiKas::with('user')
                ->where('kode_kelas', $bendahara->kode_kelas);

            return DataTables::of($logs)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    if ($search = $request->input('search.value')) {
                        $query->where(function ($q) use ($search) {
                            $q->where('alasan', 'like', "%{$search}%")
                              ->orWhere('aksi', 'like', "%{$search}%")
                              ->orWhere('data_sesudahnya', 'like', "%{$search}%")
                              ->orWhere('data_sebelumnya', 'like', "%{$search}%")
                              ->orWhereHas('user', function ($uq) use ($search) {
                                  $uq->where('name', 'like', "%{$search}%");
                              });
                        });
                    }
                })
                ->orderColumn('created_at', function ($query, $order) {
                    $query->orderBy('created_at', $order)->orderBy('id', 'desc');
                })
                ->editColumn('created_at', function ($log) {
                    $dt = $log->created_at ? $log->created_at->setTimezone('Asia/Jakarta') : now();
                    return '<span class="text-xs font-medium text-gray-700">' . $dt->translatedFormat('d M Y') . '</span><br><span class="text-[11px] text-gray-400 font-mono">' . $dt->format('H:i') . ' WIB</span>';
                })
                ->addColumn('user_name', function ($log) {
                    return '<span class="text-xs font-semibold text-navy">' . e($log->user->name ?? 'Pengguna Dihapus') . '</span>';
                })
                ->addColumn('action_badge', function ($log) {
                    if ($log->aksi === 'create') {
                        return '<span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/60 inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Dibuat</span>';
                    } elseif ($log->aksi === 'edit') {
                        return '<span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-amber-50 text-amber-700 border border-amber-200/60 inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Diedit</span>';
                    } else {
                        return '<span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-red-50 text-red-600 border border-red-200/60 inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>Dihapus</span>';
                    }
                })
                ->addColumn('details', function ($log) {
                    $html = '<div class="text-xs space-y-1">';

                    if ($log->aksi === 'create' && $log->data_sesudahnya) {
                        $d = $log->data_sesudahnya;
                        $isIncome = ($d['jenis_transaksi'] ?? '') === 'pemasukan';
                        $nominalClass = $isIncome ? 'text-status-lunas' : 'text-status-menunggak';
                        $prefix = $isIncome ? '+' : '-';
                        $nominal = 'Rp ' . number_format($d['total_nominal'] ?? 0, 0, ',', '.');
                        $desc = e($d['keterangan'] ?? '-');
                        $kategori = e($d['kategori'] ?? '-');
                        $student = !empty($d['student_name']) ? e($d['student_name']) : null;

                        $html .= '<div class="flex items-center gap-2 flex-wrap">';
                        $html .= '<span class="font-medium text-gray-800">' . $desc . '</span>';
                        $html .= '<span class="font-bold ' . $nominalClass . '">' . $prefix . $nominal . '</span>';
                        $html .= '</div>';

                        $html .= '<div class="text-[11px] text-gray-400 flex items-center gap-1.5 flex-wrap">';
                        $html .= '<span>' . ($isIncome ? 'Pemasukan' : 'Pengeluaran') . ' &bull; ' . $kategori . '</span>';
                        if ($student) {
                            $html .= '<span>&bull;</span><span class="inline-flex items-center gap-0.5 text-gray-500"><span class="material-symbols-outlined text-[12px]">person</span>' . $student . '</span>';
                        }
                        $html .= '</div>';

                    } elseif ($log->aksi === 'edit') {
                        if ($log->alasan) {
                            $html .= '<div><span class="text-gray-400 text-[11px]">Alasan:</span> <span class="font-medium text-gray-800">' . e($log->alasan) . '</span></div>';
                        }

                        $before = $log->data_sebelumnya ?? [];
                        $after  = $log->data_sesudahnya ?? [];

                        $fields = [
                            'total_nominal'    => 'Nominal',
                            'keterangan'       => 'Deskripsi',
                            'tanggal_transaksi'=> 'Tanggal',
                            'kategori'         => 'Kategori',
                            'jenis_transaksi'  => 'Jenis',
                        ];

                        $changes = [];
                        foreach ($fields as $key => $label) {
                            $oldVal = $before[$key] ?? null;
                            $newVal = $after[$key]  ?? null;

                            $oldCmp = is_numeric($oldVal) ? (float)$oldVal : $oldVal;
                            $newCmp = is_numeric($newVal) ? (float)$newVal : $newVal;

                            if ($oldCmp == $newCmp) continue;

                            if ($key === 'total_nominal') {
                                $oldDisp = 'Rp ' . number_format($oldVal ?? 0, 0, ',', '.');
                                $newDisp = 'Rp ' . number_format($newVal ?? 0, 0, ',', '.');
                            } elseif ($key === 'tanggal_transaksi') {
                                $oldDisp = $oldVal ? Carbon::parse($oldVal)->format('d/m/Y') : '-';
                                $newDisp = $newVal ? Carbon::parse($newVal)->format('d/m/Y') : '-';
                            } else {
                                $oldDisp = e($oldVal ?? '-');
                                $newDisp = e($newVal ?? '-');
                            }

                            $changes[] = '<span class="text-gray-400">' . $label . ':</span> <span class="line-through text-red-400">' . $oldDisp . '</span> &rarr; <span class="text-emerald-600 font-semibold">' . $newDisp . '</span>';
                        }

                        if (!empty($changes)) {
                            $html .= '<div class="text-[11px] text-gray-600 flex flex-wrap items-center gap-x-2.5 gap-y-0.5">' . implode('<span class="text-gray-300">&bull;</span>', $changes) . '</div>';
                        } elseif (!$log->alasan) {
                            $html .= '<span class="text-gray-400 text-[11px] italic">Data transaksi diperbarui</span>';
                        }

                    } elseif ($log->aksi === 'delete') {
                        if ($log->alasan) {
                            $html .= '<div><span class="text-gray-400 text-[11px]">Alasan:</span> <span class="font-medium text-gray-800">' . e($log->alasan) . '</span></div>';
                        }

                        if ($log->data_sebelumnya) {
                            $d = $log->data_sebelumnya;
                            $nominal = 'Rp ' . number_format($d['total_nominal'] ?? 0, 0, ',', '.');
                            $desc = e($d['keterangan'] ?? '-');
                            $jenis = ucfirst($d['jenis_transaksi'] ?? '-');
                            $html .= '<div class="text-[11px] text-gray-400 flex items-center gap-1.5 flex-wrap">';
                            $html .= '<span>Dihapus: <strong class="text-gray-600 font-medium">' . $desc . '</strong> (' . $nominal . ' &bull; ' . $jenis . ')</span>';
                            $html .= '</div>';
                        }
                    }

                    $html .= '</div>';
                    return $html;
                })
                ->rawColumns(['created_at', 'user_name', 'action_badge', 'details'])
                ->make(true);
        }

        // Tandai seluruh log mutasi yang belum dibaca sebagai sudah dibaca
        LogTransaksiKas::where('kode_kelas', $bendahara->kode_kelas)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return view('bendahara.transactions.logs');
    }

    /**
     * Helper for allocating fee amounts across unpaid/partially-paid periods.
     */
    public function allocateKasPayment($transaction, $studentId, $amount, $kelas, bool $sendNotification = true)
    {
        return $this->transactionService->allocateKasPayment($transaction, (int) $studentId, (float) $amount, $kelas, $sendNotification);
    }
}

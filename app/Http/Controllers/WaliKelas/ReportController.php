<?php

namespace App\Http\Controllers\WaliKelas;

use App\Http\Controllers\Controller;
use App\Models\TransaksiKas;
use App\Models\JenisTransaksi;
use App\Models\Kategori;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Exports\BendaharaReportExport;
use App\Exports\StudentKasMatrixExport;
use App\Services\KasTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class ReportController extends Controller
{
    /**
     * Get the authenticated Wali Kelas record.
     */
    private function getWaliKelas()
    {
        $waliKelas = auth()->user()->waliKelas;
        if (!$waliKelas) {
            abort(403, 'Akses ditolak. Anda belum terdaftar sebagai wali kelas.');
        }
        return $waliKelas;
    }

    /**
     * Display the financial report and cash flow summary for Wali Kelas.
     */
    public function index(Request $request)
    {
        $request->validate([
            'kode_kelas' => 'nullable|string',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date'   => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'category_id'=> 'nullable|exists:kategori,id',
            'type'       => 'nullable|in:all,pemasukan,pengeluaran',
        ]);

        $waliKelas = $this->getWaliKelas();
        $kelasList = $waliKelas->kelas()->with(['bendahara.user'])->get();

        if ($kelasList->isEmpty()) {
            return view('wali-kelas.reports.index', [
                'kelasList' => collect(),
                'kelas' => null,
                'transactions' => collect(),
                'saldoAwal' => 0,
                'totalIncome' => 0,
                'totalExpense' => 0,
                'netFlow' => 0,
                'saldoAkhir' => 0,
                'months' => [],
                'incomeData' => [],
                'expenseData' => [],
                'startDate' => now()->startOfYear()->format('Y-m-d'),
                'endDate' => now()->format('Y-m-d'),
                'categoryId' => null,
                'type' => 'all',
                'categories' => collect(),
                'jenisTransaksiList' => JenisTransaksi::orderBy('id')->get(),
                'selectedKodeKelas' => null,
            ]);
        }

        $selectedKodeKelas = $request->input('kode_kelas', $kelasList->first()->kode_kelas);
        $kelas = $kelasList->where('kode_kelas', $selectedKodeKelas)->first() ?? $kelasList->first();
        $kodeKelas = $kelas->kode_kelas;

        // Date Filtering (Default: awal tahun s.d. hari ini)
        $startDate = $request->input('start_date', now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        $categoryId = $request->input('category_id');
        $type = $request->input('type', 'all');

        // Base query for this class
        $baseQuery = TransaksiKas::where('kode_kelas', $kodeKelas);

        // Calculate Saldo Awal (sebelum tanggal mulai)
        $incomeBefore = (clone $baseQuery)
            ->whereDate('tanggal_transaksi', '<', $startDate)
            ->pemasukan()
            ->sum('total_nominal');

        $expenseBefore = (clone $baseQuery)
            ->whereDate('tanggal_transaksi', '<', $startDate)
            ->pengeluaran()
            ->sum('total_nominal');

        $saldoAwal = (float)($incomeBefore - $expenseBefore);

        // Filtered transactions query within date range
        $query = (clone $baseQuery)
            ->with(['kategori', 'jenisTransaksi', 'bendahara.user', 'detailTransaksi.siswa'])
            ->whereBetween('tanggal_transaksi', [$startDate, $endDate]);

        if ($categoryId) {
            $query->where('id_kategori', $categoryId);
        }

        if ($type && $type !== 'all') {
            if ($type === JenisTransaksi::PEMASUKAN) {
                $query->pemasukan();
            } elseif ($type === JenisTransaksi::PENGELUARAN) {
                $query->pengeluaran();
            } else {
                $query->where('jenis_transaksi', $type);
            }
        }

        // Summary metrics in the filtered range
        $totalIncome = (float)(clone $query)->pemasukan()->sum('total_nominal');
        $totalExpense = (float)(clone $query)->pengeluaran()->sum('total_nominal');
        $netFlow = $totalIncome - $totalExpense;
        $saldoAkhir = $saldoAwal + $netFlow;

        // Transactions list sorted ascending to calculate running balance
        $rawTransactions = (clone $query)->orderBy('tanggal_transaksi', 'asc')->orderBy('id', 'asc')->get();

        $running = $saldoAwal;
        $transactionsWithBalance = $rawTransactions->map(function ($tx) use (&$running) {
            if ($tx->jenis_transaksi === 'pemasukan') {
                $running += (float)$tx->total_nominal;
            } else {
                $running -= (float)$tx->total_nominal;
            }
            $tx->running_balance = $running;
            return $tx;
        });

        // Display latest first in table view
        $transactions = $transactionsWithBalance->reverse()->values();

        // Chart Data (Group by Month for the selected range)
        $driver = DB::connection()->getDriverName();
        $dateSelect = $driver === 'sqlite'
            ? 'strftime("%Y-%m", tanggal_transaksi) as month'
            : 'DATE_FORMAT(tanggal_transaksi, "%Y-%m") as month';

        $chartQueryBuilder = TransaksiKas::where('kode_kelas', $kodeKelas)
            ->whereBetween('tanggal_transaksi', [$startDate, $endDate]);

        if ($categoryId) {
            $chartQueryBuilder->where('id_kategori', $categoryId);
        }

        $chartQuery = $chartQueryBuilder
            ->selectRaw($dateSelect . ', jenis_transaksi, SUM(total_nominal) as total')
            ->groupBy('month', 'jenis_transaksi')
            ->orderBy('month')
            ->get();

        // Satu lookup O(1) per bulan, menggantikan pemindaian koleksi berulang.
        $chartByMonth = $chartQuery->keyBy(fn ($row) => $row->month . '|' . $row->jenis_transaksi);

        $months = [];
        $incomeData = [];
        $expenseData = [];

        try {
            $startMonth = Carbon::parse($startDate)->startOfMonth();
            $endMonth = Carbon::parse($endDate)->startOfMonth();

            if ($startMonth->lte($endMonth)) {
                $period = CarbonPeriod::create($startMonth, '1 month', $endMonth);
                foreach ($period as $date) {
                    $monthKey = $date->format('Y-m');
                    $months[] = $date->translatedFormat('M Y');

                    $inc = $chartByMonth->get($monthKey . '|pemasukan');
                    $incomeData[] = $inc ? (float) $inc->total : 0;

                    $exp = $chartByMonth->get($monthKey . '|pengeluaran');
                    $expenseData[] = $exp ? (float) $exp->total : 0;
                }
            }
        } catch (\Exception $e) {
            $months = [];
            $incomeData = [];
            $expenseData = [];
        }

        $categories = Kategori::with('jenisTransaksi')->orderBy('nama_kategori')->get();
        $jenisTransaksiList = JenisTransaksi::orderBy('id')->get();

        return view('wali-kelas.reports.index', compact(
            'kelasList',
            'kelas',
            'transactions',
            'saldoAwal',
            'totalIncome',
            'totalExpense',
            'netFlow',
            'saldoAkhir',
            'months',
            'incomeData',
            'expenseData',
            'startDate',
            'endDate',
            'categoryId',
            'type',
            'categories',
            'jenisTransaksiList',
            'selectedKodeKelas'
        ));
    }

    /**
     * Export report to PDF for Wali Kelas.
     */
    public function exportPdf(Request $request)
    {
        $request->validate([
            'kode_kelas' => 'nullable|string',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date'   => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'category_id'=> 'nullable|exists:kategori,id',
            'type'       => 'nullable|in:all,pemasukan,pengeluaran',
        ]);

        $waliKelas = $this->getWaliKelas();
        $kelasList = $waliKelas->kelas()->get();

        if ($kelasList->isEmpty()) {
            abort(404, 'Tidak ada kelas yang ditemukan.');
        }

        $selectedKodeKelas = $request->input('kode_kelas', $kelasList->first()->kode_kelas);
        $kelas = $kelasList->where('kode_kelas', $selectedKodeKelas)->first() ?? $kelasList->first();
        $kodeKelas = $kelas->kode_kelas;

        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));
        $categoryId = $request->input('category_id');
        if (empty($categoryId)) {
            $categoryId = null;
        }
        $type = $request->input('type', 'all');

        $baseQuery = TransaksiKas::where('kode_kelas', $kodeKelas);

        if ($categoryId) {
            $baseQuery->where('id_kategori', $categoryId);
        }

        if ($type && $type !== 'all') {
            if ($type === JenisTransaksi::PEMASUKAN) {
                $baseQuery->pemasukan();
            } elseif ($type === JenisTransaksi::PENGELUARAN) {
                $baseQuery->pengeluaran();
            } else {
                $baseQuery->where('jenis_transaksi', $type);
            }
        }

        $incomeBefore = (clone $baseQuery)
            ->whereDate('tanggal_transaksi', '<', $startDate)
            ->pemasukan()
            ->sum('total_nominal');

        $expenseBefore = (clone $baseQuery)
            ->whereDate('tanggal_transaksi', '<', $startDate)
            ->pengeluaran()
            ->sum('total_nominal');

        $saldoAwal = (float)($incomeBefore - $expenseBefore);

        $query = (clone $baseQuery)
            ->with(['kategori', 'jenisTransaksi', 'bendahara.user', 'detailTransaksi.siswa'])
            ->whereBetween('tanggal_transaksi', [$startDate, $endDate]);

        $totalIncome = (float)(clone $query)->pemasukan()->sum('total_nominal');
        $totalExpense = (float)(clone $query)->pengeluaran()->sum('total_nominal');
        $saldoAkhir = $saldoAwal + ($totalIncome - $totalExpense);

        $transactions = $query->orderBy('tanggal_transaksi', 'asc')->orderBy('id', 'asc')->get();

        $running = $saldoAwal;
        foreach ($transactions as $tx) {
            if ($tx->jenis_transaksi === 'pemasukan') {
                $running += (float)$tx->total_nominal;
            } else {
                $running -= (float)$tx->total_nominal;
            }
            $tx->running_balance = $running;
        }

        $bendahara = $kelas->bendahara->first();

        $pdf = Pdf::loadView('exports.report-pdf', compact(
            'kelas',
            'bendahara',
            'waliKelas',
            'transactions',
            'saldoAwal',
            'totalIncome',
            'totalExpense',
            'saldoAkhir',
            'startDate',
            'endDate'
        ))->setPaper('a4', 'portrait');

        $filename = 'laporan-kas-walikelas-' . $kodeKelas . '-' . now()->format('YmdHis') . '.pdf';

        if ($request->has('download') && $request->input('download') == '1') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Export report to Excel (.xlsx) for Wali Kelas.
     */
    public function exportExcel(Request $request)
    {
        $request->validate([
            'kode_kelas' => 'nullable|string',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date'   => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'category_id'=> 'nullable',
            'type'       => 'nullable|in:all,pemasukan,pengeluaran',
        ]);

        $waliKelas = $this->getWaliKelas();
        $kelasList = $waliKelas->kelas()->get();

        if ($kelasList->isEmpty()) {
            abort(404, 'Tidak ada kelas yang ditemukan.');
        }

        $selectedKodeKelas = $request->input('kode_kelas', $kelasList->first()->kode_kelas);
        $kelas = $kelasList->where('kode_kelas', $selectedKodeKelas)->first() ?? $kelasList->first();
        $kodeKelas = $kelas->kode_kelas;

        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));
        $categoryId = $request->input('category_id');
        if (empty($categoryId)) {
            $categoryId = null;
        }
        $type = $request->input('type', 'all');

        $filename = 'laporan-kas-walikelas-' . $kodeKelas . '-' . now()->format('YmdHis') . '.xlsx';

        return Excel::download(
            new BendaharaReportExport($kodeKelas, $startDate, $endDate, $categoryId, $type),
            $filename
        );
    }

    /**
     * Export student cash payment matrix report to PDF for Wali Kelas.
     */
    public function exportStudentPdf(Request $request, KasTransactionService $transactionService)
    {
        $waliKelas = $this->getWaliKelas();
        $kelasList = $waliKelas->kelas()->get();

        if ($kelasList->isEmpty()) {
            abort(404, 'Tidak ada kelas yang ditemukan.');
        }

        $selectedKodeKelas = $request->input('kode_kelas', $kelasList->first()->kode_kelas);
        $kelas = $kelasList->where('kode_kelas', $selectedKodeKelas)->first() ?? $kelasList->first();
        $kodeKelas = $kelas->kode_kelas;

        $matrixData = $transactionService->getStudentKasMatrix($kodeKelas);

        $periods = $matrixData['periods'];
        $feePeriodType = $matrixData['feePeriodType'];
        $feeAmount = $matrixData['feeAmount'];
        $students = $matrixData['students'];
        $summary = $matrixData['summary'];
        $bendahara = $kelas->bendahara->first();

        $pdf = Pdf::loadView('exports.student-kas-matrix-pdf', compact(
            'kelas',
            'kodeKelas',
            'periods',
            'feePeriodType',
            'feeAmount',
            'students',
            'summary',
            'bendahara',
            'waliKelas'
        ))->setPaper('a4', 'landscape');

        $filename = 'rekap-kas-siswa-' . $kodeKelas . '-' . now()->format('YmdHis') . '.pdf';

        if ($request->has('download') && $request->input('download') == '1') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Export student cash payment matrix report to Excel (.xlsx) for Wali Kelas.
     */
    public function exportStudentExcel(Request $request)
    {
        $waliKelas = $this->getWaliKelas();
        $kelasList = $waliKelas->kelas()->get();

        if ($kelasList->isEmpty()) {
            abort(404, 'Tidak ada kelas yang ditemukan.');
        }

        $selectedKodeKelas = $request->input('kode_kelas', $kelasList->first()->kode_kelas);
        $kelas = $kelasList->where('kode_kelas', $selectedKodeKelas)->first() ?? $kelasList->first();
        $kodeKelas = $kelas->kode_kelas;

        $filename = 'rekap-kas-siswa-' . $kodeKelas . '-' . now()->format('YmdHis') . '.xlsx';

        return Excel::download(
            new StudentKasMatrixExport($kodeKelas),
            $filename
        );
    }
}

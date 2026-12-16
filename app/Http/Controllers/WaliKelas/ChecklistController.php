<?php

namespace App\Http\Controllers\WaliKelas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Siswa;
use App\Models\Kelas;
use Yajra\DataTables\Facades\DataTables;

class ChecklistController extends Controller
{
    /**
     * Get the authenticated Wali Kelas profile.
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
     * Display the student kas checklist matrix for Wali Kelas.
     */
    public function index(Request $request)
    {
        $waliKelas = $this->getWaliKelas();
        $kelasList = $waliKelas->kelas()->get();

        if ($kelasList->isEmpty()) {
            if ($request->ajax() || $request->wantsJson()) {
                return DataTables::of(collect([]))->make(true);
            }

            return view('wali-kelas.checklist.index', [
                'kelasList' => collect(),
                'kelas' => null,
                'students' => collect(),
                'periods' => [],
                'feePeriodType' => 'bulanan',
                'feeAmount' => 0,
                'monthList' => Kelas::getMonthList(),
                'selectedKodeKelas' => null,
            ]);
        }

        $selectedKodeKelas = $request->input('kode_kelas', $kelasList->first()->kode_kelas);
        $kelas = $kelasList->where('kode_kelas', $selectedKodeKelas)->first() ?? $kelasList->first();

        $feePeriodType = $kelas->tipe_periode ?? 'bulanan';
        $feeAmount = (float)($kelas->nominal_standar ?? 20000);
        $monthList = Kelas::getMonthList();
        $periods = $kelas->getPeriods();

        $students = Siswa::where('kode_kelas', $kelas->kode_kelas)
            ->with(['detailTransaksiKas' => function ($query) use ($kelas) {
                if ($kelas->last_reset_at) {
                    $query->where('created_at', '>', $kelas->last_reset_at);
                }
            }, 'user'])
            ->orderBy('nama', 'asc')
            ->get()
            ->map(function ($student) use ($periods, $feeAmount) {
                $periodTotals = $student->detailTransaksiKas
                    ->whereNotNull('periode')
                    ->groupBy('periode')
                    ->map(fn($group) => (float)$group->sum('nominal'));

                $paidPeriods = [];
                $partialPeriods = [];
                foreach ($periods as $period) {
                    $periodPaid = $periodTotals->get($period, 0.0);
                    if ($periodPaid >= $feeAmount) {
                        $paidPeriods[] = $period;
                    } elseif ($periodPaid > 0) {
                        $partialPeriods[$period] = $periodPaid;
                    }
                }

                $student->paid_periods = $paidPeriods;
                $student->partial_periods = $partialPeriods;
                $student->contributed = (float)$student->detailTransaksiKas->sum('nominal');

                $totalPeriods = count($periods);
                $totalTarget = $totalPeriods * $feeAmount;
                $student->outstanding_debt = max(0.0, $totalTarget - $student->contributed);

                if ($student->outstanding_debt <= 0) {
                    $student->status = 'Up to Date';
                } elseif ($student->contributed > 0) {
                    $student->status = 'Pending';
                } else {
                    $student->status = 'Overdue';
                }

                return $student;
            });

        if ($request->ajax() || $request->wantsJson()) {
            $dataTable = DataTables::of($students)
                ->addIndexColumn()
                ->addColumn('student_info', function ($student) {
                    $initial = strtoupper(substr($student->nama, 0, 1));
                    $contact = $student->user->email ?? $student->no_hp ?? '-';
                    return '<div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-full bg-navy/10 text-navy flex items-center justify-center font-bold text-xs flex-shrink-0">
                            ' . $initial . '
                        </div>
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-800 leading-tight text-xs truncate max-w-[130px]">' . e($student->nama) . '</p>
                            <p class="text-[10px] text-gray-400 mt-0.5 truncate max-w-[130px]">' . e($contact) . '</p>
                        </div>
                    </div>';
                })
                ->addColumn('nis_formatted', function ($student) {
                    return '<span class="font-mono text-xs text-gray-600">' . e($student->nis ?? '-') . '</span>';
                });

            foreach ($periods as $index => $period) {
                $dataTable->addColumn('period_' . $index, function ($student) use ($period) {
                    $isPaid = in_array($period, $student->paid_periods ?? []);
                    $partialPaid = $student->partial_periods[$period] ?? 0;

                    if ($isPaid) {
                        return '<div class="inline-flex flex-col items-center justify-center">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-emerald-100/90 text-emerald-700 font-bold text-xs shadow-2xs" 
                                  title="' . e($student->nama) . ' - ' . e($period) . ': Lunas">✓</span>
                        </div>';
                    } elseif ($partialPaid > 0) {
                        $badge = $partialPaid >= 1000 ? round($partialPaid / 1000, 1) . 'k' : $partialPaid;
                        return '<div class="inline-flex flex-col items-center justify-center">
                            <span class="partial-badge inline-flex items-center justify-center px-1 h-5 rounded-md bg-amber-100 text-amber-800 font-bold text-[9px]" 
                                  title="' . e($student->nama) . ' - ' . e($period) . ': Dicicil Rp ' . number_format($partialPaid, 0, ',', '.') . '">
                                ' . $badge . '
                            </span>
                        </div>';
                    } else {
                        return '<div class="inline-flex flex-col items-center justify-center">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-md text-gray-300 font-bold text-xs select-none" 
                                  title="' . e($student->nama) . ' - ' . e($period) . ': Belum Bayar">-</span>
                        </div>';
                    }
                });
            }

            $dataTable->addColumn('total_contributed', function ($student) {
                return '<span class="font-semibold text-status-lunas text-xs whitespace-nowrap">Rp ' . number_format($student->contributed, 0, ',', '.') . '</span>';
            })
            ->addColumn('total_debt', function ($student) {
                return '<span class="font-semibold text-status-menunggak text-xs whitespace-nowrap">Rp ' . number_format($student->outstanding_debt, 0, ',', '.') . '</span>';
            });

            $rawColumns = array_merge(
                ['student_info', 'nis_formatted', 'total_contributed', 'total_debt'],
                array_map(fn($idx) => 'period_' . $idx, array_keys($periods))
            );

            return $dataTable->rawColumns($rawColumns)->make(true);
        }

        return view('wali-kelas.checklist.index', compact(
            'students', 'periods', 'feePeriodType', 'feeAmount', 'kelas', 'monthList', 'kelasList', 'selectedKodeKelas'
        ));
    }
}

<?php

namespace App\Services;

use App\Exceptions\SaldoKasTidakCukupException;
use App\Models\Bendahara;
use App\Models\DetailTransaksiKas;
use App\Models\JenisTransaksi;
use App\Models\Kategori;
use App\Models\Kelas;
use App\Models\LogTransaksiKas;
use App\Models\Siswa;
use App\Models\TransaksiKas;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class KasTransactionService
{
    /**
     * Hitung sisa saldo kas kelas saat ini.
     */
    public function getCurrentSaldo(string $kodeKelas): float
    {
        $totalIn = (float) TransaksiKas::where('kode_kelas', $kodeKelas)->pemasukan()->sum('total_nominal');
        $totalOut = (float) TransaksiKas::where('kode_kelas', $kodeKelas)->pengeluaran()->sum('total_nominal');

        return $totalIn - $totalOut;
    }

    /**
     * Catat transaksi baru dengan audit log dan auto-alokasi iuran kas jika relevan.
     *
     * @throws SaldoKasTidakCukupException
     */
    public function recordTransaction(Bendahara $bendahara, array $validated, int $userId): TransaksiKas
    {
        $currentSaldo = $this->getCurrentSaldo($bendahara->kode_kelas);

        // Validasi: Pengeluaran tidak boleh melebihi sisa saldo kas
        if ($validated['type'] === 'expense' && (float) $validated['amount'] > $currentSaldo) {
            $formattedAmount = number_format($validated['amount'], 0, ',', '.');
            $formattedSaldo = number_format(max(0, $currentSaldo), 0, ',', '.');
            throw new SaldoKasTidakCukupException(
                "Nominal pengeluaran (Rp {$formattedAmount}) melebihi sisa saldo kas kelas saat ini (Rp {$formattedSaldo}). Saldo kas tidak boleh minus."
            );
        }

        return DB::transaction(function () use ($bendahara, $validated, $userId) {
            $kelas = $bendahara->kelas;
            $studentId = $validated['student_id'] ?? null;
            $description = $validated['description'];
            $jenisTransaksi = $validated['type'] === 'income' ? JenisTransaksi::PEMASUKAN : JenisTransaksi::PENGELUARAN;
            $idJenisTransaksi = JenisTransaksi::getIdByKode($jenisTransaksi);

            // Cari atau buat kategori kas
            $kategori = Kategori::forClass($bendahara->kode_kelas)->where('nama_kategori', $validated['category'])->first();
            if (!$kategori) {
                $kategori = Kategori::create([
                    'id_jenis_transaksi' => $idJenisTransaksi,
                    'nama_kategori'      => $validated['category'],
                    'tipe'               => $jenisTransaksi,
                    'kode_kelas'         => $bendahara->kode_kelas,
                ]);
            } elseif (!$kategori->id_jenis_transaksi && $idJenisTransaksi) {
                $kategori->update(['id_jenis_transaksi' => $idJenisTransaksi]);
            }

            // Buat record TransaksiKas
            $transaction = TransaksiKas::create([
                'kode_kelas'         => $bendahara->kode_kelas,
                'id_bendahara'       => $bendahara->id,
                'id_kategori'        => $kategori->id,
                'id_jenis_transaksi' => $idJenisTransaksi,
                'jenis_transaksi'    => $jenisTransaksi,
                'total_nominal'      => $validated['amount'],
                'tanggal_transaksi'  => $validated['transaction_date'],
                'keterangan'         => $description,
            ]);

            // Auto-checklist / alokasi periode jika kategori adalah Uang Kas
            if ($validated['type'] === 'income' && $validated['category'] === 'Uang Kas' && $studentId && $kelas) {
                $this->allocateKasPayment($transaction, $studentId, (float) $validated['amount'], $kelas);
            }

            // Catat ke riwayat audit log
            $studentForLog = $studentId ? Siswa::find($studentId) : null;
            LogTransaksiKas::create([
                'id_transaksi_kas' => $transaction->id,
                'kode_kelas'       => $bendahara->kode_kelas,
                'user_id'          => $userId,
                'aksi'             => 'create',
                'alasan'           => 'Pencatatan transaksi baru',
                'data_sesudahnya'  => [
                    'keterangan'        => $transaction->keterangan,
                    'jenis_transaksi'   => $transaction->jenis_transaksi,
                    'total_nominal'     => (float) $transaction->total_nominal,
                    'tanggal_transaksi' => Carbon::parse($transaction->tanggal_transaksi)->format('Y-m-d'),
                    'kategori'          => $kategori->nama_kategori,
                    'student_name'      => $studentForLog?->nama,
                ],
            ]);

            return $transaction;
        });
    }

    /**
     * Perbarui data transaksi kas yang ada.
     *
     * @throws SaldoKasTidakCukupException
     */
    public function updateTransaction(TransaksiKas $transaction, Bendahara $bendahara, array $validated, int $userId): TransaksiKas
    {
        $currentSaldo = $this->getCurrentSaldo($bendahara->kode_kelas);

        // Hitung proyeksi saldo jika transaksi ini diubah
        $oldNominal = (float) $transaction->total_nominal;
        $newNominal = (float) $validated['amount'];
        $oldType = $transaction->jenis_transaksi;
        $newType = $validated['type'] === 'income' ? 'pemasukan' : 'pengeluaran';

        $projectedSaldo = $currentSaldo;
        if ($oldType === 'pemasukan') {
            $projectedSaldo -= $oldNominal;
        } else {
            $projectedSaldo += $oldNominal;
        }

        if ($newType === 'pemasukan') {
            $projectedSaldo += $newNominal;
        } else {
            $projectedSaldo -= $newNominal;
        }

        if ($projectedSaldo < 0) {
            $defisit = number_format(abs($projectedSaldo), 0, ',', '.');
            throw new SaldoKasTidakCukupException(
                "Perubahan transaksi ini akan menyebabkan saldo kas kelas menjadi minus (defisit Rp {$defisit}). Saldo kas tidak boleh minus."
            );
        }

        return DB::transaction(function () use ($transaction, $bendahara, $validated, $userId) {
            $kelas = $bendahara->kelas;
            $jenisTransaksi = $validated['type'] === 'income' ? JenisTransaksi::PEMASUKAN : JenisTransaksi::PENGELUARAN;
            $idJenisTransaksi = JenisTransaksi::getIdByKode($jenisTransaksi);

            $kategori = Kategori::forClass($bendahara->kode_kelas)->where('nama_kategori', $validated['category'])->first();
            if (!$kategori) {
                $kategori = Kategori::create([
                    'id_jenis_transaksi' => $idJenisTransaksi,
                    'nama_kategori'      => $validated['category'],
                    'tipe'               => $jenisTransaksi,
                    'kode_kelas'         => $bendahara->kode_kelas,
                ]);
            } elseif (!$kategori->id_jenis_transaksi && $idJenisTransaksi) {
                $kategori->update(['id_jenis_transaksi' => $idJenisTransaksi]);
            }

            // Snapshot data sebelum perubahan
            $previousData = [
                'keterangan'        => $transaction->keterangan,
                'jenis_transaksi'   => $transaction->jenis_transaksi,
                'total_nominal'     => (float) $transaction->total_nominal,
                'tanggal_transaksi' => Carbon::parse($transaction->tanggal_transaksi)->format('Y-m-d'),
                'kategori'          => $transaction->kategori->nama_kategori ?? 'Lainnya',
                'student_id'        => $transaction->detailTransaksi->first()?->id_siswa,
            ];

            // Hapus detail lama jika ada
            DetailTransaksiKas::where('id_transaksi_kas', $transaction->id)->delete();

            // Update transaksi utama
            $transaction->update([
                'id_kategori'        => $kategori->id,
                'id_jenis_transaksi' => $idJenisTransaksi,
                'jenis_transaksi'    => $jenisTransaksi,
                'total_nominal'      => $validated['amount'],
                'tanggal_transaksi'  => $validated['transaction_date'],
                'keterangan'         => $validated['description'],
            ]);

            // Re-alokasi iuran kas jika berlaku
            $studentId = $validated['student_id'] ?? null;
            if ($validated['type'] === 'income' && $validated['category'] === 'Uang Kas' && $studentId && $kelas) {
                $this->allocateKasPayment($transaction, $studentId, (float) $validated['amount'], $kelas, false);
            }

            $newData = [
                'keterangan'        => $transaction->keterangan,
                'jenis_transaksi'   => $transaction->jenis_transaksi,
                'total_nominal'     => (float) $transaction->total_nominal,
                'tanggal_transaksi' => Carbon::parse($transaction->tanggal_transaksi)->format('Y-m-d'),
                'kategori'          => $kategori->nama_kategori,
                'student_id'        => $studentId,
            ];

            // Catat log edit
            LogTransaksiKas::create([
                'id_transaksi_kas' => $transaction->id,
                'kode_kelas'       => $bendahara->kode_kelas,
                'user_id'          => $userId,
                'aksi'             => 'edit',
                'alasan'           => $validated['reason'],
                'data_sebelumnya'  => $previousData,
                'data_sesudahnya'  => $newData,
            ]);

            return $transaction;
        });
    }

    /**
     * Hapus transaksi kas dan catat ke riwayat log.
     *
     * @throws SaldoKasTidakCukupException
     */
    public function deleteTransaction(TransaksiKas $transaction, Bendahara $bendahara, string $reason, int $userId): void
    {
        // Validasi: Penghapusan pemasukan tidak boleh membuat sisa saldo kas kelas menjadi negatif
        if ($transaction->jenis_transaksi === 'pemasukan') {
            $totalIn = (float) TransaksiKas::where('kode_kelas', $bendahara->kode_kelas)->pemasukan()->sum('total_nominal');
            $totalOut = (float) TransaksiKas::where('kode_kelas', $bendahara->kode_kelas)->pengeluaran()->sum('total_nominal');
            $projectedSaldo = ($totalIn - (float) $transaction->total_nominal) - $totalOut;

            if ($projectedSaldo < 0) {
                $defisit = number_format(abs($projectedSaldo), 0, ',', '.');
                throw new SaldoKasTidakCukupException(
                    "Transaksi pemasukan ini tidak dapat dihapus karena saldo saat ini sudah terpakai untuk pengeluaran. Penghapusan akan menyebabkan saldo kas menjadi minus (defisit Rp {$defisit})."
                );
            }
        }

        DB::transaction(function () use ($transaction, $bendahara, $reason, $userId) {
            $previousData = [
                'id'                => $transaction->id,
                'keterangan'        => $transaction->keterangan,
                'jenis_transaksi'   => $transaction->jenis_transaksi,
                'total_nominal'     => (float) $transaction->total_nominal,
                'tanggal_transaksi' => Carbon::parse($transaction->tanggal_transaksi)->format('Y-m-d'),
                'kategori'          => $transaction->kategori->nama_kategori ?? 'Lainnya',
                'student_name'      => $transaction->detailTransaksi->first()?->siswa?->nama,
            ];

            LogTransaksiKas::create([
                'id_transaksi_kas' => $transaction->id,
                'kode_kelas'       => $bendahara->kode_kelas,
                'user_id'          => $userId,
                'aksi'             => 'delete',
                'alasan'           => $reason,
                'data_sebelumnya'  => $previousData,
                'data_sesudahnya'  => null,
            ]);

            DetailTransaksiKas::where('id_transaksi_kas', $transaction->id)->delete();
            $transaction->delete();
        });
    }

    /**
     * Helper untuk mengalokasikan nominal pembayaran ke periode yang belum lunas.
     */
    public function allocateKasPayment(TransaksiKas $transaction, int $studentId, float $totalPaid, Kelas $kelas, bool $sendNotification = true): array
    {
        $student = Siswa::where('id', $studentId)
            ->where('kode_kelas', $kelas->kode_kelas)
            ->firstOrFail();

        $nominalStandar = (float) ($kelas->nominal_standar ?? 20000);
        $periods = $kelas->getPeriods();
        $remainingToAllocate = $totalPaid;
        $completedPeriods = [];
        $partiallyPaidPeriods = [];

        // Satu query agregat untuk seluruh periode, bukan satu SUM per periode.
        $paidByPeriod = DetailTransaksiKas::where('id_siswa', $student->id)
            ->whereIn('periode', $periods)
            ->when($kelas->last_reset_at, function ($q) use ($kelas) {
                $q->where('created_at', '>', $kelas->last_reset_at);
            })
            ->where('id_transaksi_kas', '!=', $transaction->id)
            ->groupBy('periode')
            ->selectRaw('periode, SUM(nominal) as total')
            ->pluck('total', 'periode');

        foreach ($periods as $period) {
            if ($remainingToAllocate <= 0) {
                break;
            }

            $alreadyPaid = (float) ($paidByPeriod->get($period) ?? 0);
            $needed = max(0.0, $nominalStandar - $alreadyPaid);

            if ($needed <= 0) {
                continue;
            }

            $allocation = min($remainingToAllocate, $needed);

            DetailTransaksiKas::create([
                'id_transaksi_kas' => $transaction->id,
                'id_siswa'         => $student->id,
                'periode'          => $period,
                'nominal'          => $allocation,
            ]);

            $remainingToAllocate -= $allocation;

            if (($alreadyPaid + $allocation) >= $nominalStandar) {
                $completedPeriods[] = $period;
            } else {
                $partiallyPaidPeriods[$period] = ($alreadyPaid + $allocation);
            }
        }

        // If there's still an amount remaining after all standard periods
        if ($remainingToAllocate > 0) {
            $lastPeriod = end($periods);
            DetailTransaksiKas::create([
                'id_transaksi_kas' => $transaction->id,
                'id_siswa'         => $student->id,
                'periode'          => $lastPeriod ?: null,
                'nominal'          => $remainingToAllocate,
            ]);
        }

        // Append period information to transaction description
        $infoParts = [];
        if (!empty($completedPeriods)) {
            $infoParts[] = implode(', ', $completedPeriods);
        }
        if (!empty($partiallyPaidPeriods)) {
            $parts = [];
            foreach ($partiallyPaidPeriods as $p => $pAmount) {
                $parts[] = "{$p}: Rp " . number_format($pAmount, 0, ',', '.') . " (cicil)";
            }
            $infoParts[] = implode(', ', $parts);
        }

        if (!empty($infoParts)) {
            $appendInfo = "(" . implode(', ', $infoParts) . ")";
            if (!str_contains($transaction->keterangan, $appendInfo)) {
                $transaction->update([
                    'keterangan' => rtrim($transaction->keterangan) . " " . $appendInfo,
                ]);
            }
        }

        // Notify student about cash payment
        if ($sendNotification && class_exists(KasNotificationService::class)) {
            $bendahara = auth()->user()?->bendahara ?? $transaction->bendahara;
            if ($bendahara) {
                KasNotificationService::notifyStudentPayment(
                    $transaction,
                    $student,
                    $completedPeriods,
                    $partiallyPaidPeriods,
                    $totalPaid,
                    $bendahara
                );
            }
        }

        return [
            'completed' => $completedPeriods,
            'partial'   => $partiallyPaidPeriods,
        ];
    }

    /**
     * Dapatkan data matriks pembayaran uang kas setiap siswa pada suatu kelas.
     *
     * @return array{
     *     kelas: Kelas,
     *     periods: array,
     *     feePeriodType: string,
     *     feeAmount: float,
     *     students: \Illuminate\Support\Collection,
     *     summary: array
     * }
     */
    public function getStudentKasMatrix(string $kodeKelas): array
    {
        $kelas = Kelas::with(['waliKelas', 'bendahara'])->where('kode_kelas', $kodeKelas)->firstOrFail();
        $feePeriodType = $kelas->tipe_periode ?? 'bulanan';
        $feeAmount = (float)($kelas->nominal_standar ?? 20000);
        $periods = $kelas->getPeriods();
        $totalPeriods = count($periods);

        $students = Siswa::where('kode_kelas', $kodeKelas)
            ->with(['user', 'detailTransaksiKas' => function ($q) use ($kelas) {
                if ($kelas->last_reset_at) {
                    $q->where('created_at', '>', $kelas->last_reset_at);
                }
            }])
            ->orderBy('nama', 'asc')
            ->get()
            ->map(function ($student) use ($periods, $feeAmount, $totalPeriods) {
                $periodTotals = $student->detailTransaksiKas
                    ->whereNotNull('periode')
                    ->groupBy('periode')
                    ->map(fn($group) => (float)$group->sum('nominal'));

                $paidPeriods = [];
                $partialPeriods = [];
                $periodStatuses = [];

                foreach ($periods as $period) {
                    $paid = (float) $periodTotals->get($period, 0.0);
                    if ($paid >= $feeAmount) {
                        $paidPeriods[] = $period;
                        $periodStatuses[$period] = [
                            'status'  => 'lunas',
                            'label'   => 'Lunas',
                            'nominal' => $paid,
                        ];
                    } elseif ($paid > 0) {
                        $partialPeriods[$period] = $paid;
                        $periodStatuses[$period] = [
                            'status'  => 'cicil',
                            'label'   => 'Cicil: Rp ' . number_format($paid, 0, ',', '.'),
                            'nominal' => $paid,
                        ];
                    } else {
                        $periodStatuses[$period] = [
                            'status'  => 'belum',
                            'label'   => '-',
                            'nominal' => 0.0,
                        ];
                    }
                }

                $student->paid_periods = $paidPeriods;
                $student->partial_periods = $partialPeriods;
                $student->period_statuses = $periodStatuses;
                $student->contributed = (float)$student->detailTransaksiKas->sum('nominal');

                $totalTarget = $totalPeriods * $feeAmount;
                $student->outstanding_debt = max(0.0, $totalTarget - $student->contributed);

                if ($student->outstanding_debt <= 0) {
                    $student->status_label = 'Lunas';
                } elseif ($student->contributed > 0) {
                    $student->status_label = 'Belum Lunas';
                } else {
                    $student->status_label = 'Menunggak';
                }

                return $student;
            });

        $totalTerkumpul = (float)$students->sum('contributed');
        $totalTunggakan = (float)$students->sum('outstanding_debt');
        $totalTargetSemua = (float)($students->count() * $totalPeriods * $feeAmount);
        $kepatuhanPersen = $totalTargetSemua > 0 ? round(($totalTerkumpul / $totalTargetSemua) * 100, 1) : 0;

        return [
            'kelas'         => $kelas,
            'periods'       => $periods,
            'feePeriodType' => $feePeriodType,
            'feeAmount'     => $feeAmount,
            'students'      => $students,
            'summary'       => [
                'total_siswa'      => $students->count(),
                'total_terkumpul'  => $totalTerkumpul,
                'total_tunggakan'  => $totalTunggakan,
                'total_target'     => $totalTargetSemua,
                'kepatuhan_persen' => $kepatuhanPersen,
            ],
        ];
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bendahara;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MobileController extends Controller
{
    /**
     * Login untuk klien mobile (email, NIS siswa/bendahara, atau NIP wali kelas).
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $login = trim($validated['login']);
        $user = filter_var($login, FILTER_VALIDATE_EMAIL)
            ? User::where('email', $login)->first()
            : $this->findUserByIdentifier($login);

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'NIS/NIP/Email atau Password salah.'
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda tidak aktif. Silakan hubungi administrator.'
            ], 403);
        }

        $role = strtolower($user->roles->first()?->name ?? $user->role ?? 'siswa');

        if ($role === 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Aplikasi MyCash Mobile khusus untuk role Kelas (Siswa, Bendahara, dan Wali Kelas). Silakan gunakan MyCash Web untuk Super Admin.'
            ], 403);
        }

        $siswaData = null;
        $bendaharaData = null;
        $waliKelasData = null;
        $kodeKelas = null;

        if ($user->siswa) {
            $siswaData = [
                'id' => $user->siswa->id,
                'nama' => $user->siswa->nama,
                'nis' => $user->siswa->nis,
                'kode_kelas' => $user->siswa->kode_kelas,
            ];
            $kodeKelas = $user->siswa->kode_kelas;
        } elseif ($user->bendahara) {
            $bendaharaData = [
                'id' => $user->bendahara->id,
                'nama' => $user->bendahara->nama,
                'nis' => $user->bendahara->nis,
                'kode_kelas' => $user->bendahara->kode_kelas,
            ];
            $kodeKelas = $user->bendahara->kode_kelas;
        } elseif ($user->waliKelas) {
            $waliKelasData = [
                'id' => $user->waliKelas->id,
                'nama' => $user->waliKelas->nama,
                'nip' => $user->waliKelas->nip,
            ];
            $kodeKelas = $user->waliKelas->kelas()->first()?->kode_kelas;
        }

        // Token dikeluarkan sekali saat login, hanya hash-nya yang disimpan.
        $token = Str::random(64);
        $user->forceFill(['mobile_api_token_hash' => hash('sha256', $token)])->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Login berhasil!',
            'data' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role,
                'kode_kelas' => $kodeKelas,
                'siswa' => $siswaData,
                'bendahara' => $bendaharaData,
                'wali_kelas' => $waliKelasData,
                'token' => $token,
                'token_type' => 'Bearer',
            ]
        ]);
    }

    /**
     * Statistik kas kelas, checklist siswa, dan status kelunasan siswa.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);
        if (!$user) {
            return $this->unauthorized();
        }

        $guard = $this->authorizeScope($request, $user);
        if ($guard instanceof JsonResponse) {
            return $guard;
        }
        [$kodeKelas] = $guard;
        $student = $user->siswa;

        $kelas = Kelas::with(['waliKelas', 'bendahara'])->where('kode_kelas', $kodeKelas)->first();
        if (!$kelas) {
            return $this->forbidden('Data kelas untuk akun ini tidak ditemukan.');
        }

        $feePeriodType = $kelas->tipe_periode ?? 'bulanan';
        $feeAmount = (float) ($kelas->nominal_standar ?? 20000);
        $periods = $kelas ? $kelas->getPeriods() : [];
        $totalTarget = count($periods) * $feeAmount;

        $rawStudents = $kodeKelas
            ? Siswa::where('kode_kelas', $kodeKelas)
                ->with(['detailTransaksiKas' => function ($query) use ($kelas) {
                    if ($kelas && $kelas->last_reset_at) {
                        $query->where('created_at', '>', $kelas->last_reset_at);
                    }
                }])
                ->orderBy('nama', 'asc')
                ->get()
            : collect();

        $studentsChecklist = [];
        $siswaLunasCount = 0;
        $siswaPaidCount = 0;

        foreach ($rawStudents as $s) {
            $details = $s->detailTransaksiKas->whereNotNull('periode');
            $periodTotals = $details->groupBy('periode')->map(fn ($group) => (float) $group->sum('nominal'));

            $paidPeriods = [];
            $partialPeriods = [];
            foreach ($periods as $period) {
                $periodPaid = (float) $periodTotals->get($period, 0.0);
                if ($periodPaid >= $feeAmount) {
                    $paidPeriods[] = $period;
                } elseif ($periodPaid > 0) {
                    $partialPeriods[$period] = $periodPaid;
                }
            }

            $contributed = (float) $details->sum('nominal');
            $outstandingDebt = max(0.0, $totalTarget - $contributed);

            $statusStr = 'Up to Date';
            if ($outstandingDebt > 0) {
                $statusStr = $contributed > 0 ? 'Pending' : 'Overdue';
            }

            if ($outstandingDebt <= 0 && $totalTarget > 0) {
                $siswaLunasCount++;
            }
            if ($contributed > 0) {
                $siswaPaidCount++;
            }

            $studentsChecklist[] = [
                'id_siswa' => $s->id,
                'nama' => $s->nama,
                'nis' => $s->nis ?? '-',
                'contributed' => $contributed,
                'outstanding_debt' => $outstandingDebt,
                'status' => $statusStr,
                'paid_periods' => $paidPeriods,
                'partial_periods' => $partialPeriods,
            ];
        }

        $totalSiswa = count($studentsChecklist);
        $siswaUnpaidCount = max(0, $totalSiswa - $siswaPaidCount);
        $complianceRate = $totalSiswa > 0 ? (int) round(($siswaPaidCount / $totalSiswa) * 100) : 0;

        $studentStatus = null;
        if ($student) {
            $studentStatus = collect($studentsChecklist)->firstWhere('id_siswa', $student->id) ?? [
                'id_siswa' => $student->id,
                'nama' => $student->nama,
                'nis' => $student->nis ?? '-',
                'contributed' => 0.0,
                'outstanding_debt' => $totalTarget,
                'status' => 'Overdue',
                'paid_periods' => [],
                'partial_periods' => [],
            ];
        }

        $query = TransaksiKas::where('kode_kelas', $kodeKelas);
        $pemasukan = (float) (clone $query)->pemasukan()->sum('total_nominal');
        $pengeluaran = (float) (clone $query)->pengeluaran()->sum('total_nominal');

        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth = now()->endOfMonth()->toDateString();

        $masukBulanIni = (float) (clone $query)->pemasukan()
            ->whereBetween('tanggal_transaksi', [$startOfMonth, $endOfMonth])
            ->sum('total_nominal');
        $keluarBulanIni = (float) (clone $query)->pengeluaran()
            ->whereBetween('tanggal_transaksi', [$startOfMonth, $endOfMonth])
            ->sum('total_nominal');

        $recentTransactions = $query
            ->with(['kategori', 'bendahara', 'jenisTransaksi'])
            ->latest('tanggal_transaksi')
            ->latest('id')
            ->take(5)
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'jenis_transaksi' => $t->jenis_transaksi,
                'total_nominal' => (float) $t->total_nominal,
                'tanggal_transaksi' => $t->tanggal_transaksi?->format('d M Y') ?? (string) $t->tanggal_transaksi,
                'kategori' => $t->kategori?->nama_kategori ?? 'Kas Umum',
                'keterangan' => $t->keterangan ?? '-',
                'bendahara' => $t->bendahara?->nama ?? '-',
            ])
            ->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'kelas' => [
                    'kode_kelas' => $kelas?->kode_kelas,
                    'nama_kelas' => $kelas?->nama_kelas,
                    'saldo_kas' => max(0.0, $pemasukan - $pengeluaran),
                    'tipe_periode' => $feePeriodType,
                    'nominal_standar' => $feeAmount,
                    'total_pemasukan' => $pemasukan,
                    'total_pengeluaran' => $pengeluaran,
                    'masuk_bulan_ini' => $masukBulanIni,
                    'keluar_bulan_ini' => $keluarBulanIni,
                    'total_siswa' => $totalSiswa,
                    'siswa_lunas_count' => $siswaLunasCount,
                    'siswa_paid_count' => $siswaPaidCount,
                    'siswa_unpaid_count' => $siswaUnpaidCount,
                    'compliance_rate' => $complianceRate,
                    'nama_wali_kelas' => $kelas?->waliKelas?->nama ?? '-',
                    'nama_bendahara' => $kelas?->bendahara?->first()?->nama ?? '-',
                ],
                'periods' => $periods,
                'siswa_status' => $studentStatus,
                'students_checklist' => $studentsChecklist,
                'recent_transactions' => $recentTransactions,
            ]
        ]);
    }

    /**
     * Riwayat transaksi lengkap dengan saldo berjalan (urutan terbaru di atas).
     */
    public function history(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser($request);
        if (!$user) {
            return $this->unauthorized();
        }

        $guard = $this->authorizeScope($request, $user);
        if ($guard instanceof JsonResponse) {
            return $guard;
        }
        [$kodeKelas] = $guard;

        $chronological = TransaksiKas::with(['kategori', 'bendahara', 'jenisTransaksi'])
            ->where('kode_kelas', $kodeKelas)
            ->orderBy('tanggal_transaksi', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $runningBalance = 0.0;
        $mapped = $chronological->map(function ($t) use (&$runningBalance) {
            $nominal = (float) $t->total_nominal;
            $runningBalance += $t->jenis_transaksi === 'pemasukan' ? $nominal : -$nominal;

            return [
                'id' => $t->id,
                'jenis_transaksi' => $t->jenis_transaksi,
                'total_nominal' => $nominal,
                'running_balance' => max(0.0, $runningBalance),
                'tanggal_transaksi' => $t->tanggal_transaksi?->format('d M Y') ?? (string) $t->tanggal_transaksi,
                'kategori' => $t->kategori?->nama_kategori ?? 'Kas Umum',
                'keterangan' => $t->keterangan ?? '-',
                'bendahara' => $t->bendahara?->nama ?? '-',
            ];
        });

        $transactions = $mapped->reverse()->values();

        return response()->json([
            'status' => 'success',
            'total' => $transactions->count(),
            'data' => $transactions
        ]);
    }

    /**
     * Validasi token Bearer (atau parameter api_token) yang dikeluarkan saat login.
     */
    private function authenticatedUser(Request $request): ?User
    {
        $token = $request->bearerToken() ?: $request->input('api_token');
        if (!is_string($token) || $token === '') {
            return null;
        }

        $user = User::where('mobile_api_token_hash', hash('sha256', $token))->first();

        return $user && $user->is_active && strtolower($user->roles->first()?->name ?? $user->role ?? '') !== 'admin'
            ? $user
            : null;
    }

    /**
     * Pastikan klien hanya meminta data milik sendiri (userid & kelasnya sendiri).
     *
     * @return array{0: string}|JsonResponse
     */
    private function authorizeScope(Request $request, User $user): array|JsonResponse
    {
        $requestedUserId = $request->query('user_id');
        if ($requestedUserId !== null && (int) $requestedUserId !== $user->id) {
            return $this->forbidden('Akses ditolak. Token tidak sesuai dengan pengguna yang diminta.');
        }

        $allowedClasses = $this->allowedClasses($user);
        $kodeKelas = $request->query('kode_kelas') ?: ($allowedClasses[0] ?? null);

        if (!$kodeKelas || !in_array($kodeKelas, $allowedClasses, true)) {
            return $this->forbidden('Akses ditolak. Kelas di luar hak akses akun ini.');
        }

        return [$kodeKelas];
    }

    private function allowedClasses(User $user): array
    {
        if ($user->siswa) {
            return [$user->siswa->kode_kelas];
        }
        if ($user->bendahara) {
            return [$user->bendahara->kode_kelas];
        }
        if ($user->waliKelas) {
            return $user->waliKelas->kelas()->pluck('kode_kelas')->all();
        }

        return [];
    }

    private function unauthorized(): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Token autentikasi tidak valid atau belum disertakan. Silakan login terlebih dahulu.',
        ], 401);
    }

    private function forbidden(string $message): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], 403);
    }

    private function findUserByIdentifier(string $identifier): ?User
    {
        $siswa = Siswa::where('nis', $identifier)->first();
        if ($siswa?->user) {
            return $siswa->user;
        }

        $bendahara = Bendahara::where('nis', $identifier)->first();
        if ($bendahara?->user) {
            return $bendahara->user;
        }

        $wali = WaliKelas::where('nip', $identifier)->first();

        return $wali?->user;
    }
}

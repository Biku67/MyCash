<?php

namespace App\Http\Controllers\WaliKelas;

use App\Http\Controllers\Controller;
use App\Models\Bendahara;
use App\Models\DetailTransaksiKas;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class StudentController extends Controller
{
    /**
     * Get the authenticated Wali Kelas profile.
     */
    private function getWaliKelas()
    {
        $waliKelas = auth()->user()->waliKelas;
        if (!$waliKelas) {
            abort(403, 'Profil wali kelas tidak ditemukan untuk akun ini.');
        }
        return $waliKelas;
    }

    /**
     * Get the active class managed by this Wali Kelas.
     */
    private function getKelas()
    {
        $waliKelas = $this->getWaliKelas();
        return $waliKelas->kelas()->first();
    }

    /**
     * Generate a clean, unique email for a student based on their first name.
     * Example: "Budi Santoso" -> "budi@itsmycash.my.id", with auto-increment suffix if already taken.
     */
    private function generateStudentEmail(string $name, ?string $nis = null): string
    {
        $parts = preg_split('/\s+/', trim($name));
        $firstName = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $parts[0] ?? ''));

        if (empty($firstName)) {
            $cleanedNis = $nis ? preg_replace('/[^a-zA-Z0-9]/', '', $nis) : '';
            $firstName = !empty($cleanedNis) ? 'siswa' . $cleanedNis : 'siswa';
        }

        $email = $firstName . '@itsmycash.my.id';
        $counter = 1;

        while (User::where('email', $email)->exists()) {
            $email = $firstName . $counter . '@itsmycash.my.id';
            $counter++;
        }

        return $email;
    }

    /**
     * Display student roster for Wali Kelas.
     */
    public function index(Request $request)
    {
        $waliKelas = $this->getWaliKelas();
        $kelas = $this->getKelas();

        if ($request->ajax()) {
            if (!$kelas) {
                return DataTables::of(collect([]))->make(true);
            }

            $students = Siswa::where('kode_kelas', $kelas->kode_kelas)
                ->with(['user.roles', 'bendahara'])
                ->orderBy('nama', 'asc');

            return DataTables::of($students)
                ->addIndexColumn()
                ->addColumn('student_info', function ($student) {
                    $initial = strtoupper(substr($student->nama, 0, 1));
                    $email = $student->user->email ?? '-';
                    $badge = $student->isBendahara()
                        ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 mt-1"><span class="material-symbols-outlined text-[13px]">shield_person</span>Bendahara</span>'
                        : '';

                    return '
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-navy/10 text-navy flex items-center justify-center font-bold text-xs flex-shrink-0">
                            ' . $initial . '
                        </div>
                        <div class="min-w-0 max-w-[125px] sm:max-w-[220px] md:max-w-none">
                            <p class="font-semibold text-gray-800 leading-tight truncate">' . e($student->nama) . '</p>
                            <p class="text-[10px] sm:text-[11px] text-gray-400 mt-0.5 truncate">' . e($email) . '</p>
                            ' . $badge . '
                        </div>
                    </div>';
                })
                ->addColumn('nis_badge', function ($student) {
                    return '<span class="font-mono text-[11px] sm:text-xs text-gray-700 bg-gray-50 px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md border border-gray-200/60">' . e($student->nis ?? '-') . '</span>';
                })
                ->addColumn('contact', function ($student) {
                    return $student->no_hp ? e($student->no_hp) : '<span class="text-gray-400 italic text-xs">-</span>';
                })
                ->addColumn('detail_payload', function ($student) {
                    return [
                        'id' => $student->id,
                        'nama' => $student->nama,
                        'initial' => strtoupper(substr($student->nama, 0, 1)),
                        'email' => $student->user->email ?? '-',
                        'nis' => $student->nis ?? '-',
                        'no_hp' => $student->no_hp ?: '-',
                        'is_bendahara' => $student->isBendahara(),
                        'edit_url' => route('wali-kelas.students.edit', $student->id),
                        'delete_url' => route('wali-kelas.students.destroy', $student->id),
                        'reset_url' => route('wali-kelas.students.resetPassword', $student->id),
                        'appoint_url' => route('wali-kelas.students.appointBendahara', $student->id),
                        'revoke_url' => route('wali-kelas.students.revokeBendahara', $student->id),
                    ];
                })
                ->addColumn('actions', function ($student) {
                    $editUrl = route('wali-kelas.students.edit', $student->id);
                    $deleteUrl = route('wali-kelas.students.destroy', $student->id);
                    $resetUrl = route('wali-kelas.students.resetPassword', $student->id);
                    $appointUrl = route('wali-kelas.students.appointBendahara', $student->id);
                    $revokeUrl = route('wali-kelas.students.revokeBendahara', $student->id);
                    $nama = htmlspecialchars($student->nama, ENT_QUOTES, 'UTF-8');
                    $nis = htmlspecialchars($student->nis ?? '', ENT_QUOTES, 'UTF-8');
                    $isBendahara = $student->isBendahara();

                    $bendaharaBtn = $isBendahara
                        ? '<form method="POST" action="' . $revokeUrl . '" onsubmit="return confirmRevokeBendahara(event, \'' . $nama . '\')" class="m-0 dropdown-item-form">
                                ' . csrf_field() . '
                                <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-amber-700 hover:bg-amber-50 transition-colors" title="Cabut Status Bendahara">
                                    <span class="material-symbols-outlined text-base text-amber-600 flex-shrink-0">person_remove</span>
                                    <span>Cabut Bendahara</span>
                                </button>
                           </form>'
                        : '<form method="POST" action="' . $appointUrl . '" onsubmit="return confirmAppointBendahara(event, \'' . $nama . '\')" class="m-0 dropdown-item-form">
                                ' . csrf_field() . '
                                <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition-colors" title="Jadikan Bendahara">
                                    <span class="material-symbols-outlined text-base text-emerald-600 flex-shrink-0">shield_person</span>
                                    <span>Jadikan Bendahara</span>
                                </button>
                           </form>';

                    return '
                    <div class="flex items-center justify-end gap-1.5 whitespace-nowrap">
                        <button type="button"
                                onclick="openWaliStudentDetailFromRow(this)"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] sm:text-xs font-semibold text-navy hover:text-navy-dark bg-navy/5 hover:bg-navy/10 border border-navy/15 rounded-lg transition-all shadow-xs"
                                title="Lihat Rincian Siswa"
                                aria-label="Lihat rincian siswa ' . $nama . '">
                            <span class="material-symbols-outlined text-sm text-navy">visibility</span>
                            <span>Detail</span>
                        </button>
                        <div class="relative action-dropdown-wrap hidden md:inline-block text-left">
                            <button type="button"
                                    onclick="toggleActionDropdown(this)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-slate-900 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-all shadow-xs"
                                    title="Pilihan Aksi">
                                <span class="material-symbols-outlined text-sm text-slate-500">more_horiz</span>
                                <span>Aksi</span>
                                <span class="material-symbols-outlined text-xs text-slate-400">expand_more</span>
                            </button>
                            <div class="action-dropdown hidden absolute right-0 top-full mt-1.5 w-48 bg-white border border-slate-200 rounded-xl shadow-lg z-50 overflow-hidden py-1 text-left">
                                ' . $bendaharaBtn . '
                                <div class="border-t border-slate-100 my-1"></div>
                                <form method="POST" action="' . $resetUrl . '" onsubmit="return confirmResetPasswordStudent(event, \'' . $nama . '\', \'' . $nis . '\')" class="m-0 dropdown-item-form">
                                    ' . csrf_field() . '
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors" title="Reset Password">
                                        <span class="material-symbols-outlined text-base text-amber-500 flex-shrink-0">lock_reset</span>
                                        <span>Reset Sandi</span>
                                    </button>
                                </form>
                                <a href="' . $editUrl . '" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors" title="Edit Data Siswa">
                                    <span class="material-symbols-outlined text-base text-slate-500 flex-shrink-0">edit</span>
                                    <span>Edit Data</span>
                                </a>
                                <div class="border-t border-slate-100 my-1"></div>
                                <form method="POST" action="' . $deleteUrl . '" onsubmit="return confirmDeleteStudent(event, \'' . $nama . '\')" class="m-0 dropdown-item-form">
                                    ' . csrf_field() . '
                                    ' . method_field('DELETE') . '
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors" title="Hapus Siswa">
                                        <span class="material-symbols-outlined text-base text-rose-500 flex-shrink-0">delete</span>
                                        <span>Hapus Siswa</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>';
                })
                ->rawColumns(['student_info', 'nis_badge', 'contact', 'actions'])
                ->make(true);
        }

        $totalSiswa = $kelas ? Siswa::where('kode_kelas', $kelas->kode_kelas)->count() : 0;
        $activeBendaharas = $kelas ? Bendahara::where('kode_kelas', $kelas->kode_kelas)->active()->get() : collect();
        $bendaharaCount = $activeBendaharas->count();
        $bendaharaNames = $bendaharaCount > 0 ? $activeBendaharas->pluck('nama')->implode(', ') : 'Belum Ada';

        return view('wali-kelas.students.index', compact('waliKelas', 'kelas', 'totalSiswa', 'bendaharaCount', 'bendaharaNames'));
    }

    /**
     * Show form to register a new student.
     */
    public function create()
    {
        $kelas = $this->getKelas();
        if (!$kelas) {
            return redirect()->route('wali-kelas.students.index')->with('error', 'Anda belum ditugaskan mengampu kelas apapun.');
        }

        return view('wali-kelas.students.create', compact('kelas'));
    }

    /**
     * Store newly registered student and their user account.
     */
    public function store(Request $request)
    {
        $kelas = $this->getKelas();
        if (!$kelas) {
            return redirect()->route('wali-kelas.students.index')->with('error', 'Anda belum ditugaskan mengampu kelas apapun.');
        }

        if (!$request->filled('email') && $request->filled('name')) {
            $request->merge(['email' => $this->generateStudentEmail($request->input('name'), $request->input('nis'))]);
        }

        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'nis'      => 'required|string|max:30|unique:siswa,nis',
            'email'    => 'required|string|email|max:255|unique:users,email',
            'phone'    => 'nullable|string|max:20|unique:siswa,no_hp',
            'password' => 'nullable|string',
        ], [
            'name.required' => 'Nama lengkap siswa wajib diisi.',
            'nis.required'  => 'Nomor Induk Siswa (NIS) wajib diisi.',
            'nis.unique'    => 'NIS ini sudah terdaftar di sistem.',
            'email.unique'  => 'Email ini sudah digunakan oleh akun lain.',
            'phone.unique'  => 'Nomor HP ini sudah digunakan oleh siswa lain.',
        ]);

        $plainPassword = $request->filled('password') ? $request->input('password') : $validated['nis'];

        DB::transaction(function () use ($validated, $kelas, $plainPassword) {
            $user = User::create([
                'name'      => $validated['name'],
                'email'     => $validated['email'],
                'password'  => Hash::make($plainPassword),
                'role'      => 'siswa',
                'is_active' => true,
            ]);

            $user->assignRole('siswa');

            Siswa::create([
                'user_id'    => $user->id,
                'kode_kelas' => $kelas->kode_kelas,
                'nama'       => $validated['name'],
                'nis'        => $validated['nis'],
                'no_hp'      => $validated['phone'] ?? null,
            ]);
        });

        return redirect()->route('wali-kelas.students.index')->with('success', "Siswa {$validated['name']} berhasil didaftarkan ke kelas {$kelas->nama_kelas}. Password default akun login otomatis disetel ke NIS ({$validated['nis']}).");
    }

    /**
     * Show form to edit existing student data.
     */
    public function edit($id)
    {
        $kelas = $this->getKelas();
        if (!$kelas) {
            abort(403);
        }

        $student = Siswa::where('id', $id)
            ->where('kode_kelas', $kelas->kode_kelas)
            ->with('user')
            ->firstOrFail();

        return view('wali-kelas.students.edit', compact('student', 'kelas'));
    }

    /**
     * Update student and user record.
     */
    public function update(Request $request, $id)
    {
        $kelas = $this->getKelas();
        if (!$kelas) {
            abort(403);
        }

        $student = Siswa::where('id', $id)
            ->where('kode_kelas', $kelas->kode_kelas)
            ->firstOrFail();

        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'nis'   => 'required|string|max:30|unique:siswa,nis,' . $student->id,
            'email' => 'nullable|string|email|max:255|unique:users,email,' . ($student->user_id ?? 0),
            'phone' => 'nullable|string|max:20|unique:siswa,no_hp,' . $student->id,
        ], [
            'name.required' => 'Nama siswa wajib diisi.',
            'nis.required'  => 'NIS wajib diisi.',
            'nis.unique'    => 'NIS ini sudah digunakan oleh siswa lain.',
            'email.unique'  => 'Email ini sudah digunakan oleh akun lain.',
            'phone.unique'  => 'Nomor HP ini sudah digunakan oleh siswa lain.',
        ]);

        DB::transaction(function () use ($validated, $student) {
            $student->update([
                'nama'  => $validated['name'],
                'nis'   => $validated['nis'],
                'no_hp' => $validated['phone'] ?? null,
            ]);

            if ($student->user) {
                $student->user->update([
                    'name'  => $validated['name'],
                    'email' => $validated['email'] ?: $student->user->email,
                ]);
            }

            // Sinkronisasi data ke record bendahara jika siswa merupakan bendahara
            $bendahara = Bendahara::where('user_id', $student->user_id)->first();
            if ($bendahara) {
                $bendahara->update([
                    'nama'  => $validated['name'],
                    'nis'   => $validated['nis'],
                    'no_hp' => $validated['phone'] ?? null,
                ]);
            }
        });

        return redirect()->route('wali-kelas.students.index')->with('success', "Data siswa {$student->nama} berhasil diperbarui.");
    }

    /**
     * Delete student and associated records.
     */
    public function destroy($id)
    {
        $kelas = $this->getKelas();
        if (!$kelas) {
            abort(403);
        }

        $student = Siswa::where('id', $id)
            ->where('kode_kelas', $kelas->kode_kelas)
            ->firstOrFail();

        $nama = $student->nama;

        $txCount = DetailTransaksiKas::where('id_siswa', $student->id)->count();
        if ($txCount > 0) {
            return redirect()->route('wali-kelas.students.index')
                ->with('error', "Siswa {$nama} tidak dapat dihapus karena masih memiliki {$txCount} catatan transaksi kas.");
        }

        $bendahara = Bendahara::where('user_id', $student->user_id)->first();
        if ($bendahara && $bendahara->transaksiKas()->count() > 0) {
            return redirect()->route('wali-kelas.students.index')
                ->with('error', "Siswa {$nama} tidak dapat dihapus karena telah mencatat transaksi kas sebagai Bendahara.");
        }

        try {
            DB::transaction(function () use ($student, $bendahara) {
                if ($bendahara) {
                    $bendahara->delete();
                }
                $user = $student->user;
                $student->delete();
                if ($user) {
                    $user->delete();
                }
            });

            return redirect()->route('wali-kelas.students.index')->with('success', "Siswa {$nama} dan akun login berhasil dihapus.");
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus siswa: ' . $e->getMessage(), ['exception' => $e, 'student_id' => $id]);
            return redirect()->route('wali-kelas.students.index')->with('error', "Gagal menghapus siswa {$nama}: " . $e->getMessage());
        }
    }

    /**
     * Reset student password to their NIS.
     */
    public function resetPassword(Request $request, $id)
    {
        $kelas = $this->getKelas();
        if (!$kelas) {
            abort(403, 'Akses ditolak. Anda belum ditugaskan mengampu kelas.');
        }

        $student = Siswa::where('id', $id)
            ->where('kode_kelas', $kelas->kode_kelas)
            ->with('user')
            ->firstOrFail();

        if (!$student->user) {
            return redirect()->back()->with('error', "Akun login pengguna untuk siswa {$student->nama} tidak ditemukan.");
        }

        $student->user->update([
            'password' => Hash::make($student->nis),
        ]);

        return redirect()->back()->with('success', "Password akun siswa {$student->nama} berhasil direset ke nomor NIS ({$student->nis}).");
    }

    /**
     * Appoint a student as class bendahara.
     */
    public function appointBendahara(Request $request, $id)
    {
        $kelas = $this->getKelas();
        if (!$kelas) {
            abort(403, 'Akses ditolak. Anda belum ditugaskan mengampu kelas.');
        }

        $student = Siswa::with('user')->findOrFail($id);
        if ($student->kode_kelas !== $kelas->kode_kelas) {
            abort(403, 'Akses ditolak. Siswa bukan merupakan anggota kelas Anda.');
        }

        if (!$student->user) {
            return redirect()->route('wali-kelas.students.index')->with('error', "Siswa {$student->nama} belum memiliki akun login.");
        }

        $existingBendahara = Bendahara::where('user_id', $student->user_id)
            ->where('kode_kelas', $kelas->kode_kelas)
            ->first();

        if ($existingBendahara && $existingBendahara->is_active && $student->user->hasRole('bendahara')) {
            return redirect()->route('wali-kelas.students.index')->with('info', "Siswa {$student->nama} sudah berstatus sebagai Bendahara kelas.");
        }

        try {
            DB::transaction(function () use ($student, $kelas, $existingBendahara) {
                if ($existingBendahara) {
                    $existingBendahara->update([
                        'is_active' => true,
                        'id_siswa'  => $student->id,
                        'nama'      => $student->nama,
                        'nis'       => $student->nis,
                        'no_hp'     => $student->no_hp,
                    ]);
                } else {
                    Bendahara::create([
                        'user_id'    => $student->user_id,
                        'id_siswa'   => $student->id,
                        'kode_kelas' => $kelas->kode_kelas,
                        'nama'       => $student->nama,
                        'nis'        => $student->nis,
                        'no_hp'      => $student->no_hp,
                        'is_active'  => true,
                    ]);
                }

                $user = $student->user;
                $user->assignRole('bendahara');
                $user->role = 'bendahara';
                $user->save();
            });

            return redirect()->route('wali-kelas.students.index')
                ->with('success', "Siswa {$student->nama} berhasil ditunjuk sebagai Bendahara kelas {$kelas->nama_kelas}.");
        } catch (\Throwable $e) {
            Log::error('Gagal menunjuk bendahara: ' . $e->getMessage(), ['exception' => $e, 'student_id' => $id]);
            return redirect()->route('wali-kelas.students.index')->with('error', "Gagal menunjuk bendahara: " . $e->getMessage());
        }
    }

    /**
     * Revoke bendahara status from a student.
     */
    public function revokeBendahara(Request $request, $id)
    {
        $kelas = $this->getKelas();
        if (!$kelas) {
            abort(403, 'Akses ditolak. Anda belum ditugaskan mengampu kelas.');
        }

        $student = Siswa::with('user')->findOrFail($id);
        if ($student->kode_kelas !== $kelas->kode_kelas) {
            abort(403, 'Akses ditolak. Siswa bukan merupakan anggota kelas Anda.');
        }

        $bendahara = Bendahara::where('user_id', $student->user_id)
            ->where('kode_kelas', $kelas->kode_kelas)
            ->first();

        if (!$bendahara || !$bendahara->is_active) {
            return redirect()->route('wali-kelas.students.index')->with('error', "Siswa {$student->nama} saat ini tidak berstatus sebagai Bendahara aktif.");
        }

        try {
            DB::transaction(function () use ($student, $bendahara) {
                // Jika belum ada riwayat transaksi kas, hapus bersih record bendahara.
                // Jika sudah ada riwayat transaksi, nonaktifkan status agar audit mutasi kas tetap terjaga.
                if ($bendahara->transaksiKas()->count() === 0) {
                    $bendahara->delete();
                } else {
                    $bendahara->update(['is_active' => false]);
                }

                $user = $student->user;
                if ($user) {
                    $user->removeRole('bendahara');
                    if (!$user->hasRole('siswa')) {
                        $user->assignRole('siswa');
                    }
                    $user->role = 'siswa';
                    $user->save();
                }
            });

            return redirect()->route('wali-kelas.students.index')
                ->with('success', "Status Bendahara untuk siswa {$student->nama} berhasil dicabut.");
        } catch (\Throwable $e) {
            Log::error('Gagal mencabut bendahara: ' . $e->getMessage(), ['exception' => $e, 'student_id' => $id]);
            return redirect()->route('wali-kelas.students.index')->with('error', "Gagal mencabut status bendahara: " . $e->getMessage());
        }
    }
}

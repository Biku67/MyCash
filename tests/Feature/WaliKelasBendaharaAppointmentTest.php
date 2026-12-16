<?php

namespace Tests\Feature;

use App\Models\Bendahara;
use App\Models\Kategori;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Models\WaliKelas;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WaliKelasBendaharaAppointmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_wali_kelas_can_appoint_student_as_bendahara(): void
    {
        $waliUser = User::where('role', 'wali_kelas')->first();
        $kelas = $waliUser->waliKelas->kelas()->first();

        // Pick a student who is not currently a bendahara
        $student = Siswa::where('kode_kelas', $kelas->kode_kelas)
            ->whereDoesntHave('bendahara')
            ->first();

        $this->assertNotNull($student);
        $this->assertFalse($student->isBendahara());

        // Wali Kelas appoints student as Bendahara
        $response = $this->actingAs($waliUser)->post(route('wali-kelas.students.appointBendahara', $student->id));
        $response->assertRedirect(route('wali-kelas.students.index'));
        $response->assertSessionHas('success');

        // Check bendahara table
        $this->assertDatabaseHas('bendahara', [
            'id_siswa'   => $student->id,
            'user_id'    => $student->user_id,
            'kode_kelas' => $kelas->kode_kelas,
            'is_active'  => 1,
            'nama'       => $student->nama,
            'nis'        => $student->nis,
        ]);

        // Student's user account now has bendahara role
        $studentUser = $student->user->fresh();
        $this->assertTrue($studentUser->hasRole('bendahara'));

        // Refresh student model
        $student->refresh();
        $this->assertTrue($student->isBendahara());

        // Student can now access bendahara dashboard
        $dashboardResponse = $this->actingAs($studentUser)->get(route('bendahara.dashboard'));
        $dashboardResponse->assertStatus(200);
    }

    public function test_multiple_students_can_be_appointed_as_bendahara_in_same_class(): void
    {
        $waliUser = User::where('role', 'wali_kelas')->first();
        $kelas = $waliUser->waliKelas->kelas()->first();

        // Get two students in the same class
        $students = Siswa::where('kode_kelas', $kelas->kode_kelas)
            ->whereDoesntHave('bendahara')
            ->take(2)
            ->get();

        $this->assertCount(2, $students);

        // Appoint first student
        $this->actingAs($waliUser)->post(route('wali-kelas.students.appointBendahara', $students[0]->id))
            ->assertRedirect(route('wali-kelas.students.index'))
            ->assertSessionHas('success');

        // Appoint second student in same class
        $this->actingAs($waliUser)->post(route('wali-kelas.students.appointBendahara', $students[1]->id))
            ->assertRedirect(route('wali-kelas.students.index'))
            ->assertSessionHas('success');

        // Verify both are active bendaharas
        $activeBendaharas = Bendahara::where('kode_kelas', $kelas->kode_kelas)->active()->get();
        $this->assertGreaterThanOrEqual(2, $activeBendaharas->count());
        $this->assertTrue($students[0]->fresh()->isBendahara());
        $this->assertTrue($students[1]->fresh()->isBendahara());
    }

    public function test_cannot_appoint_already_active_bendahara(): void
    {
        $waliUser = User::where('role', 'wali_kelas')->first();
        $kelas = $waliUser->waliKelas->kelas()->first();

        $student = Siswa::where('kode_kelas', $kelas->kode_kelas)
            ->whereDoesntHave('bendahara')
            ->first();

        // Appoint first time
        $this->actingAs($waliUser)->post(route('wali-kelas.students.appointBendahara', $student->id));

        // Try to appoint second time
        $response = $this->actingAs($waliUser)->post(route('wali-kelas.students.appointBendahara', $student->id));
        $response->assertRedirect(route('wali-kelas.students.index'));
        $response->assertSessionHas('info');
    }

    public function test_wali_kelas_cannot_appoint_student_from_another_class(): void
    {
        $waliUser = User::where('role', 'wali_kelas')->first();

        // Create another class with another student
        $otherClass = Kelas::create([
            'kode_kelas'      => 'XI-IPA-9',
            'nama_kelas'      => 'XI IPA 9',
            'tipe_periode'    => 'bulanan',
            'nominal_standar' => 15000,
        ]);

        $otherUser = User::create([
            'name'      => 'Siswa Kelas Lain',
            'email'     => 'lain@siswa.app',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);
        $otherUser->assignRole('siswa');

        $otherStudent = Siswa::create([
            'user_id'    => $otherUser->id,
            'kode_kelas' => $otherClass->kode_kelas,
            'nama'       => 'Siswa Kelas Lain',
            'nis'        => '99001122',
        ]);

        // Attempt to appoint from unauthorized Wali Kelas
        $response = $this->actingAs($waliUser)->post(route('wali-kelas.students.appointBendahara', $otherStudent->id));
        $response->assertStatus(403);
    }

    public function test_wali_kelas_can_revoke_bendahara_without_transactions(): void
    {
        $waliUser = User::where('role', 'wali_kelas')->first();
        $kelas = $waliUser->waliKelas->kelas()->first();

        $student = Siswa::where('kode_kelas', $kelas->kode_kelas)
            ->whereDoesntHave('bendahara')
            ->first();

        // Appoint first
        $this->actingAs($waliUser)->post(route('wali-kelas.students.appointBendahara', $student->id));
        $this->assertTrue($student->fresh()->isBendahara());

        // Revoke bendahara status
        $revokeResponse = $this->actingAs($waliUser)->post(route('wali-kelas.students.revokeBendahara', $student->id));
        $revokeResponse->assertRedirect(route('wali-kelas.students.index'));
        $revokeResponse->assertSessionHas('success');

        // Since no transactions were made, bendahara row is deleted cleanly
        $this->assertDatabaseMissing('bendahara', [
            'id_siswa' => $student->id,
        ]);

        // User role is reset back to siswa
        $studentUser = $student->user->fresh();
        $this->assertFalse($studentUser->hasRole('bendahara'));
        $this->assertTrue($studentUser->hasRole('siswa'));
        $this->assertEquals('siswa', $studentUser->role);
    }

    public function test_revoking_bendahara_with_transactions_marks_inactive_for_audit_trail(): void
    {
        $waliUser = User::where('role', 'wali_kelas')->first();
        $kelas = $waliUser->waliKelas->kelas()->first();

        $student = Siswa::where('kode_kelas', $kelas->kode_kelas)
            ->whereDoesntHave('bendahara')
            ->first();

        // Appoint student
        $this->actingAs($waliUser)->post(route('wali-kelas.students.appointBendahara', $student->id));
        $bendahara = Bendahara::where('id_siswa', $student->id)->first();
        $this->assertNotNull($bendahara);

        // Record a transaction as this bendahara
        $kategori = Kategori::firstOrCreate(
            ['nama_kategori' => 'Iuran Wajib'],
            ['tipe' => 'pemasukan']
        );

        TransaksiKas::create([
            'kode_kelas'        => $kelas->kode_kelas,
            'id_bendahara'      => $bendahara->id,
            'id_kategori'       => $kategori->id,
            'jenis_transaksi'   => 'pemasukan',
            'total_nominal'     => 50000,
            'tanggal_transaksi' => now()->toDateString(),
            'keterangan'        => 'Iuran Kas',
        ]);

        // Now revoke bendahara status
        $revokeResponse = $this->actingAs($waliUser)->post(route('wali-kelas.students.revokeBendahara', $student->id));
        $revokeResponse->assertRedirect(route('wali-kelas.students.index'));
        $revokeResponse->assertSessionHas('success');

        // Bendahara record MUST still exist with is_active = false (preserving FK & audit trail)
        $this->assertDatabaseHas('bendahara', [
            'id'        => $bendahara->id,
            'is_active' => false,
        ]);

        // Role bendahara removed from user
        $studentUser = $student->user->fresh();
        $this->assertFalse($studentUser->hasRole('bendahara'));
        $this->assertFalse($student->fresh()->isBendahara());

        // Re-appointing same student should re-activate the existing record
        $reappointResponse = $this->actingAs($waliUser)->post(route('wali-kelas.students.appointBendahara', $student->id));
        $reappointResponse->assertRedirect(route('wali-kelas.students.index'));

        $this->assertDatabaseHas('bendahara', [
            'id'        => $bendahara->id,
            'is_active' => true,
        ]);
        $this->assertTrue($student->fresh()->isBendahara());
    }

    public function test_updating_student_profile_synchronizes_bendahara_record(): void
    {
        $waliUser = User::where('role', 'wali_kelas')->first();
        $kelas = $waliUser->waliKelas->kelas()->first();

        $student = Siswa::where('kode_kelas', $kelas->kode_kelas)
            ->whereDoesntHave('bendahara')
            ->first();

        // Appoint as bendahara
        $this->actingAs($waliUser)->post(route('wali-kelas.students.appointBendahara', $student->id));

        // Update student via Wali Kelas edit
        $updateData = [
            'name'  => 'Nama Baru Siswa Bendahara',
            'nis'   => '8877665544',
            'email' => 'namabaru@siswa.app',
            'phone' => '087711223344',
        ];

        $this->actingAs($waliUser)->put(route('wali-kelas.students.update', $student->id), $updateData)
            ->assertRedirect(route('wali-kelas.students.index'));

        // Check both siswa and bendahara tables are synced
        $this->assertDatabaseHas('siswa', [
            'id'    => $student->id,
            'nama'  => 'Nama Baru Siswa Bendahara',
            'nis'   => '8877665544',
            'no_hp' => '087711223344',
        ]);

        $this->assertDatabaseHas('bendahara', [
            'id_siswa' => $student->id,
            'nama'     => 'Nama Baru Siswa Bendahara',
            'nis'      => '8877665544',
            'no_hp'    => '087711223344',
        ]);
    }
}

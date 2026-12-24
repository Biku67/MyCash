<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileApiAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function loginAsSiswa(): string
    {
        $response = $this->postJson('/api/mobile/login', [
            'login' => 'budi@siswa.app',
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonStructure(['data' => ['token', 'token_type', 'user_id']]);

        return $response->json('data.token');
    }

    public function test_dashboard_and_history_require_authentication(): void
    {
        $this->getJson('/api/mobile/dashboard')->assertStatus(401);
        $this->getJson('/api/mobile/history')->assertStatus(401);
        $this->getJson('/api/mobile/dashboard?user_id=3&kode_kelas=XII-RPL-1')->assertStatus(401);
    }

    public function test_login_issues_token_that_grants_access(): void
    {
        $token = $this->loginAsSiswa();
        $headers = ['Authorization' => 'Bearer ' . $token];

        $this->withHeaders($headers)->getJson('/api/mobile/dashboard')
            ->assertOk()->assertJsonPath('status', 'success');
        $this->withHeaders($headers)->getJson('/api/mobile/history')
            ->assertOk()->assertJsonPath('status', 'success');
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer invalid-token'])
            ->getJson('/api/mobile/dashboard')
            ->assertStatus(401);
    }

    public function test_token_cannot_read_data_of_another_class_or_user(): void
    {
        Kelas::create([
            'kode_kelas' => 'XII-RPL-2',
            'nama_kelas' => 'XII RPL 2',
            'tipe_periode' => 'bulanan',
            'nominal_standar' => 20000,
        ]);

        $token = $this->loginAsSiswa();
        $headers = ['Authorization' => 'Bearer ' . $token];

        $this->withHeaders($headers)->getJson('/api/mobile/dashboard?kode_kelas=XII-RPL-2')
            ->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/mobile/history?kode_kelas=XII-RPL-2')
            ->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/mobile/dashboard?user_id=999')
            ->assertStatus(403);
    }

    public function test_admin_account_cannot_obtain_mobile_token(): void
    {
        $this->postJson('/api/mobile/login', [
            'login' => 'admin@mycash.app',
            'password' => 'password',
        ])->assertStatus(403)->assertJsonMissingPath('data.token');

        $admin = User::where('role', 'admin')->first();
        $this->assertNull($admin->mobile_api_token_hash);
    }
}

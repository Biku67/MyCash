<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionCategoryColumnTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_transaction_table_renders_kategori_header_and_data(): void
    {
        $bendaharaUser = User::where('role', 'bendahara')->first();
        $this->assertNotNull($bendaharaUser);
        $bendahara = $bendaharaUser->bendahara;
        $student = Siswa::where('kode_kelas', $bendahara->kode_kelas)->first();

        $this->actingAs($bendaharaUser)->post(route('bendahara.transactions.store'), [
            'type' => 'income',
            'amount' => 20000,
            'description' => 'Pembayaran Kas Detail Popup Test',
            'transaction_date' => now()->format('Y-m-d'),
            'category' => 'Uang Kas',
            'student_id' => $student?->id,
        ])->assertRedirect(route('bendahara.transactions.index'));

        // Check index page contains Kategori header and detail dialog
        $response = $this->actingAs($bendaharaUser)->get(route('bendahara.transactions.index'));
        $response->assertStatus(200);
        $response->assertSee('Kategori');
        $response->assertSee('transactionDetailDialog');

        // Check AJAX DataTables endpoint returns category_badge and populated detail_payload
        $ajaxResponse = $this->actingAs($bendaharaUser)->getJson(route('bendahara.transactions.index'), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
        $ajaxResponse->assertStatus(200);
        $ajaxResponse->assertJsonCount(1, 'data');
        $ajaxResponse->assertJsonStructure([
            'data' => [
                '*' => [
                    'category_badge',
                    'detail_payload' => [
                        'id',
                        'tanggal',
                        'jenis',
                        'jenis_label',
                        'kategori',
                        'keterangan',
                        'nominal_formatted',
                        'bendahara',
                        'allocations',
                        'edit_url',
                        'delete_url',
                    ],
                ],
            ],
        ]);
        $ajaxResponse->assertJsonPath('data.0.detail_payload.keterangan', 'Pembayaran Kas Detail Popup Test (Jan)');
        $ajaxResponse->assertJsonPath('data.0.detail_payload.nominal_formatted', 'Rp 20.000');
    }
}

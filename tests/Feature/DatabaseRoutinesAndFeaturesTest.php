<?php

namespace Tests\Feature;

use App\Exceptions\SaldoKasTidakCukupException;
use App\Exceptions\SiswaHasTransactionsException;
use App\Exceptions\TransaksiKasLockedException;
use App\Exceptions\UnauthorizedClassAccessException;
use App\Models\JenisTransaksi;
use App\Models\Kelas;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Models\WaliKelas;
use App\Models\Views\RekapKasKelas;
use App\Models\Views\RekapPembayaranSiswa;
use App\Models\Views\TransaksiKasLengkap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseRoutinesAndFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_exceptions_can_be_thrown_and_caught(): void
    {
        $this->expectException(SaldoKasTidakCukupException::class);
        $this->expectExceptionMessage('Saldo kas tidak mencukupi');

        throw new SaldoKasTidakCukupException();
    }

    public function test_transaksi_kas_locked_exception_can_be_thrown(): void
    {
        $this->expectException(TransaksiKasLockedException::class);
        $this->expectExceptionMessage('Transaksi ini telah terkunci');

        throw new TransaksiKasLockedException();
    }

    public function test_match_expression_helpers_work_correctly(): void
    {
        $this->assertEquals('Pemasukan Kas', JenisTransaksi::getLabel('pemasukan'));
        $this->assertEquals('Pengeluaran Kas', JenisTransaksi::getLabel('pengeluaran'));
        $this->assertEquals('Transaksi Kas', JenisTransaksi::getLabel('unknown'));

        $this->assertStringContainsString('emerald', JenisTransaksi::getBadgeClass('pemasukan'));
        $this->assertStringContainsString('rose', JenisTransaksi::getBadgeClass('pengeluaran'));

        $this->assertEquals('arrow_downward', JenisTransaksi::getIcon('pemasukan'));
        $this->assertEquals('arrow_upward', JenisTransaksi::getIcon('pengeluaran'));
    }

    public function test_database_views_can_be_queried(): void
    {
        $user = User::factory()->create();
        $wali = WaliKelas::create(['user_id' => $user->id, 'nama' => 'Pak Guru']);
        $kelas = Kelas::create([
            'kode_kelas' => 'TEST-01',
            'nama_kelas' => 'Kelas Test 01',
            'id_wali_kelas' => $wali->id,
            'nominal_standar' => 10000,
        ]);

        $viewData = DB::table('v_rekap_kas_kelas')->where('kode_kelas', 'TEST-01')->first();

        $this->assertNotNull($viewData);
        $this->assertEquals('TEST-01', $viewData->kode_kelas);
        $this->assertEquals(0, (float)$viewData->saldo_kas);

        // Test Eloquent View Model
        $modelView = RekapKasKelas::find('TEST-01');
        $this->assertNotNull($modelView);
        $this->assertEquals('Kelas Test 01', $modelView->nama_kelas);
    }

    public function test_additional_custom_exceptions_can_be_instantiated(): void
    {
        $ex1 = new SiswaHasTransactionsException();
        $this->assertStringContainsString('transaksi kas', $ex1->getMessage());

        $ex2 = new UnauthorizedClassAccessException();
        $this->assertStringContainsString('Akses ditolak', $ex2->getMessage());
    }

    public function test_form_requests_can_be_instantiated(): void
    {
        $req1 = new \App\Http\Requests\StoreKelasRequest();
        $this->assertArrayHasKey('nama_kelas', $req1->rules());

        $req2 = new \App\Http\Requests\StoreTransactionRequest();
        $this->assertArrayHasKey('amount', $req2->rules());

        $req3 = new \App\Http\Requests\StoreCategoryRequest();
        $this->assertArrayHasKey('nama_kategori', $req3->rules());
    }
}

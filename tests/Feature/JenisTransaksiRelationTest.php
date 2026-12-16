<?php

namespace Tests\Feature;

use App\Models\Bendahara;
use App\Models\JenisTransaksi;
use App\Models\Kategori;
use App\Models\Siswa;
use App\Models\TransaksiKas;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\JenisTransaksiSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JenisTransaksiRelationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_populates_jenis_transaksi_master_table_with_id_and_nama_only(): void
    {
        $this->seed(JenisTransaksiSeeder::class);

        $this->assertFalse(Schema::hasColumn('jenis_transaksi', 'kode'));
        $this->assertTrue(Schema::hasColumns('jenis_transaksi', ['id', 'nama']));

        $this->assertDatabaseHas('jenis_transaksi', [
            'nama' => 'Pemasukan',
        ]);

        $this->assertDatabaseHas('jenis_transaksi', [
            'nama' => 'Pengeluaran',
        ]);

        $this->assertEquals(2, JenisTransaksi::count());
    }

    public function test_seeded_categories_are_linked_to_jenis_transaksi(): void
    {
        $pemasukan = JenisTransaksi::where('nama', 'Pemasukan')->firstOrFail();
        $pengeluaran = JenisTransaksi::where('nama', 'Pengeluaran')->firstOrFail();

        $uangKas = Kategori::where('nama_kategori', 'Uang Kas')->firstOrFail();
        $this->assertEquals($pemasukan->id, $uangKas->id_jenis_transaksi);
        $this->assertEquals('Pemasukan', $uangKas->jenisTransaksi->nama);

        $pembelianAtk = Kategori::where('nama_kategori', 'Pembelian ATK')->firstOrFail();
        $this->assertEquals($pengeluaran->id, $pembelianAtk->id_jenis_transaksi);
        $this->assertEquals('Pengeluaran', $pembelianAtk->jenisTransaksi->nama);

        $this->assertTrue($pemasukan->kategori->contains($uangKas));
        $this->assertTrue($pengeluaran->kategori->contains($pembelianAtk));
    }

    public function test_bendahara_storing_and_updating_transaction_sets_id_jenis_transaksi(): void
    {
        $bendaharaUser = User::where('role', 'bendahara')->firstOrFail();
        $bendahara = $bendaharaUser->bendahara;
        $student = Siswa::where('kode_kelas', $bendahara->kode_kelas)->firstOrFail();

        $pemasukan = JenisTransaksi::where('nama', 'Pemasukan')->firstOrFail();
        $pengeluaran = JenisTransaksi::where('nama', 'Pengeluaran')->firstOrFail();

        // 1. Store Pemasukan
        $response = $this->actingAs($bendaharaUser)->post(route('bendahara.transactions.store'), [
            'type' => 'income',
            'amount' => 50000,
            'description' => 'Setoran Kas Relasi Test',
            'transaction_date' => now()->format('Y-m-d'),
            'category' => 'Uang Kas',
            'student_id' => $student->id,
        ]);

        $response->assertRedirect(route('bendahara.transactions.index'));

        $tx = TransaksiKas::where('kode_kelas', $bendahara->kode_kelas)->latest('id')->firstOrFail();
        $this->assertEquals($pemasukan->id, $tx->id_jenis_transaksi);
        $this->assertEquals('pemasukan', $tx->jenis_transaksi);
        $this->assertNotNull($tx->jenisTransaksi);
        $this->assertEquals('Pemasukan', $tx->jenisTransaksi->nama);

        // 2. Store another income so balance stays non-negative when we convert $tx to expense
        TransaksiKas::create([
            'kode_kelas' => $bendahara->kode_kelas,
            'id_bendahara' => $bendahara->id,
            'id_kategori' => $tx->id_kategori,
            'id_jenis_transaksi' => $pemasukan->id,
            'total_nominal' => 100000,
            'tanggal_transaksi' => now()->format('Y-m-d'),
            'keterangan' => 'Cadangan Saldo',
        ]);

        // 3. Update $tx to Pengeluaran
        $updateResp = $this->actingAs($bendaharaUser)->put(route('bendahara.transactions.update', $tx->id), [
            'type' => 'expense',
            'amount' => 25000,
            'description' => 'Beli Kapur & Spidol',
            'transaction_date' => now()->format('Y-m-d'),
            'category' => 'Pembelian ATK',
            'reason' => 'Koreksi jenis transaksi',
        ]);

        $updateResp->assertRedirect(route('bendahara.transactions.index'));

        $tx->refresh();
        $this->assertEquals($pengeluaran->id, $tx->id_jenis_transaksi);
        $this->assertEquals('pengeluaran', $tx->jenis_transaksi);
        $this->assertEquals('Pengeluaran', $tx->jenisTransaksi->nama);
    }

    public function test_backward_compatibility_and_scopes_on_transaksi_kas(): void
    {
        $bendahara = Bendahara::firstOrFail();
        $kategoriIn = Kategori::where('nama_kategori', 'Uang Kas')->firstOrFail();
        $kategoriOut = Kategori::where('nama_kategori', 'Pembelian ATK')->firstOrFail();
        $pemasukan = JenisTransaksi::where('nama', 'Pemasukan')->firstOrFail();
        $pengeluaran = JenisTransaksi::where('nama', 'Pengeluaran')->firstOrFail();

        // Create using legacy 'jenis_transaksi' string only -> auto-fills id_jenis_transaksi
        $txLegacy = TransaksiKas::create([
            'kode_kelas' => $bendahara->kode_kelas,
            'id_bendahara' => $bendahara->id,
            'id_kategori' => $kategoriIn->id,
            'jenis_transaksi' => 'pemasukan',
            'total_nominal' => 40000,
            'tanggal_transaksi' => now()->format('Y-m-d'),
            'keterangan' => 'Transaksi Legacy String',
        ]);

        $this->assertEquals($pemasukan->id, $txLegacy->id_jenis_transaksi);
        $this->assertEquals('pemasukan', $txLegacy->jenis_transaksi);

        // Create using new 'id_jenis_transaksi' FK only -> auto-fills jenis_transaksi string
        $txRelational = TransaksiKas::create([
            'kode_kelas' => $bendahara->kode_kelas,
            'id_bendahara' => $bendahara->id,
            'id_kategori' => $kategoriOut->id,
            'id_jenis_transaksi' => $pengeluaran->id,
            'total_nominal' => 15000,
            'tanggal_transaksi' => now()->format('Y-m-d'),
            'keterangan' => 'Transaksi Relational FK',
        ]);

        $this->assertEquals('pengeluaran', $txRelational->jenis_transaksi);
        $this->assertEquals($pengeluaran->id, $txRelational->id_jenis_transaksi);

        // Verify scopes
        $this->assertTrue(TransaksiKas::pemasukan()->pluck('id')->contains($txLegacy->id));
        $this->assertFalse(TransaksiKas::pemasukan()->pluck('id')->contains($txRelational->id));
        $this->assertTrue(TransaksiKas::pengeluaran()->pluck('id')->contains($txRelational->id));
    }

    public function test_foreign_key_restrict_prevents_deleting_used_jenis_transaksi(): void
    {
        $pemasukan = JenisTransaksi::where('nama', 'Pemasukan')->firstOrFail();

        $this->expectException(QueryException::class);
        $pemasukan->delete();
    }
}

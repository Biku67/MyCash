<?php

namespace Tests\Feature;

use App\Models\Bendahara;
use App\Models\JenisTransaksi;
use App\Models\Kategori;
use App\Models\Kelas;
use App\Models\TransaksiKas;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BendaharaCategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $bendaharaUser;
    protected $bendahara;
    protected $kelas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->bendaharaUser = User::where('role', 'bendahara')->first();
        $this->bendahara = $this->bendaharaUser->bendahara;
        $this->kelas = Kelas::where('kode_kelas', $this->bendahara->kode_kelas)->first();
    }

    public function test_bendahara_can_view_category_list_and_ajax_datatables(): void
    {
        // 1. Tampilan Biasa (HTML)
        $response = $this->actingAs($this->bendaharaUser)->get(route('bendahara.categories.index'));
        $response->assertStatus(200);
        $response->assertSee('Kategori Kas Kelas');
        $response->assertSee('categoriesTable');

        // 2. Tampilan AJAX Yajra DataTables
        $ajaxResponse = $this->actingAs($this->bendaharaUser)->get(route('bendahara.categories.index'), [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
        ]);
        $ajaxResponse->assertStatus(200);
        $ajaxResponse->assertJsonStructure(['data', 'recordsTotal', 'recordsFiltered']);
    }

    public function test_bendahara_can_create_custom_category(): void
    {
        $data = [
            'nama_kategori' => 'Kas Perlengkapan Mading',
            'tipe'          => 'pengeluaran',
        ];

        $response = $this->actingAs($this->bendaharaUser)->post(route('bendahara.categories.store'), $data);
        $response->assertRedirect(route('bendahara.categories.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('kategori', [
            'nama_kategori' => 'Kas Perlengkapan Mading',
            'tipe'          => 'pengeluaran',
            'kode_kelas'    => $this->kelas->kode_kelas,
        ]);

        $category = Kategori::where('nama_kategori', 'Kas Perlengkapan Mading')->first();
        $this->assertNotNull($category->id_jenis_transaksi);
        $this->assertTrue($category->isCustom());
    }

    public function test_custom_category_appears_in_transaction_create_options(): void
    {
        // Buat kategori kustom
        Kategori::create([
            'nama_kategori' => 'Iuran Turnamen Futsal',
            'tipe'          => 'pemasukan',
            'kode_kelas'    => $this->kelas->kode_kelas,
        ]);

        $response = $this->actingAs($this->bendaharaUser)->get(route('bendahara.transactions.create'));
        $response->assertStatus(200);
        $response->assertSee('Iuran Turnamen Futsal');
    }

    public function test_custom_category_is_isolated_to_its_class(): void
    {
        // Create another class
        $otherKelas = Kelas::create([
            'kode_kelas'      => 'X-AKL-1',
            'nama_kelas'      => 'X AKL 1',
            'tipe_periode'    => 'bulanan',
            'nominal_standar' => 10000,
        ]);

        // Category created for this->kelas
        Kategori::create([
            'nama_kategori' => 'Kas Khusus RPL',
            'tipe'          => 'pemasukan',
            'kode_kelas'    => $this->kelas->kode_kelas,
        ]);

        // Verify scopeForClass isolates it
        $otherClassCategories = Kategori::forClass($otherKelas->kode_kelas)->pluck('nama_kategori');
        $this->assertFalse($otherClassCategories->contains('Kas Khusus RPL'));

        $thisClassCategories = Kategori::forClass($this->kelas->kode_kelas)->pluck('nama_kategori');
        $this->assertTrue($thisClassCategories->contains('Kas Khusus RPL'));
    }

    public function test_bendahara_cannot_edit_or_delete_system_category(): void
    {
        $systemCategory = Kategori::whereNull('kode_kelas')->first();
        $this->assertNotNull($systemCategory);

        // Attempt edit system category
        $editResponse = $this->actingAs($this->bendaharaUser)->put(route('bendahara.categories.update', $systemCategory->id), [
            'nama_kategori' => 'Ubah Nama Sistem',
            'tipe'          => 'pemasukan',
        ]);
        $editResponse->assertRedirect(route('bendahara.categories.index'));
        $editResponse->assertSessionHas('error');

        // Attempt delete system category
        $deleteResponse = $this->actingAs($this->bendaharaUser)->delete(route('bendahara.categories.destroy', $systemCategory->id));
        $deleteResponse->assertRedirect(route('bendahara.categories.index'));
        $deleteResponse->assertSessionHas('error');

        $this->assertDatabaseHas('kategori', ['id' => $systemCategory->id]);
    }

    public function test_bendahara_can_update_custom_category(): void
    {
        $category = Kategori::create([
            'nama_kategori' => 'Kas Wisata Awal',
            'tipe'          => 'pemasukan',
            'kode_kelas'    => $this->kelas->kode_kelas,
        ]);

        $response = $this->actingAs($this->bendaharaUser)->put(route('bendahara.categories.update', $category->id), [
            'nama_kategori' => 'Kas Wisata Akhir Tahun',
            'tipe'          => 'pemasukan',
        ]);

        $response->assertRedirect(route('bendahara.categories.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('kategori', [
            'id'            => $category->id,
            'nama_kategori' => 'Kas Wisata Akhir Tahun',
        ]);
    }

    public function test_bendahara_cannot_change_category_type_if_it_has_transactions(): void
    {
        $category = Kategori::create([
            'nama_kategori' => 'Biaya Dekorasi Kelas',
            'tipe'          => 'pengeluaran',
            'kode_kelas'    => $this->kelas->kode_kelas,
        ]);

        // Record a transaction using this category
        TransaksiKas::create([
            'kode_kelas'        => $this->kelas->kode_kelas,
            'id_bendahara'      => $this->bendahara->id,
            'id_kategori'       => $category->id,
            'jenis_transaksi'   => 'pengeluaran',
            'total_nominal'     => 45000,
            'tanggal_transaksi' => now()->toDateString(),
            'keterangan'        => 'Beli pita dan balon',
        ]);

        // Try to change type from pengeluaran to pemasukan
        $response = $this->actingAs($this->bendaharaUser)->put(route('bendahara.categories.update', $category->id), [
            'nama_kategori' => 'Biaya Dekorasi Kelas',
            'tipe'          => 'pemasukan',
        ]);

        $response->assertRedirect(route('bendahara.categories.index'));
        $response->assertSessionHas('error');

        // Verify type remains pengeluaran
        $this->assertEquals('pengeluaran', $category->fresh()->tipe);
    }

    public function test_bendahara_cannot_delete_category_with_transactions(): void
    {
        $category = Kategori::create([
            'nama_kategori' => 'Fotokopi Modul',
            'tipe'          => 'pengeluaran',
            'kode_kelas'    => $this->kelas->kode_kelas,
        ]);

        TransaksiKas::create([
            'kode_kelas'        => $this->kelas->kode_kelas,
            'id_bendahara'      => $this->bendahara->id,
            'id_kategori'       => $category->id,
            'jenis_transaksi'   => 'pengeluaran',
            'total_nominal'     => 15000,
            'tanggal_transaksi' => now()->toDateString(),
            'keterangan'        => 'Modul Kimia',
        ]);

        $response = $this->actingAs($this->bendaharaUser)->delete(route('bendahara.categories.destroy', $category->id));
        $response->assertRedirect(route('bendahara.categories.index'));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('kategori', ['id' => $category->id]);
    }

    public function test_bendahara_can_delete_unused_custom_category(): void
    {
        $category = Kategori::create([
            'nama_kategori' => 'Kategori Salah Buat',
            'tipe'          => 'pengeluaran',
            'kode_kelas'    => $this->kelas->kode_kelas,
        ]);

        $response = $this->actingAs($this->bendaharaUser)->delete(route('bendahara.categories.destroy', $category->id));
        $response->assertRedirect(route('bendahara.categories.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('kategori', ['id' => $category->id]);
    }
}


<?php

namespace Tests\Feature;

use App\Models\Bendahara;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaliKelas;
use App\Services\KasTransactionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportVersionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_bendahara_can_export_both_report_versions_excel_and_pdf(): void
    {
        $bendaharaUser = User::where('role', 'bendahara')->first();
        $this->assertNotNull($bendaharaUser);

        // 1. Versi 1: Keseluruhan Transaksi - Excel
        $responseExcelTx = $this->actingAs($bendaharaUser)->get(route('bendahara.report.exportExcel'));
        $responseExcelTx->assertOk();
        $this->assertTrue(
            str_contains($responseExcelTx->headers->get('content-disposition', ''), '.xlsx')
        );

        // 2. Versi 1: Keseluruhan Transaksi - PDF
        $responsePdfTx = $this->actingAs($bendaharaUser)->get(route('bendahara.report.exportPdf'));
        $responsePdfTx->assertOk();
        $this->assertEquals('application/pdf', $responsePdfTx->headers->get('content-type'));

        // 3. Versi 2: Rekap Kas Setiap Siswa - Excel
        $responseExcelStudent = $this->actingAs($bendaharaUser)->get(route('bendahara.report.exportStudentExcel'));
        $responseExcelStudent->assertOk();
        $this->assertTrue(
            str_contains($responseExcelStudent->headers->get('content-disposition', ''), '.xlsx')
        );

        // 4. Versi 2: Rekap Kas Setiap Siswa - PDF
        $responsePdfStudent = $this->actingAs($bendaharaUser)->get(route('bendahara.report.exportStudentPdf'));
        $responsePdfStudent->assertOk();
        $this->assertEquals('application/pdf', $responsePdfStudent->headers->get('content-type'));
    }

    public function test_wali_kelas_can_export_both_report_versions_excel_and_pdf(): void
    {
        $waliKelasUser = User::where('role', 'wali_kelas')->first();
        $this->assertNotNull($waliKelasUser);

        $waliKelas = $waliKelasUser->waliKelas;
        $kelas = $waliKelas->kelas()->first();
        $this->assertNotNull($kelas);

        // 1. Versi 1: Keseluruhan Transaksi - Excel
        $responseExcelTx = $this->actingAs($waliKelasUser)->get(route('wali-kelas.report.exportExcel', ['kode_kelas' => $kelas->kode_kelas]));
        $responseExcelTx->assertOk();
        $this->assertTrue(
            str_contains($responseExcelTx->headers->get('content-disposition', ''), '.xlsx')
        );

        // 2. Versi 1: Keseluruhan Transaksi - PDF
        $responsePdfTx = $this->actingAs($waliKelasUser)->get(route('wali-kelas.report.exportPdf', ['kode_kelas' => $kelas->kode_kelas]));
        $responsePdfTx->assertOk();
        $this->assertEquals('application/pdf', $responsePdfTx->headers->get('content-type'));

        // 3. Versi 2: Rekap Kas Setiap Siswa - Excel
        $responseExcelStudent = $this->actingAs($waliKelasUser)->get(route('wali-kelas.report.exportStudentExcel', ['kode_kelas' => $kelas->kode_kelas]));
        $responseExcelStudent->assertOk();
        $this->assertTrue(
            str_contains($responseExcelStudent->headers->get('content-disposition', ''), '.xlsx')
        );

        // 4. Versi 2: Rekap Kas Setiap Siswa - PDF
        $responsePdfStudent = $this->actingAs($waliKelasUser)->get(route('wali-kelas.report.exportStudentPdf', ['kode_kelas' => $kelas->kode_kelas]));
        $responsePdfStudent->assertOk();
        $this->assertEquals('application/pdf', $responsePdfStudent->headers->get('content-type'));
    }

    public function test_service_returns_correct_student_kas_matrix_structure(): void
    {
        $kelas = Kelas::first();
        $this->assertNotNull($kelas);

        $service = app(KasTransactionService::class);
        $matrix = $service->getStudentKasMatrix($kelas->kode_kelas);

        $this->assertArrayHasKey('kelas', $matrix);
        $this->assertArrayHasKey('periods', $matrix);
        $this->assertArrayHasKey('feePeriodType', $matrix);
        $this->assertArrayHasKey('feeAmount', $matrix);
        $this->assertArrayHasKey('students', $matrix);
        $this->assertArrayHasKey('summary', $matrix);

        $this->assertNotEmpty($matrix['periods']);
        $this->assertArrayHasKey('total_siswa', $matrix['summary']);
        $this->assertArrayHasKey('total_terkumpul', $matrix['summary']);
        $this->assertArrayHasKey('total_tunggakan', $matrix['summary']);
        $this->assertArrayHasKey('kepatuhan_persen', $matrix['summary']);

        if ($matrix['students']->isNotEmpty()) {
            $student = $matrix['students']->first();
            $this->assertNotNull($student->nama);
            $this->assertArrayHasKey('period_statuses', $student->toArray());
        }
    }
}

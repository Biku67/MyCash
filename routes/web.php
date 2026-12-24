<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Fallback penyaji aset statis
|--------------------------------------------------------------------------
| Dipakai saat document root hosting (public_html) terpisah dari folder
| base_path('public'), sehingga aset di public/build, public/assets, dan
| public/vendor tidak ikut tersalin. Dengan ini aset tetap termuat tanpa perlu
| akses terminal: request jatuh ke Laravel lalu file diambil dari base_path.
|
| Menyalin aset ke public_html tetap lebih cepat (dilayani web server langsung),
| tapi tidak lagi wajib.
*/
$servePublicFile = function (string $relativePath, bool $immutable = false) {
    $relativePath = str_replace('\\', '/', ltrim($relativePath, '/'));
    if ($relativePath === '' || str_contains($relativePath, '..') || str_contains($relativePath, "\0")) {
        abort(404);
    }

    $publicRoot = realpath(base_path('public'));
    $fullPath = realpath(base_path('public') . '/' . $relativePath);

    if ($publicRoot === false || $fullPath === false || !is_file($fullPath) || !str_starts_with($fullPath, $publicRoot)) {
        abort(404);
    }

    $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    $fallbackMimes = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'ico' => 'image/x-icon',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'woff2' => 'font/woff2',
        'webmanifest' => 'application/manifest+json',
    ];
    $mime = $fallbackMimes[$extension] ?? (mime_content_type($fullPath) ?: 'application/octet-stream');

    $response = response()->file($fullPath, [
        'Content-Type' => $mime,
        'Cache-Control' => $immutable
            ? 'public, max-age=31536000, immutable'
            : 'public, max-age=604800',
    ])->setAutoLastModified()->setAutoEtag();
    $response->isNotModified(request());

    return $response;
};

Route::get('/assets/{path}', fn (string $path) => $servePublicFile('assets/' . $path))
    ->where('path', '.*');
Route::get('/build/assets/{path}', fn (string $path) => $servePublicFile('build/assets/' . $path, true))
    ->where('path', '.*');
Route::get('/vendor/{path}', fn (string $path) => $servePublicFile('vendor/' . $path))
    ->where('path', '.*');
Route::get('/favicon.ico', fn () => $servePublicFile('favicon.ico'));
Route::get('/robots.txt', fn () => $servePublicFile('robots.txt'));

Route::get('/dashboard', function () {
    $user = auth()->user();
    if ($user->hasRole('admin')) {
        return redirect()->route('admin.dashboard');
    } elseif ($user->hasRole('bendahara')) {
        return redirect()->route('bendahara.dashboard');
    } elseif ($user->hasRole('wali_kelas')) {
        return redirect()->route('wali-kelas.dashboard');
    } elseif ($user->hasRole('siswa')) {
        return redirect()->route('siswa.dashboard');
    }
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:bendahara'])->group(function () {
    // Dashboard Bendahara
    Route::get('/bendahara/dashboard', [App\Http\Controllers\Bendahara\DashboardController::class, 'index'])->name('bendahara.dashboard');

    // ─── Checklist Kas & Presensi Siswa (Bendahara)
    Route::get('/bendahara/students', [App\Http\Controllers\Bendahara\StudentController::class, 'index'])->name('bendahara.students.index');
    Route::post('/bendahara/students/fee-settings', [App\Http\Controllers\Bendahara\StudentController::class, 'updateFeeSettings'])->name('bendahara.students.updateFeeSettings');
    Route::post('/bendahara/students/reset-matrix', [App\Http\Controllers\Bendahara\StudentController::class, 'resetMatrix'])->name('bendahara.students.resetMatrix');
    Route::post('/bendahara/students/toggle-absensi', [App\Http\Controllers\Bendahara\StudentController::class, 'toggleAbsensi'])->name('bendahara.students.toggleAbsensi');
    Route::get('/bendahara/students/export', [App\Http\Controllers\Bendahara\StudentController::class, 'exportExcel'])->name('bendahara.students.export');
    Route::get('/bendahara/students/export-pdf', [App\Http\Controllers\Bendahara\StudentController::class, 'exportPdf'])->name('bendahara.students.exportPdf');

    // ─── Transactions Management
    Route::get('/bendahara/transactions/export', [App\Http\Controllers\Bendahara\TransactionController::class, 'exportExcel'])->name('bendahara.transactions.export');
    Route::get('/bendahara/transactions/export-pdf', [App\Http\Controllers\Bendahara\TransactionController::class, 'exportPdf'])->name('bendahara.transactions.exportPdf');
    Route::get('/bendahara/transactions/logs', [App\Http\Controllers\Bendahara\TransactionController::class, 'logs'])->name('bendahara.transactions.logs');
    Route::get('/bendahara/transactions', [App\Http\Controllers\Bendahara\TransactionController::class, 'index'])->name('bendahara.transactions.index');
    Route::get('/bendahara/transactions/create', [App\Http\Controllers\Bendahara\TransactionController::class, 'create'])->name('bendahara.transactions.create');
    Route::post('/bendahara/transactions', [App\Http\Controllers\Bendahara\TransactionController::class, 'store'])->name('bendahara.transactions.store');
    Route::get('/bendahara/transactions/{id}/edit', [App\Http\Controllers\Bendahara\TransactionController::class, 'edit'])->name('bendahara.transactions.edit');
    Route::put('/bendahara/transactions/{id}', [App\Http\Controllers\Bendahara\TransactionController::class, 'update'])->name('bendahara.transactions.update');
    Route::delete('/bendahara/transactions/{id}', [App\Http\Controllers\Bendahara\TransactionController::class, 'destroy'])->name('bendahara.transactions.destroy');

    // ─── Financial Reports (Bendahara)
    Route::get('/bendahara/report', [App\Http\Controllers\Bendahara\ReportController::class, 'index'])->name('bendahara.report.index');
    Route::get('/bendahara/report/export-excel', [App\Http\Controllers\Bendahara\ReportController::class, 'exportExcel'])->name('bendahara.report.exportExcel');
    Route::get('/bendahara/report/export-pdf', [App\Http\Controllers\Bendahara\ReportController::class, 'exportPdf'])->name('bendahara.report.exportPdf');
    Route::get('/bendahara/report/export-student-excel', [App\Http\Controllers\Bendahara\ReportController::class, 'exportStudentExcel'])->name('bendahara.report.exportStudentExcel');
    Route::get('/bendahara/report/export-student-pdf', [App\Http\Controllers\Bendahara\ReportController::class, 'exportStudentPdf'])->name('bendahara.report.exportStudentPdf');

    // ─── Announcements (Bendahara)
    Route::get('/bendahara/announcements', [App\Http\Controllers\Bendahara\AnnouncementController::class, 'index'])->name('bendahara.announcements.index');
    Route::get('/bendahara/announcements/create', [App\Http\Controllers\Bendahara\AnnouncementController::class, 'create'])->name('bendahara.announcements.create');
    Route::post('/bendahara/announcements', [App\Http\Controllers\Bendahara\AnnouncementController::class, 'store'])->name('bendahara.announcements.store');
    Route::get('/bendahara/announcements/{id}', [App\Http\Controllers\Bendahara\AnnouncementController::class, 'show'])->name('bendahara.announcements.show');
    Route::get('/bendahara/announcements/{id}/edit', [App\Http\Controllers\Bendahara\AnnouncementController::class, 'edit'])->name('bendahara.announcements.edit');
    Route::put('/bendahara/announcements/{id}', [App\Http\Controllers\Bendahara\AnnouncementController::class, 'update'])->name('bendahara.announcements.update');
    Route::delete('/bendahara/announcements/{id}', [App\Http\Controllers\Bendahara\AnnouncementController::class, 'destroy'])->name('bendahara.announcements.destroy');

    // ─── Kategori Kas (Bendahara)
    Route::get('/bendahara/categories', [App\Http\Controllers\Bendahara\CategoryController::class, 'index'])->name('bendahara.categories.index');
    Route::post('/bendahara/categories', [App\Http\Controllers\Bendahara\CategoryController::class, 'store'])->name('bendahara.categories.store');
    Route::put('/bendahara/categories/{id}', [App\Http\Controllers\Bendahara\CategoryController::class, 'update'])->name('bendahara.categories.update');
    Route::delete('/bendahara/categories/{id}', [App\Http\Controllers\Bendahara\CategoryController::class, 'destroy'])->name('bendahara.categories.destroy');
});

// ─── Super Admin (Kelola Bendahara, Kelas, Wali Kelas)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    // Kelola Bendahara
    Route::get('/bendahara/export', [App\Http\Controllers\Admin\BendaharaController::class, 'exportExcel'])->name('bendahara.export');
    Route::get('/bendahara/export-pdf', [App\Http\Controllers\Admin\BendaharaController::class, 'exportPdf'])->name('bendahara.exportPdf');
    Route::get('/bendahara', [App\Http\Controllers\Admin\BendaharaController::class, 'index'])->name('bendahara.index');
    Route::get('/bendahara/create', [App\Http\Controllers\Admin\BendaharaController::class, 'create'])->name('bendahara.create');
    Route::post('/bendahara', [App\Http\Controllers\Admin\BendaharaController::class, 'store'])->name('bendahara.store');
    Route::get('/bendahara/{id}/edit', [App\Http\Controllers\Admin\BendaharaController::class, 'edit'])->name('bendahara.edit');
    Route::put('/bendahara/{id}', [App\Http\Controllers\Admin\BendaharaController::class, 'update'])->name('bendahara.update');
    Route::delete('/bendahara/{id}', [App\Http\Controllers\Admin\BendaharaController::class, 'destroy'])->name('bendahara.destroy');

    // Kelola Kelas
    Route::get('/kelas', [App\Http\Controllers\Admin\KelasController::class, 'index'])->name('kelas.index');
    Route::get('/kelas/create', [App\Http\Controllers\Admin\KelasController::class, 'create'])->name('kelas.create');
    Route::post('/kelas', [App\Http\Controllers\Admin\KelasController::class, 'store'])->name('kelas.store');
    Route::get('/kelas/{id}/edit', [App\Http\Controllers\Admin\KelasController::class, 'edit'])->name('kelas.edit');
    Route::put('/kelas/{id}', [App\Http\Controllers\Admin\KelasController::class, 'update'])->name('kelas.update');
    Route::delete('/kelas/{id}', [App\Http\Controllers\Admin\KelasController::class, 'destroy'])->name('kelas.destroy');

    // Kelola Wali Kelas
    Route::get('/wali-kelas', [App\Http\Controllers\Admin\WaliKelasController::class, 'index'])->name('wali-kelas.index');
    Route::get('/wali-kelas/create', [App\Http\Controllers\Admin\WaliKelasController::class, 'create'])->name('wali-kelas.create');
    Route::post('/wali-kelas', [App\Http\Controllers\Admin\WaliKelasController::class, 'store'])->name('wali-kelas.store');
    Route::get('/wali-kelas/{id}/edit', [App\Http\Controllers\Admin\WaliKelasController::class, 'edit'])->name('wali-kelas.edit');
    Route::put('/wali-kelas/{id}', [App\Http\Controllers\Admin\WaliKelasController::class, 'update'])->name('wali-kelas.update');
    Route::delete('/wali-kelas/{id}', [App\Http\Controllers\Admin\WaliKelasController::class, 'destroy'])->name('wali-kelas.destroy');
});

// ─── Wali Kelas (Dashboard & Kelola Siswa Binaan)
Route::middleware(['auth', 'role:wali_kelas'])->prefix('wali-kelas')->name('wali-kelas.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\WaliKelas\DashboardController::class, 'index'])->name('dashboard');

    // Data & Pendaftaran Siswa Binaan
    Route::get('/students', [App\Http\Controllers\WaliKelas\StudentController::class, 'index'])->name('students.index');
    Route::get('/students/create', [App\Http\Controllers\WaliKelas\StudentController::class, 'create'])->name('students.create');
    Route::post('/students', [App\Http\Controllers\WaliKelas\StudentController::class, 'store'])->name('students.store');
    Route::get('/students/{id}/edit', [App\Http\Controllers\WaliKelas\StudentController::class, 'edit'])->name('students.edit');
    Route::put('/students/{id}', [App\Http\Controllers\WaliKelas\StudentController::class, 'update'])->name('students.update');
    Route::delete('/students/{id}', [App\Http\Controllers\WaliKelas\StudentController::class, 'destroy'])->name('students.destroy');
    Route::post('/students/{id}/reset-password', [App\Http\Controllers\WaliKelas\StudentController::class, 'resetPassword'])->name('students.resetPassword');
    Route::post('/students/{id}/appoint-bendahara', [App\Http\Controllers\WaliKelas\StudentController::class, 'appointBendahara'])->name('students.appointBendahara');
    Route::post('/students/{id}/revoke-bendahara', [App\Http\Controllers\WaliKelas\StudentController::class, 'revokeBendahara'])->name('students.revokeBendahara');

    // Laporan & Checklist Keuangan Kas (Wali Kelas)
    Route::get('/checklist', [App\Http\Controllers\WaliKelas\ChecklistController::class, 'index'])->name('checklist.index');
    Route::get('/report', [App\Http\Controllers\WaliKelas\ReportController::class, 'index'])->name('report.index');
    Route::get('/report/export-excel', [App\Http\Controllers\WaliKelas\ReportController::class, 'exportExcel'])->name('report.exportExcel');
    Route::get('/report/export-pdf', [App\Http\Controllers\WaliKelas\ReportController::class, 'exportPdf'])->name('report.exportPdf');
    Route::get('/report/export-student-excel', [App\Http\Controllers\WaliKelas\ReportController::class, 'exportStudentExcel'])->name('report.exportStudentExcel');
    Route::get('/report/export-student-pdf', [App\Http\Controllers\WaliKelas\ReportController::class, 'exportStudentPdf'])->name('report.exportStudentPdf');
});

// ─── Siswa (Dashboard & Riwayat Pembayaran Checklist Kas)
Route::middleware(['auth', 'role:siswa'])->prefix('siswa')->name('siswa.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Siswa\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/history', [App\Http\Controllers\Siswa\HistoryController::class, 'index'])->name('history.index');
    Route::get('/notifications', [App\Http\Controllers\Siswa\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/check-unread', [App\Http\Controllers\Siswa\NotificationController::class, 'checkUnread'])->name('notifications.checkUnread');
    Route::get('/notifications/{id}', [App\Http\Controllers\Siswa\NotificationController::class, 'show'])->name('notifications.show');
    Route::post('/notifications/mark-all-as-read', [App\Http\Controllers\Siswa\NotificationController::class, 'markAllAsRead'])->name('notifications.markAllAsRead');
});

require __DIR__.'/auth.php';

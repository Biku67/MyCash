<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Bersihkan duplikat bendahara berdasarkan NIS (pertahankan baris paling awal) jika belum memiliki transaksi
        $duplicateNisList = DB::table('bendahara')
            ->select('nis')
            ->whereNotNull('nis')
            ->where('nis', '!=', '')
            ->groupBy('nis')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('nis');

        foreach ($duplicateNisList as $nis) {
            $records = DB::table('bendahara')
                ->where('nis', $nis)
                ->orderBy('id', 'asc')
                ->get();

            // Skip record pertama, hapus sisanya yang duplikat
            foreach ($records->slice(1) as $dup) {
                $hasTx = DB::table('transaksi_kas')->where('id_bendahara', $dup->id)->exists();
                if (!$hasTx) {
                    DB::table('bendahara')->where('id', $dup->id)->delete();
                    if ($dup->user_id) {
                        DB::table('users')->where('id', $dup->user_id)->delete();
                    }
                } else {
                    DB::table('bendahara')->where('id', $dup->id)->update([
                        'nis' => $dup->nis . '-DUP-' . $dup->id,
                    ]);
                }
            }
        }

        Schema::table('bendahara', function (Blueprint $table) {
            $table->unique('nis', 'bendahara_nis_unique');
        });

        Schema::table('siswa', function (Blueprint $table) {
            $table->unique('nis', 'siswa_nis_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->dropUnique('siswa_nis_unique');
        });

        Schema::table('bendahara', function (Blueprint $table) {
            $table->dropUnique('bendahara_nis_unique');
        });
    }
};


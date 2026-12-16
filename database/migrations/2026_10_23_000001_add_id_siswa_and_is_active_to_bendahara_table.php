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
        Schema::table('bendahara', function (Blueprint $table) {
            $table->foreignId('id_siswa')->nullable()->after('user_id')->constrained('siswa')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('no_hp');
        });

        // Hubungkan id_siswa untuk bendahara yang sudah ada jika NIS atau user_id cocok dengan siswa
        $bendaharas = DB::table('bendahara')->get();
        foreach ($bendaharas as $b) {
            $siswa = DB::table('siswa')
                ->where('user_id', $b->user_id)
                ->orWhere(function ($q) use ($b) {
                    if (!empty($b->nis)) {
                        $q->where('nis', $b->nis);
                    }
                })
                ->first();

            if ($siswa) {
                DB::table('bendahara')->where('id', $b->id)->update([
                    'id_siswa' => $siswa->id,
                    'is_active' => true,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bendahara', function (Blueprint $table) {
            $table->dropForeign(['id_siswa']);
            $table->dropColumn(['id_siswa', 'is_active']);
        });
    }
};


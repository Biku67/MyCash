<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Token API mobile disimpan dalam bentuk hash SHA-256 agar kebocoran database
     * tidak langsung memberikan akses ke seluruh endpoint laporan kas.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('mobile_api_token_hash', 64)->nullable()->unique()->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['mobile_api_token_hash']);
            $table->dropColumn('mobile_api_token_hash');
        });
    }
};

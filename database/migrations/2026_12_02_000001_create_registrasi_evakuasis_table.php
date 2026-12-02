<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('registrasi_evakuasis')) {
            Schema::create('registrasi_evakuasis', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('posko_tes_id')->index();
                $t->string('nama_tes', 120);
                $t->unsignedBigInteger('titik_awal_id')->nullable()->index();
                $t->string('nama_asal', 160)->nullable();
                $t->string('nama_koordinator', 120)->nullable();
                $t->integer('jumlah_orang')->default(1);
                $t->string('catatan', 255)->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('registrasi_evakuasis');
    }
};

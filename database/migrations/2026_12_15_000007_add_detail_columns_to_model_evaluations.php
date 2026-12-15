<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('model_evaluations', function (Blueprint $t) {
            $t->uuid('run_id')->nullable()->index();          // mengelompokkan model dari satu kali pelatihan
            $t->json('salah_klasifikasi')->nullable();         // data uji yang salah, paling yakin-tapi-salah di urutan pertama
            $t->json('pentingnya_fitur')->nullable();          // hanya Decision Tree
            $t->json('distribusi_kelas')->nullable();          // jumlah per kelas pada data latih & uji
            $t->json('id_data_uji')->nullable();               // alternatif_id yang menjadi data uji
            $t->boolean('stratified')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('model_evaluations', function (Blueprint $t) {
            $t->dropIndex(['run_id']);
            $t->dropColumn(['run_id', 'salah_klasifikasi', 'pentingnya_fitur', 'distribusi_kelas', 'id_data_uji', 'stratified']);
        });
    }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('alternatifs', function (Blueprint $t) {
            $t->id();
            $t->string('nim', 20)->unique();
            $t->string('nama_mahasiswa', 120);
            $t->string('prodi', 100);
            $t->unsignedTinyInteger('semester');
            // keputusan manual narasumber; terisi hanya untuk >= 10 data uji banding
            $t->enum('status_manual_narasumber', ['Layak', 'Dipertimbangkan', 'Tidak Layak'])->nullable();
            $t->timestamps();
        });

        Schema::create('penilaians', function (Blueprint $t) {
            $t->id();
            $t->foreignId('alternatif_id')->constrained('alternatifs')->cascadeOnDelete();
            $t->unsignedBigInteger('kriteria_id');
            $t->unsignedBigInteger('skala_penilaian_id');
            $t->decimal('nilai_aktual', 12, 2)->nullable(); // data mentah (mis. IPK 3.75) untuk arsip
            $t->foreignId('penilai_id')->constrained('users');
            $t->timestamps();

            $t->unique(['alternatif_id', 'kriteria_id']);   // 1 nilai per kriteria per pelamar
            $t->foreign('kriteria_id')->references('id')->on('kriterias')->cascadeOnDelete();
            // FK komposit: skala yang dipilih WAJIB milik kriteria yang sama (integritas tanpa trigger)
            $t->foreign(['skala_penilaian_id', 'kriteria_id'])
              ->references(['id', 'kriteria_id'])->on('skala_penilaians');
        });
    }
    public function down(): void {
        Schema::dropIfExists('penilaians');
        Schema::dropIfExists('alternatifs');
    }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('kriterias', function (Blueprint $t) {
            $t->id();
            $t->string('kode_kriteria', 10)->unique();
            $t->string('nama_kriteria', 100);
            $t->enum('jenis', ['benefit', 'cost']);
            $t->decimal('bobot', 8, 4);              // bobot mentah wj, dinormalisasi saat hitung
            $t->text('keterangan')->nullable();
            $t->boolean('is_active')->default(true); // nonaktifkan kriteria tanpa menghapus data
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->timestamps();
        });
        Schema::create('skala_penilaians', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kriteria_id')->constrained('kriterias')->cascadeOnDelete();
            $t->decimal('nilai_skala', 8, 2);
            $t->string('deskripsi_rentang', 150);
            $t->timestamps();
            $t->unique(['kriteria_id', 'nilai_skala']);
            $t->unique(['id', 'kriteria_id']);       // target FK komposit dari penilaians
        });
    }
    public function down(): void {
        Schema::dropIfExists('skala_penilaians');
        Schema::dropIfExists('kriterias');
    }
};

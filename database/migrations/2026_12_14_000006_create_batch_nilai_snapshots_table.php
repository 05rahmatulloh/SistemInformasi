<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Snapshot nilai Xij saat batch WP dihitung. Mengubah penilaian/skala/bobot sesudahnya
 * tidak mengubah isi batch lama, sehingga langkah perhitungannya selalu bisa dicocokkan ulang.
 */
return new class extends Migration {
    public function up(): void {
        Schema::create('batch_nilai_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_perhitungan_id')->constrained('batch_perhitungans')->cascadeOnDelete();
            $t->foreignId('alternatif_id')->constrained('alternatifs')->cascadeOnDelete();
            $t->foreignId('kriteria_id')->constrained('kriterias');
            $t->decimal('nilai_skala', 8, 2);
            $t->unique(['batch_perhitungan_id', 'alternatif_id', 'kriteria_id'], 'uq_batch_nilai');
        });
    }
    public function down(): void { Schema::dropIfExists('batch_nilai_snapshots'); }
};

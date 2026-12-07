<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('batch_perhitungans', function (Blueprint $t) {
            $t->id();
            $t->string('nama_batch', 100);
            $t->decimal('threshold_layak', 8, 6);            // V >= ini  => Layak
            $t->decimal('threshold_dipertimbangkan', 8, 6)->nullable(); // V >= ini => Dipertimbangkan; null = mode 2 kelas
            $t->foreignId('dibuat_oleh')->constrained('users');
            $t->timestamps();
        });

        // Snapshot bobot & jenis saat batch dihitung -> hasil lama tetap bisa diaudit
        Schema::create('batch_kriteria_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_perhitungan_id')->constrained('batch_perhitungans')->cascadeOnDelete();
            $t->foreignId('kriteria_id')->constrained('kriterias');
            $t->decimal('bobot', 8, 4);
            $t->enum('jenis', ['benefit', 'cost']);
            $t->unique(['batch_perhitungan_id', 'kriteria_id']);
        });

        Schema::create('hasil_wp', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_perhitungan_id')->constrained('batch_perhitungans')->cascadeOnDelete();
            $t->foreignId('alternatif_id')->constrained('alternatifs')->cascadeOnDelete();
            $t->decimal('vektor_s', 24, 12);
            $t->decimal('vektor_v', 14, 12);
            $t->unsignedInteger('peringkat');
            $t->string('label_kelayakan', 30);
            $t->timestamps();
            $t->unique(['batch_perhitungan_id', 'alternatif_id']);
            $t->index(['batch_perhitungan_id', 'peringkat']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('hasil_wp');
        Schema::dropIfExists('batch_kriteria_snapshots');
        Schema::dropIfExists('batch_perhitungans');
    }
};

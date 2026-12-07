<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('model_evaluations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_perhitungan_id')->constrained('batch_perhitungans');
            $t->enum('nama_model', ['mlp', 'decision_tree']);
            $t->enum('rasio_split', ['70:30', '80:20']);
            $t->unsignedInteger('random_state');
            $t->unsignedInteger('jumlah_data_latih');
            $t->unsignedInteger('jumlah_data_uji');
            $t->decimal('accuracy', 7, 6);
            $t->decimal('precision_macro', 7, 6);
            $t->decimal('recall_macro', 7, 6);
            $t->decimal('f1_macro', 7, 6);
            $t->json('confusion_matrix');          // matriks NxN + urutan label
            $t->json('hyperparameters')->nullable();
            $t->boolean('is_best')->default(false)->index(); // dipakai Mode Pengguna
            $t->foreignId('dilatih_oleh')->constrained('users');
            $t->timestamps();
        });

        Schema::create('model_evaluation_classes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('model_evaluation_id')->constrained('model_evaluations')->cascadeOnDelete();
            $t->string('label', 30);
            $t->decimal('precision', 7, 6);
            $t->decimal('recall', 7, 6);
            $t->decimal('f1_score', 7, 6);
            $t->unsignedInteger('support');
            $t->unique(['model_evaluation_id', 'label']);
        });

        Schema::create('prediction_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('model_evaluation_id')->constrained('model_evaluations');
            $t->json('input_values');               // {"C1":4,"C2":2,...}
            $t->string('label_prediksi', 30);
            $t->decimal('probabilitas', 7, 6);
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('ip_address', 45)->nullable();
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('prediction_logs');
        Schema::dropIfExists('model_evaluation_classes');
        Schema::dropIfExists('model_evaluations');
    }
};

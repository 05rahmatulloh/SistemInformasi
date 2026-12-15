<?php
<<<<<<< HEAD

=======
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

<<<<<<< HEAD
return new class extends Migration
{
    public function up(): void
    {
=======
return new class extends Migration {
    public function up(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        Schema::table('model_evaluations', function (Blueprint $t) {
            $t->uuid('run_id')->nullable()->index();          // mengelompokkan model dari satu kali pelatihan
            $t->json('salah_klasifikasi')->nullable();         // data uji yang salah, paling yakin-tapi-salah di urutan pertama
            $t->json('pentingnya_fitur')->nullable();          // hanya Decision Tree
            $t->json('distribusi_kelas')->nullable();          // jumlah per kelas pada data latih & uji
            $t->json('id_data_uji')->nullable();               // alternatif_id yang menjadi data uji
            $t->boolean('stratified')->default(true);
        });
    }
<<<<<<< HEAD

    public function down(): void
    {
=======
    public function down(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        Schema::table('model_evaluations', function (Blueprint $t) {
            $t->dropIndex(['run_id']);
            $t->dropColumn(['run_id', 'salah_klasifikasi', 'pentingnya_fitur', 'distribusi_kelas', 'id_data_uji', 'stratified']);
        });
    }
};

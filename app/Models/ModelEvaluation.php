<?php

<<<<<<< HEAD
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModelEvaluation extends Model
{
    public const NAMA = ['mlp' => 'Backpropagation (MLP)', 'decision_tree' => 'Decision Tree'];

    protected $fillable = ['run_id', 'batch_perhitungan_id', 'nama_model', 'rasio_split', 'random_state', 'jumlah_data_latih',
        'jumlah_data_uji', 'accuracy', 'precision_macro', 'recall_macro', 'f1_macro', 'confusion_matrix', 'hyperparameters',
        'is_best', 'dilatih_oleh', 'salah_klasifikasi', 'pentingnya_fitur', 'distribusi_kelas', 'id_data_uji', 'stratified'];

=======
class ModelEvaluation extends Model {
    public const NAMA = ['mlp' => 'Backpropagation (MLP)', 'decision_tree' => 'Decision Tree'];

    protected $fillable = ['run_id','batch_perhitungan_id','nama_model','rasio_split','random_state','jumlah_data_latih',
        'jumlah_data_uji','accuracy','precision_macro','recall_macro','f1_macro','confusion_matrix','hyperparameters',
        'is_best','dilatih_oleh','salah_klasifikasi','pentingnya_fitur','distribusi_kelas','id_data_uji','stratified'];
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
    protected $casts = [
        'confusion_matrix' => 'array', 'hyperparameters' => 'array', 'salah_klasifikasi' => 'array',
        'pentingnya_fitur' => 'array', 'distribusi_kelas' => 'array', 'id_data_uji' => 'array',
        'is_best' => 'boolean', 'stratified' => 'boolean',
        'accuracy' => 'float', 'precision_macro' => 'float', 'recall_macro' => 'float', 'f1_macro' => 'float',
    ];

<<<<<<< HEAD
    public function kelas(): HasMany
    {
        return $this->hasMany(ModelEvaluationClass::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(BatchPerhitungan::class, 'batch_perhitungan_id');
    }

    public function scopeBest($q)
    {
        return $q->where('is_best', true);
    }

    public function getNamaTampilAttribute(): string
    {
        return self::NAMA[$this->nama_model] ?? $this->nama_model;
    }

    /** Run yang berisi model aktif (dipakai Mode Pengguna); jika belum ada, run terbaru. */
    public static function runAktif(): ?string
    {
=======
    public function kelas(): HasMany { return $this->hasMany(ModelEvaluationClass::class); }
    public function batch(): BelongsTo { return $this->belongsTo(BatchPerhitungan::class, 'batch_perhitungan_id'); }
    public function scopeBest($q) { return $q->where('is_best', true); }
    public function getNamaTampilAttribute(): string { return self::NAMA[$this->nama_model] ?? $this->nama_model; }

    /** Run yang berisi model aktif (dipakai Mode Pengguna); jika belum ada, run terbaru. */
    public static function runAktif(): ?string {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return static::best()->value('run_id') ?? static::latest('id')->value('run_id');
    }

    /** Data untuk grafik batang: akurasi, precision, recall, F1 setiap model pada setiap split dalam satu run. */
<<<<<<< HEAD
    public static function dataGrafik(?string $runId): array
    {
        if (! $runId) {
            return ['labels' => [], 'datasets' => []];
        }
        $rows = static::where('run_id', $runId)->orderBy('rasio_split')->orderBy('nama_model')->get();
        $labels = $rows->map(fn ($e) => (($e->nama_model === 'mlp') ? 'MLP' : 'Decision Tree').' '.$e->rasio_split)->all();
        $mk = fn (string $nama, string $kol) => ['label' => $nama, 'data' => $rows->pluck($kol)->map(fn ($v) => round($v, 4))->all()];

=======
    public static function dataGrafik(?string $runId): array {
        if (! $runId) return ['labels' => [], 'datasets' => []];
        $rows = static::where('run_id', $runId)->orderBy('rasio_split')->orderBy('nama_model')->get();
        $labels = $rows->map(fn ($e) => (($e->nama_model === 'mlp') ? 'MLP' : 'Decision Tree').' '.$e->rasio_split)->all();
        $mk = fn (string $nama, string $kol) => ['label' => $nama, 'data' => $rows->pluck($kol)->map(fn ($v) => round($v, 4))->all()];
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return ['labels' => $labels, 'datasets' => [
            $mk('Accuracy', 'accuracy'), $mk('Precision (makro)', 'precision_macro'),
            $mk('Recall (makro)', 'recall_macro'), $mk('F1 (makro)', 'f1_macro'),
        ]];
    }
}

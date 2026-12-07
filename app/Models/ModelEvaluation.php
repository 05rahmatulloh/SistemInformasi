<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class ModelEvaluation extends Model {
    protected $fillable = ['batch_perhitungan_id','nama_model','rasio_split','random_state','jumlah_data_latih',
        'jumlah_data_uji','accuracy','precision_macro','recall_macro','f1_macro','confusion_matrix',
        'hyperparameters','is_best','dilatih_oleh'];
    protected $casts = ['confusion_matrix' => 'array', 'hyperparameters' => 'array', 'is_best' => 'boolean'];
    public function kelas(): HasMany { return $this->hasMany(ModelEvaluationClass::class); }
    public function batch(): BelongsTo { return $this->belongsTo(BatchPerhitungan::class, 'batch_perhitungan_id'); }
    public function scopeBest($q) { return $q->where('is_best', true); }
}

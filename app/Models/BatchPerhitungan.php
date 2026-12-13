<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class BatchPerhitungan extends Model {
    protected $fillable = ['nama_batch','threshold_layak','threshold_dipertimbangkan','dibuat_oleh'];
    protected $casts = ['threshold_layak' => 'float', 'threshold_dipertimbangkan' => 'float'];
    public function hasil(): HasMany { return $this->hasMany(HasilWp::class)->orderBy('peringkat'); }
    public function snapshots(): HasMany { return $this->hasMany(BatchKriteriaSnapshot::class); }
    public function nilaiSnapshots(): HasMany { return $this->hasMany(BatchNilaiSnapshot::class); }
    public function evaluations(): HasMany { return $this->hasMany(ModelEvaluation::class); }
    public function pembuat(): BelongsTo { return $this->belongsTo(User::class, 'dibuat_oleh'); }
}

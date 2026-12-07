<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BatchPerhitungan extends Model {
    protected $fillable = ['nama_batch','threshold_layak','threshold_dipertimbangkan','dibuat_oleh'];
    public function hasil(): HasMany { return $this->hasMany(HasilWp::class)->orderBy('peringkat'); }
    public function snapshots(): HasMany { return $this->hasMany(BatchKriteriaSnapshot::class); }
    public function evaluations(): HasMany { return $this->hasMany(ModelEvaluation::class); }
}

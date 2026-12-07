<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchKriteriaSnapshot extends Model {
    public $timestamps = false;
    protected $fillable = ['batch_perhitungan_id','kriteria_id','bobot','jenis'];
    public function kriteria(): BelongsTo { return $this->belongsTo(Kriteria::class); }
}

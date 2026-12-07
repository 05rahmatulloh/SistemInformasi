<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkalaPenilaian extends Model {
    protected $fillable = ['kriteria_id','nilai_skala','deskripsi_rentang'];
    protected $casts = ['nilai_skala' => 'float'];
    public function kriteria(): BelongsTo { return $this->belongsTo(Kriteria::class); }
}

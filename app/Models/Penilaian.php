<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penilaian extends Model {
    protected $fillable = ['alternatif_id','kriteria_id','skala_penilaian_id','nilai_aktual','penilai_id'];
    public function alternatif(): BelongsTo { return $this->belongsTo(Alternatif::class); }
    public function kriteria(): BelongsTo { return $this->belongsTo(Kriteria::class); }
    public function skala(): BelongsTo { return $this->belongsTo(SkalaPenilaian::class, 'skala_penilaian_id'); }
    public function penilai(): BelongsTo { return $this->belongsTo(User::class, 'penilai_id'); }
}

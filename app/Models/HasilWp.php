<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilWp extends Model {
    protected $table = 'hasil_wp';
    protected $fillable = ['batch_perhitungan_id','alternatif_id','vektor_s','vektor_v','peringkat','label_kelayakan'];
    public function alternatif(): BelongsTo { return $this->belongsTo(Alternatif::class); }
    public function batch(): BelongsTo { return $this->belongsTo(BatchPerhitungan::class, 'batch_perhitungan_id'); }
}

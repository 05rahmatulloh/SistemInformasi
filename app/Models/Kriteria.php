<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kriteria extends Model {
    protected $fillable = ['kode_kriteria','nama_kriteria','jenis','bobot','keterangan','is_active','urutan'];
    protected $casts = ['bobot' => 'float', 'is_active' => 'boolean'];
    public function skalaPenilaians(): HasMany { return $this->hasMany(SkalaPenilaian::class)->orderBy('nilai_skala'); }
    public function penilaians(): HasMany { return $this->hasMany(Penilaian::class); }
    public function scopeAktif($q) { return $q->where('is_active', true)->orderBy('urutan'); }
}

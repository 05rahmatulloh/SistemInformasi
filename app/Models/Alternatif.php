<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alternatif extends Model {
    protected $fillable = ['nim','nama_mahasiswa','prodi','semester','status_manual_narasumber'];
    public function penilaians(): HasMany { return $this->hasMany(Penilaian::class); }
    public function hasilWp(): HasMany { return $this->hasMany(HasilWp::class); }
}

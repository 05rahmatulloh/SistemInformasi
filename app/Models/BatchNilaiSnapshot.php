<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class BatchNilaiSnapshot extends Model {
    public $timestamps = false;
    protected $fillable = ['batch_perhitungan_id','alternatif_id','kriteria_id','nilai_skala'];
    protected $casts = ['nilai_skala' => 'float'];
}

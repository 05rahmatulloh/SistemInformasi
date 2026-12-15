<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    } // Bcrypt otomatis

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** Apakah akun sudah dipakai di tabel penilaian/perhitungan/evaluasi (FK tanpa cascade). */
    public function hasRelatedRecords(): bool
    {
        foreach ([['penilaians', 'penilai_id'], ['batch_perhitungans', 'dibuat_oleh'], ['model_evaluations', 'dilatih_oleh']] as [$tbl, $col]) {
            if (Schema::hasTable($tbl) && DB::table($tbl)->where($col, $this->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}

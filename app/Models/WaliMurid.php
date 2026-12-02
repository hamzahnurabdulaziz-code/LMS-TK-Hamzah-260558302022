<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WaliMurid extends Model
{
    use HasFactory;

    // Konsolidasi satu sumber kebenaran ke tabel 'walis'
    protected $table = 'walis';

    protected $fillable = [
        'user_id',
        'nama',
        'no_hp',
        'alamat',
        'pekerjaan',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function siswas()
    {
        return $this->belongsToMany(Siswa::class, 'siswa_wali_murid', 'wali_murid_id', 'siswa_id')
                    ->withPivot('hubungan')
                    ->withTimestamps();
    }

    public function notifikasis()
    {
        return $this->hasMany(Notifikasi::class, 'wali_murid_id');
    }
}

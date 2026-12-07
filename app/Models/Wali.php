<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wali extends Model
{
    use HasFactory;

    protected $table = 'walis';

    protected $fillable = [
        'user_id',
        'nama',
        'no_hp',
        'alamat',
        'pekerjaan',
        'verification_status',
        'catatan_pengajuan',
    ];

    protected $casts = [
        'catatan_pengajuan' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function siswas()
    {
        return $this->belongsToMany(Siswa::class, 'siswa_wali_murid', 'wali_murid_id', 'siswa_id')
            ->wherePivot('status', 'terverifikasi')
            ->withPivot(['hubungan', 'status', 'verification_method', 'verified_at', 'verified_by', 'catatan_admin'])
            ->withTimestamps();
    }

    public function allSiswaLinks()
    {
        return $this->belongsToMany(Siswa::class, 'siswa_wali_murid', 'wali_murid_id', 'siswa_id')
            ->withPivot(['hubungan', 'status', 'verification_method', 'verified_at', 'verified_by', 'catatan_admin'])
            ->withTimestamps();
    }

    public function pendingSiswaLinks()
    {
        return $this->belongsToMany(Siswa::class, 'siswa_wali_murid', 'wali_murid_id', 'siswa_id')
            ->wherePivot('status', 'menunggu_verifikasi')
            ->withPivot(['hubungan', 'status', 'verification_method', 'verified_at', 'verified_by', 'catatan_admin'])
            ->withTimestamps();
    }

    public function notifikasis()
    {
        return $this->hasMany(Notifikasi::class, 'wali_murid_id');
    }
}

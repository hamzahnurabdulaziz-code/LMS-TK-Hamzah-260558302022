<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use HasFactory;

    protected $table = 'absensis';

    protected $fillable = [
        'siswa_id',
        'siswa_kelas_id',
        'guru_id',
        'tanggal',
        'status_hadir',
        'keterangan',
        'approval_status',
        'approved_by',
        'approved_at',
        'catatan_persetujuan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function siswaKelas()
    {
        return $this->belongsTo(SiswaKelas::class, 'siswa_kelas_id');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function getLabelStatusAttribute(): string
    {
        return match (strtolower($this->status_hadir)) {
            'hadir' => 'Hadir',
            'izin' => 'Izin',
            'alpa', 'alpha' => 'Alpha',
            'sakit' => 'Sakit',
            default => ucfirst($this->status_hadir),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match (strtolower($this->status_hadir)) {
            'hadir' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'izin' => 'bg-blue-50 text-blue-700 border-blue-200',
            'alpa', 'alpha' => 'bg-rose-50 text-rose-700 border-rose-200',
            'sakit' => 'bg-amber-50 text-amber-700 border-amber-200',
            default => 'bg-slate-50 text-slate-700 border-slate-200',
        };
    }

    public function scopeStatus($query, $status)
    {
        if (in_array(strtolower($status), ['alpa', 'alpha'])) {
            return $query->whereIn('status_hadir', ['alpa', 'alpha']);
        }
        return $query->where('status_hadir', strtolower($status));
    }

    public function scopeHadir($query)
    {
        return $query->where('status_hadir', 'hadir');
    }

    public function scopeIzin($query)
    {
        return $query->where('status_hadir', 'izin');
    }

    public function scopeAlpa($query)
    {
        return $query->whereIn('status_hadir', ['alpa', 'alpha']);
    }

    public function scopeSakit($query)
    {
        return $query->where('status_hadir', 'sakit');
    }
}

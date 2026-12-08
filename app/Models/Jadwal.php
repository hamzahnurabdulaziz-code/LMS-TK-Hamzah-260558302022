<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    use HasFactory;

    protected $table = 'jadwals';

    protected $fillable = [
        'kegiatan',
        'kategori',
        'tanggal',
        'waktu',
        'lokasi',
        'keterangan',
        'sasaran',
        'kelas_id',
        'created_by',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

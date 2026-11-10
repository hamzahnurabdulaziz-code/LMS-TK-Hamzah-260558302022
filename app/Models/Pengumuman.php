<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\Pengumuman
 *
 * @property int $id
 * @property int $user_id
 * @property string $judul
 * @property string $isi
 * @property \Illuminate\Support\Carbon|null $tanggal_publish
 * @property string|null $kategori
 * @property string|null $target
 * @property string|null $status
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $user
 */
class Pengumuman extends Model
{
    use HasFactory;

    protected $table = 'pengumumans';

    protected $fillable = [
        'user_id',
        'judul',
        'isi',
        'tanggal_publish',
        'kategori',
        'target',
        'status',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_publish' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

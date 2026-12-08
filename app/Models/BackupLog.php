<?php

namespace App\Models;

use App\Support\PathSanitizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\BackupLog
 *
 * @property int $id
 * @property string $jenis
 * @property string $status
 * @property \Carbon\Carbon|null $started_at
 * @property \Carbon\Carbon|null $completed_at
 * @property string|null $file_path
 * @property int|null $file_size
 * @property string|null $checksum
 * @property string|null $error_message
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property-read string $formatted_size
 * @property string|null $tipe Alias for jenis
 * @property string|null $file_name Alias for file_path / basename
 * @property string|null $keterangan Alias for error_message
 */
class BackupLog extends Model
{
    use HasFactory;

    protected $table = 'backup_logs';

    protected $fillable = [
        'jenis',
        'status',
        'started_at',
        'completed_at',
        'file_path',
        'file_size',
        'checksum',
        'error_message',
        'tipe',
        'file_name',
        'keterangan',
    ];

    /**
     * Cegah kebocoran path internal & error server saat model diserialisasi ke JSON/array.
     */
    protected $hidden = [
        'file_path',
        'error_message',
    ];

    protected $appends = [
        'file_name',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'file_size' => 'integer',
        ];
    }

    // Accessors & Mutators Aliases for Compatibility
    public function getTipeAttribute(): ?string
    {
        return $this->jenis;
    }

    public function setTipeAttribute(?string $value): void
    {
        $this->attributes['jenis'] = $value;
    }

    public function getFileNameAttribute(): ?string
    {
        return PathSanitizer::safeBasename($this->file_path);
    }

    public function setFileNameAttribute(?string $value): void
    {
        $safeName = PathSanitizer::safeBasename($value);
        if (empty($this->attributes['file_path']) && $safeName !== null) {
            $this->attributes['file_path'] = 'backups/' . $safeName;
        }
    }

    public function getKeteranganAttribute(): ?string
    {
        return PathSanitizer::redactSensitivePaths($this->error_message);
    }

    public function setKeteranganAttribute(?string $value): void
    {
        $this->attributes['error_message'] = $value;
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) ($this->file_size ?? 0);
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = (int) floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);
        $value = $bytes / pow(1024, $pow);

        return round($value, 2) . ' ' . $units[$pow];
    }
}

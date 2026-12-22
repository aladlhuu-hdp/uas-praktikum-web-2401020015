<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Permintaan extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $fillable = [
        'kode',
        'user_id',
        'ruang_id',
        'catatan',
        'status',
        'catatan_admin',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Ruang, $this>
     */
    public function ruang(): BelongsTo
    {
        return $this->belongsTo(Ruang::class);
    }

    public function isMenunggu(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    public function isFinal(): bool
    {
        return ! $this->isMenunggu();
    }

    /**
     * Helper pembentuk kode permintaan baru di server (contoh: RS01, RS02, RS03).
     */
    public static function kodeBerikutnya(): string
    {
        $max = static::query()
            ->pluck('kode')
            ->map(function (string $kode): int {
                if (preg_match('/^RS(\d+)$/', $kode, $matches) === 1) {
                    return (int) $matches[1];
                }

                return 0;
            })
            ->max() ?? 0;

        return 'RS'.str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT);
    }
}

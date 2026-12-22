<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ruang extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode',
        'nama',
    ];

    /**
     * @return HasMany<Permintaan, $this>
     */
    public function permintaans(): HasMany
    {
        return $this->hasMany(Permintaan::class);
    }
}

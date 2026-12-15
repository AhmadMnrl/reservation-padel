<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lapangan extends Model
{
    use HasFactory;

    protected $table = 'lapangan';

    protected $fillable = ['nama', 'harga_per_jam', 'status'];

    protected $casts = ['harga_per_jam' => 'decimal:2'];

    public function reservasis(): HasMany
    {
        return $this->hasMany(Reservasi::class);
    }
}

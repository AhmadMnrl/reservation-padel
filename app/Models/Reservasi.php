<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservasi extends Model
{
    use HasFactory;

    protected $table = 'reservasi';

    protected $fillable = [
        'user_id', 'lapangan_id', 'tanggal', 'jam_mulai', 'jam_selesai',
        'total_harga', 'status', 'expires_at',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'total_harga' => 'decimal:2',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function lapangan(): BelongsTo { return $this->belongsTo(Lapangan::class); }
    public function pembayaran(): HasOne { return $this->hasOne(Pembayaran::class); }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalTutup extends Model
{
    protected $table = 'jadwal_tutup';

    protected $fillable = ['tanggal', 'catatan'];

    protected $casts = ['tanggal' => 'date:Y-m-d'];

}

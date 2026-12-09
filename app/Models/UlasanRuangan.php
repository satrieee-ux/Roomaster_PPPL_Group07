<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// View v_ulasan_ruangan: ulasan per ruangan (gabungan ulasan_peminjaman, peminjaman, dan profil pengulas). Hanya dibaca.
class UlasanRuangan extends Model
{
    protected $table = 'v_ulasan_ruangan';
    public $timestamps = false;
}

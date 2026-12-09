<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// View v_ketersediaan_ruangan: kolom tersedia_sekarang (1 = tidak ada peminjaman disetujui/berlangsung saat ini). Hanya dibaca.
class KetersediaanRuangan extends Model
{
    protected $table = 'v_ketersediaan_ruangan';
    public $timestamps = false;
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// View v_peminjaman_tampil: peminjaman + kode/nama ruangan + penanda is_upcoming. Hanya dibaca.
class PeminjamanTampil extends Model
{
    protected $table = 'v_peminjaman_tampil';
    public $timestamps = false;

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan');
    }
}

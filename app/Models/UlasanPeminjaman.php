<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Ulasan dan rating atas satu peminjaman (tabel ulasan_peminjaman). Satu peminjaman satu ulasan (UNIQUE di DDL).
// Aturan "hanya setelah selesai" dijaga trigger trg_ulasan_bi.
class UlasanPeminjaman extends Model
{
    protected $table = 'ulasan_peminjaman';
    public $timestamps = false;   // tabel hanya punya tanggal_ulasan

    protected $fillable = ['id_peminjaman', 'rating', 'komentar', 'tanggal_ulasan'];

    public function peminjaman()
    {
        return $this->belongsTo(Peminjaman::class, 'id_peminjaman');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tahapan aktivitas peminjaman (tabel riwayat_peminjaman). Barisnya ditulis trigger saat status berubah,
// jadi aplikasi hanya membacanya.
class RiwayatPeminjaman extends Model
{
    protected $table = 'riwayat_peminjaman';
    public $timestamps = false;   // tabel hanya punya kolom waktu

    protected $fillable = ['id_peminjaman', 'tahapan', 'keterangan', 'waktu'];

    public function peminjaman()
    {
        return $this->belongsTo(Peminjaman::class, 'id_peminjaman');
    }
}

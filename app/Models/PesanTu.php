<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Pesan mahasiswa ke PIC TU (tabel pesan_tu). Simulasi: TU tidak punya akun, jadi tidak ada balasan.
class PesanTu extends Model
{
    protected $table = 'pesan_tu';
    public $timestamps = false;   // tabel hanya punya waktu_kirim

    protected $fillable = ['id_mahasiswa', 'id_tu', 'isi_pesan', 'waktu_kirim',
        'lampiran_path', 'lampiran_nama', 'lampiran_jenis', 'lampiran_ukuran'];

    public function tu()
    {
        return $this->belongsTo(InformasiTu::class, 'id_tu');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Satu pesan dalam percakapan (tabel pesan). Notifikasi pesan baru ditulis trigger trg_pesan_ai.
class Pesan extends Model
{
    protected $table = 'pesan';
    public $timestamps = false;   // tabel hanya punya waktu_kirim

    protected $fillable = ['id_percakapan', 'id_pengirim', 'isi_pesan', 'waktu_kirim', 'sudah_dibaca',
        'lampiran_path', 'lampiran_nama', 'lampiran_jenis', 'lampiran_ukuran'];

    public function percakapan()
    {
        return $this->belongsTo(Percakapan::class, 'id_percakapan');
    }
}

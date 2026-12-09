<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Berkas bukti (foto/video) milik satu laporan (tabel bukti_laporan). File fisik ada di storage, di sini hanya path-nya.
class BuktiLaporan extends Model
{
    protected $table = 'bukti_laporan';

    protected $fillable = ['id_laporan', 'jenis_media', 'nama_berkas', 'path_berkas', 'ukuran_berkas'];

    public function laporan()
    {
        return $this->belongsTo(LaporanKerusakan::class, 'id_laporan');
    }
}

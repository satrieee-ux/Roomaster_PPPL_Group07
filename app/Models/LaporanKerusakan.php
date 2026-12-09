<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Laporan kerusakan fasilitas ruangan (tabel laporan_kerusakan). Notifikasi ditulis trigger saat status berubah.
class LaporanKerusakan extends Model
{
    protected $table = 'laporan_kerusakan';

    protected $fillable = [
        'id_ruangan', 'id_mahasiswa', 'judul', 'kategori_kerusakan', 'deskripsi_masalah',
        'tanggal_lapor', 'status',
    ];

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan');
    }

    public function bukti()
    {
        return $this->hasMany(BuktiLaporan::class, 'id_laporan');
    }

    // Pesan getRingkasan() pada diagram UC-20 (1.1.1.1): satu laporan milik mahasiswa beserta ruangannya.
    public static function getRingkasan(int $id, int $idMahasiswa): ?self
    {
        return static::with('ruangan:id,kode_ruangan,nama_ruangan,lokasi')
            ->milik($idMahasiswa)->where('id', $id)->first();
    }

    // Pesan getHistori() pada diagram UC-20 (2.1.1.1): riwayat laporan mahasiswa, opsional per status.
    public static function getHistori(int $idMahasiswa, ?string $status = null)
    {
        return static::with('ruangan:id,kode_ruangan,lokasi')
            ->milik($idMahasiswa)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->get();
    }

    // Laporan milik satu mahasiswa.
    public function scopeMilik($query, int $idMahasiswa)
    {
        return $query->where('id_mahasiswa', $idMahasiswa);
    }
}

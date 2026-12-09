<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Notifikasi untuk mahasiswa (tabel notifikasi). Barisnya dibuat trigger (peminjaman, pesan, laporan).
class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    public $timestamps = false;   // tabel hanya punya kolom waktu

    protected $fillable = ['id_mahasiswa', 'judul', 'isi', 'kategori', 'waktu', 'sudah_dibaca'];

    // Notifikasi milik satu mahasiswa.
    public function scopeMilik($query, int $idMahasiswa)
    {
        return $query->where('id_mahasiswa', $idMahasiswa);
    }

    // Pesan getNotifikasi() pada diagram UC-17 (1.1.1.1): notifikasi milik mahasiswa, terbaru dulu, opsional per kategori.
    public static function getNotifikasi(int $idMahasiswa, ?string $kategori = null)
    {
        return static::milik($idMahasiswa)
            ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->get();
    }

    public function scopeBelumDibaca($query)
    {
        return $query->where('sudah_dibaca', 0);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Peminjaman ruangan (tabel peminjaman). Aturan status, slot, dan pembekuan data dijaga trigger database.
class Peminjaman extends Model
{
    protected $table = 'peminjaman';

    protected $fillable = [
        'id_mahasiswa', 'id_ruangan', 'nama_kegiatan', 'tujuan', 'departemen_penyelenggara',
        'tanggal_pakai', 'waktu_mulai', 'waktu_selesai', 'status',
    ];

    // Draft milik mahasiswa untuk satu ruangan (maksimal satu per ruangan, yang terbaru bila ada lebih).
    public function scopeDraftUntuk($query, int $idMahasiswa, int $idRuangan)
    {
        return $query->where('id_mahasiswa', $idMahasiswa)
            ->where('id_ruangan', $idRuangan)
            ->where('status', 'draft')
            ->latest('id');
    }

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan');
    }

    // Dokumen pendukung (KTM/KTP dan surat kegiatan), maksimal satu per jenis.
    public function dokumen()
    {
        return $this->hasMany(DokumenPeminjaman::class, 'id_peminjaman');
    }

    // Pesan ambilJadwal(ruangan, tanggal) pada diagram UC-08 (4.1.1.1): peminjaman yang menahan slot ruangan pada tanggal itu.
    public static function ambilJadwal(int $idRuangan, string $tanggal)
    {
        return static::where('id_ruangan', $idRuangan)
            ->where('tanggal_pakai', $tanggal)
            ->whereIn('status', ['disetujui', 'berlangsung'])
            ->get(['waktu_mulai', 'waktu_selesai']);
    }

    // Pesan ambilRiwayatAktivitas(idPeminjaman) pada diagram UC-06 (1.1.1.3): tahapan aktivitas, terlama dulu.
    public function ambilRiwayatAktivitas()
    {
        return $this->riwayat()->orderBy('waktu')->orderBy('id')->get();
    }

    // Tahapan aktivitas (Recent Activity), ditulis trigger database.
    public function riwayat()
    {
        return $this->hasMany(RiwayatPeminjaman::class, 'id_peminjaman');
    }

    // Ulasan atas peminjaman ini (maksimal satu).
    public function ulasan()
    {
        return $this->hasOne(UlasanPeminjaman::class, 'id_peminjaman');
    }
}

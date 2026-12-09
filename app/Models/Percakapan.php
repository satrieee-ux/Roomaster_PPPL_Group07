<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Percakapan antar dua mahasiswa (tabel percakapan).
class Percakapan extends Model
{
    protected $table = 'percakapan';
    public $timestamps = false;   // tabel hanya punya dibuat_pada

    protected $fillable = ['id_mahasiswa_1', 'id_mahasiswa_2'];

    // Percakapan yang diikuti mahasiswa ini (sebagai peserta 1 atau 2).
    public function scopeMilik($query, int $idMahasiswa)
    {
        return $query->where(fn ($q) => $q->where('id_mahasiswa_1', $idMahasiswa)
            ->orWhere('id_mahasiswa_2', $idMahasiswa));
    }

    // Pesan getPercakapan() pada diagram UC-16 (1.1.1.1): percakapan yang diikuti mahasiswa.
    public static function getPercakapan(int $idMahasiswa)
    {
        return static::milik($idMahasiswa)->get();
    }

    public function pesan()
    {
        return $this->hasMany(Pesan::class, 'id_percakapan');
    }

    // Id lawan bicara dari sudut pandang $idMahasiswa.
    public function idLawan(int $idMahasiswa): int
    {
        return (int) ($this->id_mahasiswa_1 == $idMahasiswa ? $this->id_mahasiswa_2 : $this->id_mahasiswa_1);
    }
}

<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Angka badge ikon chat dan lonceng di header.
class Badge
{
    public static function notifikasi(): int
    {
        $id = Auth::user()?->id_mahasiswa;

        return $id ? DB::table('notifikasi')->where('id_mahasiswa', $id)->where('sudah_dibaca', 0)->count() : 0;
    }

    public static function pesan(): int
    {
        $id = Auth::user()?->id_mahasiswa;
        if (! $id) {
            return 0;
        }

        return DB::table('pesan AS m')
            ->join('percakapan AS p', 'p.id', '=', 'm.id_percakapan')
            ->where(fn ($q) => $q->where('p.id_mahasiswa_1', $id)->orWhere('p.id_mahasiswa_2', $id))
            ->where('m.id_pengirim', '!=', $id)
            ->where('m.sudah_dibaca', 0)
            ->count();
    }
}

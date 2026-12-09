<?php

namespace App\Support;

use App\Models\Notifikasi;
use App\Models\Pesan;
use Illuminate\Support\Facades\Auth;

// Angka badge ikon chat dan lonceng di header.
class Badge
{
    public static function notifikasi(): int
    {
        $id = Auth::user()?->id_mahasiswa;

        return $id ? Notifikasi::milik($id)->belumDibaca()->count() : 0;
    }

    public static function pesan(): int
    {
        $id = Auth::user()?->id_mahasiswa;
        if (! $id) {
            return 0;
        }

        // Pesan belum dibaca dari lawan bicara, di semua percakapan yang diikuti user.
        return Pesan::whereHas('percakapan', fn ($q) => $q->milik((int) $id))
            ->where('id_pengirim', '!=', $id)
            ->where('sudah_dibaca', 0)
            ->count();
    }
}

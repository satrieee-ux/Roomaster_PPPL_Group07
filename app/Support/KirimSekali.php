<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

// Cegah satu form tersimpan dua kali di server (JavaScript saja bisa terlewati).
// Form membawa token acak lewat <x-token_kirim />. Yang ditahan hanya token DAN isi yang sama persis:
// tombol Back bisa menampilkan form lama bertoken sama, dan isian baru dari sana tetap harus tersimpan.
// Cache::add bersifat atomik: dari dua permintaan bersamaan, hanya satu yang lolos.
class KirimSekali
{
    private const SIMPAN_DETIK = 120;

    // true = boleh diproses; false = kiriman ulang. Form tanpa token tidak diblokir.
    public static function klaim(Request $request): bool
    {
        $kunci = self::kunci($request);

        return $kunci === null || Cache::add($kunci, 0, self::SIMPAN_DETIK);
    }

    // Catat id data yang tersimpan, supaya kiriman ulang bisa diarahkan ke halaman yang sama.
    public static function selesai(Request $request, int $id): void
    {
        if ($kunci = self::kunci($request)) {
            Cache::put($kunci, $id, self::SIMPAN_DETIK);
        }
    }

    // Penyimpanan gagal: token boleh dipakai lagi.
    public static function lepas(Request $request): void
    {
        if ($kunci = self::kunci($request)) {
            Cache::forget($kunci);
        }
    }

    // id data dari kiriman pertama, atau 0 bila belum selesai.
    public static function hasil(Request $request): int
    {
        $kunci = self::kunci($request);

        return $kunci === null ? 0 : (int) Cache::get($kunci, 0);
    }

    private static function kunci(Request $request): ?string
    {
        $token = $request->input('token_kirim');

        if (! is_string($token) || ! Str::isUuid($token)) {
            return null;
        }

        // Sidik jari isi kiriman: isian teks, plus nama dan ukuran tiap file.
        $berkas = [];
        $daftar = $request->allFiles();
        array_walk_recursive($daftar, function ($f) use (&$berkas) {
            $berkas[] = [$f->getClientOriginalName(), $f->getSize()];
        });
        $sidik = sha1(serialize([$request->except(['_token', 'token_kirim', ...array_keys($daftar)]), $berkas]));

        return 'kirim:'.Auth::id().':'.$token.':'.$sidik;
    }
}

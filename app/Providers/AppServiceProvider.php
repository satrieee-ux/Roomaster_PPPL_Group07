<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Komponen Blade dikelompokkan per folder di resources/views/components (ui, nav, booking, dst).
        // Semua subfolder didaftarkan di sini, jadi tag tetap <x-nama_komponen> tanpa nama folder.
        // Syarat: nama file komponen harus unik di semua subfolder.
        foreach (glob(resource_path('views/components/*'), GLOB_ONLYDIR) as $folder) {
            Blade::anonymousComponentPath($folder);
        }

        // Batas percobaan per IP per menit untuk Sign Up dan login MyITS (login biasa dibatasi di AkunController).
        // Bila terlampaui, pengguna kembali ke form dengan pesan di bawah kolom.
        $tolak = fn (string $kolom, ?string $rute) => function (Request $request, array $headers) use ($kolom, $rute) {
            $balik = $rute ? redirect()->route($rute) : back();

            return $balik
                ->withErrors([$kolom => 'Terlalu banyak percobaan. Coba lagi dalam '.($headers['Retry-After'] ?? 60).' detik.'])
                ->withInput($request->except('password'));
        };

        RateLimiter::for('daftar', fn (Request $request) => Limit::perMinute(10)
            ->by($request->ip())->response($tolak('username', 'signup')));
        RateLimiter::for('myits', fn (Request $request) => Limit::perMinute(10)
            ->by($request->ip())->response($tolak('email', 'myits.email')));

        // Batas 10 permintaan per menit untuk fitur Profil (simpan profil, ganti password, ganti akun).
        // Dihitung per akun yang login; kalau belum login (tidak mungkin, route-nya wajib login) pakai IP.
        // Bila terlampaui, Laravel menjawab 429 Too Many Requests.
        RateLimiter::for('profil', fn (Request $request) => Limit::perMinute(10)
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
    }
}

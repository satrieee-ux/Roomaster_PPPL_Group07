<?php

// "PIC kode" per method = yang menerapkan kode. Bila PIC use case berbeda, ditulis juga "PIC use case".
// UC-01 Login MyITS (Sign Up, login, simulasi MyITS), UC-02 Melihat Dashboard (Menu Utama)
// Diperbaiki oleh: Muhammad Satrio Adjie (5026241065), tambah prefix pages. pada view dan perbaikan status booking terdekat di Menu Utama
// Diubah oleh: Anastasia Azzahra Rafif (5026241036), method showProfil() dipindah ke ProfilController

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\PeminjamanTampil;
use App\Models\ProfilPengguna;
use App\Models\Ruangan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

// AkunController: Sign Up, Login MyITS (simulasi), login testing, dan Menu Utama.
// Nama method mengikuti README sequence diagram. [tambahan] = tidak ada di diagram.
// Halaman Profile ada di ProfilController.
//
// Acuan: sequence diagram awal (CDR) folder Drive "Login": "Login MyITS v1.1" (Mahasiswa ITS) dan
// "Login Akun Peminjam Eksternal v1.1". Nomor di komentar = nomor pesan pada gambar diagram. Hal yang
// berbeda dari diagram ditandai "CATATAN" + alasannya. Akses data memakai Eloquent ORM (tanpa DB::table);
// DB::transaction pada register() tetap dipakai karena itu pengelompokan transaksi, bukan query builder.
class AkunController extends Controller
{
    // Pesan kesalahan isian dalam bahasa Indonesia (:attribute = nama kolom).
    private const PESAN = [
        'required' => ':attribute wajib diisi.',
        'email'    => ':attribute harus berupa alamat email.',
        'unique'   => ':attribute sudah terdaftar.',
        'min'      => ':attribute minimal :min karakter.',
        'max'      => ':attribute maksimal :max karakter.',
    ];

    // [tambahan] Halaman intro (tidak digambar di sequence diagram UC-01)
    // PIC kode: Satya Azka Aqilla (UC-01)
    public function splash()
    {
        // [tambahan] tidak ada pesan di sequence diagram (halaman intro)
        return view('pages.auth.splash');
    }

    // ---------------------------------------------------------------
    // Login testing: username + password dari tabel profil_pengguna
    // ---------------------------------------------------------------
    // Diagram awal "Login MyITS v1.1": 1: Klik tombol login -> 1.1: showLogin() -> 1.1.1: showLogin()
    //   1.1.2: Form Login -> 1.2: Tampilkan form login -> 1.3: Halaman Login Tampil
    // PIC kode: Satya Azka Aqilla (UC-01)
    public function showLogin()
    {
        // 1.1.1: showLogin() -> 1.1.2: Form Login
        return view('pages.auth.halaman_login');
    }

    // [tambahan] Login testing tanpa MyITS
    // Mengacu diagram lama "Login Akun Peminjam Eksternal v1.1" (tidak ada di sequence diagram final UC-01):
    //   3: Klik Login -> 3.1: Kirim data login -> 3.1.1: login()
    //   3.1.1.1: Cek data login -> 3.1.1.2: Load data akun -> 3.1.1.3: Validasi email & password
    //   [Data valid] 3.1.1.4: Data valid -> 3.1.2: Buka menu -> 3.1.2.1: Tampilkan menu utama
    //   [Data tidak valid] 3.1.1.5: Tidak valid -> 3.1.1.5.1: Tampilkan pesan error -> 3.1.1.5.1.1: Pesan error
    // CATATAN (beda dari diagram awal, logika): diagram untuk Peminjam Eksternal dengan email + password.
    //   Di kode login memakai username + password tabel profil_pengguna untuk akun testing mahasiswa, karena
    //   peminjam eksternal tidak diimplementasikan pada versi ini. Alasan: kebutuhan pengujian tanpa MyITS asli.
    // CATATAN (tambahan): pembatasan 5 percobaan gagal per menit per username dan IP (RateLimiter). Alasan:
    //   mencegah tebak-tebakan password (persyaratan keamanan SR-20).
    // PIC kode: Satya Azka Aqilla (UC-01)
    public function login(Request $request)
    {
        // [tambahan] tidak ada pesan di sequence diagram UC-01 (login akun testing username + password)
        $data = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], self::PESAN);

        // Maksimal 5 percobaan gagal per menit untuk tiap pasangan username + IP (SR-20).
        $kunci = 'login|'.Str::lower($data['username']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            return back()
                ->withErrors(['username' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.'])
                ->onlyInput('username');
        }

        // Auth::attempt mencari baris profil_pengguna dengan username tsb,
        // lalu mencocokkan password dengan hash bcrypt.
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            RateLimiter::hit($kunci, 60);

            return back()
                ->withErrors(['username' => 'Username atau password salah.'])
                ->onlyInput('username');
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate();
        $this->catatWaktuLogin();

        return redirect()->intended(route('home'));
    }

    // ---------------------------------------------------------------
    // Sign Up: simpan ke mahasiswa_its lalu profil_pengguna
    // ---------------------------------------------------------------
    // PIC kode: Satya Azka Aqilla (UC-01)
    public function showSignup()
    {
        // [tambahan] tidak ada pesan di sequence diagram (halaman Sign Up)
        return view('pages.auth.signup');
    }

    // UC-01 (Satya): Sign Up. Validasi, simpan ke mahasiswa_its dan profil_pengguna, lalu langsung login.
    // PIC kode: Satya Azka Aqilla (UC-01)
    public function register(Request $request)
    {
        // [tambahan] tidak ada pesan di sequence diagram (simpan Sign Up)
        $data = $request->validate([
            'nama'      => 'required|string|max:100',
            'nrp'       => 'required|string|max:20|unique:mahasiswa_its,nrp',
            'email_its' => 'required|email|max:100|unique:mahasiswa_its,email_its',
            'username'  => 'required|string|max:50|unique:profil_pengguna,username',
            'password'  => 'required|string|min:6',
        ], self::PESAN);

        // Dua insert dijalankan bersama: kalau salah satu gagal, keduanya dibatalkan.
        $akun = DB::transaction(function () use ($data) {
            $mahasiswa = Mahasiswa::create([
                'nrp'       => $data['nrp'],
                'nama'      => $data['nama'],
                'email_its' => $data['email_its'],
            ]);

            return ProfilPengguna::create([
                'id_mahasiswa' => $mahasiswa->id,
                'username'     => $data['username'],
                'password'     => Hash::make($data['password']), // disimpan sebagai hash, bukan teks asli
            ]);
        });

        Auth::login($akun);
        $request->session()->regenerate();
        $this->catatWaktuLogin();

        return redirect()->route('home');
    }

    // ---------------------------------------------------------------
    // Simulasi MyITS SSO (tanpa verifikasi password sungguhan)
    // ---------------------------------------------------------------

    // Arahkan ke halaman login MyITS (halaman Sign In Options, tanpa data akun)
    // Diagram awal "Login MyITS v1.1": 2: Klik tombol MyITS Account -> 2.1: redirectToMyITS()
    //   2.1.1: redirectToMyITS() -> 2.1.2: Arahkan ke halaman login ITS -> 2.1.3: showPilihAkunITS()
    //   2.1.3.1: Tampilkan pilihan akun
    // CATATAN (beda dari diagram awal, logika): nama "redirect" tetap dipakai walau tidak mengalihkan ke situs
    //   MyITS sungguhan. Alasan: MyITS disimulasikan oleh halaman-halaman di aplikasi ini sendiri.
    // PIC kode: Satya Azka Aqilla (UC-01)
    public function redirectToMyITS()
    {
        // 2.1.1: redirect toMyITS() -> 2.1.2: Arahkan ke halaman login ITS
        // 2.1.3: showPilihAkunITS()
        return $this->showPilihAkunITS();
    }

    // 2.1.3: showPilihAkunITS() -> 2.1.3.1: Tampilkan pilihan akun
    // PIC kode: Satya Azka Aqilla (UC-01)
    private function showPilihAkunITS()
    {
        // 2.1.3: showPilihAkunITS() -> 2.1.3.1: Tampilkan pilihan akun
        return view('pages.auth.halaman_pilih_akun_its');
    }

    // [tambahan] Halaman email MyITS (kolom email kosong)
    // Diagram awal: 3: Klik tombol sign-in option -> 3.1: Buka halaman akun student -> 3.1.1: Tampilkan form email
    //   (di diagram ini pesan layar saja; di kode ia method karena memuat view).
    // PIC kode: Satya Azka Aqilla (UC-01)
    public function showEmailITS()
    {
        // 3.1: Buka halaman akun student -> 3.1.1: Tampilkan form email (pesan antar-boundary)
        return view('pages.auth.halaman_email_its');
    }

    // [tambahan] Halaman password MyITS. Email dicek dulu: harus ada di mahasiswa_its.
    // Diagram awal: 5: Isi email ITS -> 6: Klik tombol next -> 6.1: Buka halaman password -> 6.1.1: Tampilkan form password
    // CATATAN (tambahan): email dicek lebih dulu ke tabel mahasiswa_its sebelum form password muncul. Alasan:
    //   mensimulasikan MyITS yang menolak email yang tidak dikenal, tanpa harus mengisi password dulu.
    // PIC kode: Satya Azka Aqilla (UC-01)
    public function showPasswordITS(Request $request)
    {
        // 6.1: Buka Halaman password -> 6.1.1: Tampilkan form password (pesan antar-boundary)
        $data = $request->validate(['email' => 'required|email']);

        if (! Mahasiswa::where('email_its', $data['email'])->exists()) {
            return redirect()->route('myits.email')
                ->withErrors(['email' => 'Email ITS tidak terdaftar.'])->withInput();
        }

        return view('pages.auth.halaman_password_its', ['email' => $data['email']]);
    }

    // Verifikasi akun mahasiswa ITS: cocokkan email_its (tidak menyimpan password),
    // lalu login memakai akun testing milik mahasiswa itu.
    // Diagram awal "Login MyITS v1.1":
    //   9: Klik tombol login -> 9.1: handleMyITSCallback() -> 9.1.1: handleMyITSCallback()   <- method ini
    //   9.1.1.1: Verifikasi email dan password
    //   9.1.1.2: Simpan data mahasiswa ITS -> 9.1.1.3: Data tersimpan
    //   9.1.1.4: Ambil data mahasiswa ITS -> 9.1.1.5: Data mahasiswa ITS diterima
    //   9.1.1.6: Login berhasil, arahkan ke menu utama -> 9.1.1.6.1: showHome() -> 9.1.1.6.1.1: Tampilkan halaman menu utama
    // CATATAN (beda dari diagram awal, logika): (1) pesan 9.1.1.1 memverifikasi email DAN password. Di kode hanya
    //   email yang dicocokkan; password tidak dicek (hanya wajib diisi). Alasan: MyITS asli tidak tersedia untuk
    //   pengembangan, jadi login disimulasikan. (2) pesan 9.1.1.2-9.1.1.3 (simpan data mahasiswa ITS) tidak
    //   dilakukan; data mahasiswa sudah ada di database (seed/Sign Up) dan hanya diambil (9.1.1.4). Alasan: tidak ada
    //   data baru dari MyITS yang perlu disimpan pada simulasi ini.
    // PIC kode: Satya Azka Aqilla (UC-01)
    public function handleMyITSCallback(Request $request)
    {
        // 9.1.1: handleMyITSCallback()
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string', // hanya simulasi, isinya tidak dicek
        ]);

        // 9.1.1.1: Verifikasi email (password tidak dicek, lihat catatan) + 9.1.1.4: Ambil data mahasiswa ITS
        $mahasiswa = Mahasiswa::where('email_its', $data['email'])->first();

        if (! $mahasiswa || ! $mahasiswa->profil) {
            return redirect()->route('myits.email')
                ->withErrors(['email' => 'Akun ini belum punya profil testing. Silakan Sign Up.'])->withInput();
        }

        // 9.1.1.5: Data mahasiswa ITS diterima -> 9.1.1.6: Login berhasil
        Auth::login($mahasiswa->profil, $request->boolean('remember'));
        $request->session()->regenerate();
        $this->catatWaktuLogin();

        // 9.1.1.6.1: showHome() (lewat redirect ke route home)
        return redirect()->intended(route('home'));
    }

    // [tambahan] Keluar
    // PIC kode: Satya Azka Aqilla (UC-01)
    public function logout(Request $request)
    {
        // [tambahan] tidak ada pesan di sequence diagram (logout)
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('splash');
    }

    // ---------------------------------------------------------------
    // Menu utama
    // ---------------------------------------------------------------
    // Diagram awal "Login MyITS v1.1": 9.1.1.6.1: showHome() -> 9.1.1.6.1.1: Tampilkan halaman menu utama
    // CATATAN (tambahan): menu utama memuat booking terdekat, ruangan terakhir dipinjam, dan rekomendasi.
    //   Alasan: ScreenList Menu Utama memiliki tiga bagian itu; diagram login hanya menggambar tujuan akhirnya.
    // PIC kode: Satya Azka Aqilla (UC-01/UC-02)
    public function showHome()
    {
        // 9.1.1.6.1: showHome() -> 9.1.1.6.1.1: Tampilkan halaman menu utama
        $mahasiswa = Auth::user()->mahasiswa;

        return view('pages.rooms.halaman_menu_utama', [
            'upcoming'    => $this->bookingTerdekat($mahasiswa->id),
            'terakhir'    => Ruangan::tandaiFavorit(Ruangan::terakhirDipinjam($mahasiswa->id, 5)),
            'rekomendasi' => Ruangan::tandaiFavorit(Ruangan::rekomendasi()->take(4)->get()),
        ]);
    }

    // Upcoming Bookings: peminjaman 'disetujui' milik user dengan jadwal terdekat yang belum lewat.
    // Data dari view v_peminjaman_tampil + lokasi dan foto_ruangan dari data_ruangan.
    // Hasil: array siap pakai untuk <x-card_booking>, atau null bila tidak ada.
    // PIC kode: Satya Azka Aqilla (UC-01/UC-02)
    private function bookingTerdekat(int $idMahasiswa): ?array
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram (bagian Upcoming Bookings di showHome)
        $hariIni = now()->toDateString();
        $jamSekarang = now()->format('H:i:s');

        // Query dasar Eloquent: booking milik user beserta ruangannya
        $dasar = fn () => PeminjamanTampil::with('ruangan:id,lokasi,foto_ruangan')
            ->where('id_mahasiswa', $idMahasiswa)
            ->orderBy('tanggal_pakai')
            ->orderBy('waktu_mulai');

        // Prioritas 1: sudah check-in, menunggu check-out. Prioritas 2: disetujui dan belum lewat.
        $b = $dasar()->where('status', 'berlangsung')->first()
            ?? $dasar()->where('status', 'disetujui')
                ->where(function ($w) use ($hariIni, $jamSekarang) {
                    $w->where('tanggal_pakai', '>', $hariIni)          // hari berikutnya
                      ->orWhere(function ($w2) use ($hariIni, $jamSekarang) {
                          $w2->where('tanggal_pakai', $hariIni)          // hari ini, belum selesai
                             ->where('waktu_selesai', '>', $jamSekarang);
                      });
                })
                ->first();

        if (! $b) {
            return null;
        }

        return [
            'id'      => $b->id,
            'judul'   => $b->kode_ruangan,
            'tanggal' => Carbon::parse($b->tanggal_pakai)->format('d F Y'),         // 20 November 2026
            'waktu'   => substr($b->waktu_mulai, 0, 5).' - '.substr($b->waktu_selesai, 0, 5).' WIB',
            'lokasi'  => $b->ruangan?->lokasi,
            'foto'    => $b->ruangan?->foto_ruangan,
            // + Satrio: status mengikuti ENUM ('disetujui'); pill "Upcoming" dan tombol Check-In muncul
            // hanya bila is_upcoming = 1 (diatur card_booking dan status_pill lewat isUpcoming)
            'status'     => $b->status,
            'isUpcoming' => (bool) $b->is_upcoming,
        ];
    }

    // Isi profil_pengguna.terakhir_login dengan waktu sekarang.
    // PIC kode: Satya Azka Aqilla (UC-01)
    private function catatWaktuLogin(): void
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram (dipakai login dan handleMyITSCallback)
        $akun = Auth::user();
        $akun->terakhir_login = now();
        $akun->save();
    }
}

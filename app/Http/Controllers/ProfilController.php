<?php

// "PIC kode" per method = yang menerapkan kode. Bila PIC use case berbeda, ditulis juga "PIC use case".
// Fitur tambahan Profil (di luar UC-01 s.d. UC-20): menu Profile, Account Info, Edit Profile,
// ganti password, dan ganti akun.

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// ProfilController: semua halaman di bawah menu Profile. Semua route-nya wajib login.
// Nama method mengikuti Katalog Penamaan. Fitur ini tidak ada di sequence diagram,
// jadi semua method di sini adalah [tambahan].
class ProfilController extends Controller
{
    // Pesan kesalahan isian dalam bahasa Indonesia (:attribute = nama kolom, lihat ATRIBUT).
    private const PESAN = [
        'required'         => ':attribute wajib diisi.',
        'string'           => ':attribute harus berupa teks.',
        'unique'           => ':attribute sudah dipakai.',
        'min'              => ':attribute minimal :min karakter.',
        'max'              => ':attribute maksimal :max karakter.',
        'confirmed'        => 'Konfirmasi password tidak sama.',
        'different'        => 'Password baru harus berbeda dengan password saat ini.',
        'current_password' => 'Password saat ini salah.',
        'image'            => ':attribute harus berupa gambar.',
        'mimes'            => ':attribute harus berformat JPG atau PNG.',
        'foto.max'         => 'Foto maksimal 2 MB.',
        'uploaded'         => 'Foto gagal diunggah. Pastikan formatnya JPG atau PNG dan ukurannya maksimal 2 MB.',
    ];

    // Nama kolom yang tampil di pesan kesalahan.
    private const ATRIBUT = [
        'nama'          => 'Nama',
        'username'      => 'Username',
        'foto'          => 'Foto',
        'password_lama' => 'Password saat ini',
        'password'      => 'Password baru',
    ];

    // [tambahan] Halaman menu Profile: identitas singkat + daftar menu.
    // PIC kode: Anastasia Azzahra Rafif (fitur tambahan Profil)
    public function showProfil()
    {
        // [tambahan] tidak ada pesan di sequence diagram (fitur Profil)
        return view('pages.profile.profil', ['mahasiswa' => Auth::user()->mahasiswa]);
    }

    // [tambahan] Halaman Account Info: semua data akun (hanya baca).
    // PIC kode: Anastasia Azzahra Rafif (fitur tambahan Profil)
    public function showInfoAkun()
    {
        // [tambahan] tidak ada pesan di sequence diagram (fitur Profil)
        $akun = Auth::user();

        return view('pages.profile.info_akun', [
            'akun'          => $akun,
            'mahasiswa'     => $akun->mahasiswa,
            'terakhirLogin' => $this->formatWaktu($akun->terakhir_login),
            'akunDibuat'    => $this->formatWaktu($akun->created_at),
        ]);
    }

    // [tambahan] Halaman Edit Profile: ubah foto, nama, username, dan password.
    // PIC kode: Anastasia Azzahra Rafif (fitur tambahan Profil)
    public function showEditProfil()
    {
        // [tambahan] tidak ada pesan di sequence diagram (fitur Profil)
        $akun = Auth::user();

        return view('pages.profile.edit_profil', [
            'akun'      => $akun,
            'mahasiswa' => $akun->mahasiswa,
        ]);
    }

    // [tambahan] Simpan foto, nama, dan username. NRP dan Email ITS tidak bisa diubah.
    // PIC kode: Anastasia Azzahra Rafif (fitur tambahan Profil)
    public function simpanProfil(Request $request)
    {
        // [tambahan] tidak ada pesan di sequence diagram (fitur Profil)
        $akun = Auth::user();
        $mahasiswa = $akun->mahasiswa;

        $data = $request->validate([
            'nama'     => 'required|string|max:100',
            'username' => [
                'required', 'string', 'max:50',
                Rule::unique('profil_pengguna', 'username')->ignore($akun->id),
            ],
            'foto'     => 'nullable|image|mimes:jpg,jpeg,png|max:2048', // maksimal 2 MB
        ], self::PESAN, self::ATRIBUT);

        $fotoLama = $mahasiswa->foto_profil;
        $fotoBaru = null;

        // File disimpan di storage/app/public/profil, diakses lewat public/storage (php artisan storage:link).
        // Nama file dibuat acak oleh Laravel, jadi nama dari pengguna tidak pernah dipakai.
        if ($request->hasFile('foto')) {
            $fotoBaru = 'storage/'.$request->file('foto')->store('profil', 'public');
        }

        // Dua update dijalankan bersama: kalau salah satu gagal, keduanya dibatalkan.
        try {
            DB::transaction(function () use ($akun, $mahasiswa, $data, $fotoBaru) {
                $mahasiswa->nama = $data['nama'];
                if ($fotoBaru) {
                    $mahasiswa->foto_profil = $fotoBaru;
                }
                $mahasiswa->save();

                $akun->username = $data['username'];
                $akun->save();
            });
        } catch (\Throwable $e) {
            // Database gagal: buang file yang baru diunggah supaya tidak menumpuk di storage.
            if ($fotoBaru) {
                Storage::disk('public')->delete(Str::after($fotoBaru, 'storage/'));
            }
            throw $e;
        }

        // Berhasil: hapus foto lama, tetapi hanya yang hasil unggahan (storage/profil/...).
        // Foto bawaan di public/images/profile/ tidak boleh dihapus.
        if ($fotoBaru && $fotoLama && str_starts_with($fotoLama, 'storage/profil/')) {
            Storage::disk('public')->delete(Str::after($fotoLama, 'storage/'));
        }

        return redirect()->route('profile')->with('status', 'Profil berhasil diperbarui.');
    }

    // [tambahan] Ganti password. Password lama wajib benar, password baru disimpan sebagai hash bcrypt.
    // PIC kode: Anastasia Azzahra Rafif (fitur tambahan Profil)
    public function gantiPassword(Request $request)
    {
        // [tambahan] tidak ada pesan di sequence diagram (fitur Profil)
        $data = $request->validate([
            'password_lama' => 'required|string|current_password',
            'password'      => 'required|string|min:6|confirmed|different:password_lama',
        ], self::PESAN, self::ATRIBUT);

        $akun = Auth::user();
        $akun->password = Hash::make($data['password']);
        $akun->save();

        // ID sesi diganti setelah password berubah, mencegah session fixation.
        $request->session()->regenerate();

        return redirect()->route('profile')->with('status', 'Password berhasil diganti.');
    }

    // [tambahan] Ganti akun: keluar dari akun ini, lalu arahkan ke halaman login.
    // PIC kode: Anastasia Azzahra Rafif (fitur tambahan Profil)
    public function gantiAkun(Request $request)
    {
        // [tambahan] tidak ada pesan di sequence diagram (fitur Profil)
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // Ubah waktu dari database menjadi teks seperti "02 December 2026, 14:30 WIB". Kosong menjadi "-".
    // PIC kode: Anastasia Azzahra Rafif (fitur tambahan Profil)
    private function formatWaktu($waktu): string
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram
        return $waktu ? Carbon::parse($waktu)->format('d F Y, H:i').' WIB' : '-';
    }
}

<?php

// Dibuat oleh: Muhammad Satrio Adjie (5026241065), kerangka method sesuai Katalog Penamaan.
// UC yang dicakup: UC-14 Memberikan Review & Rating (Thalia).
//
// Acuan: sequence diagram awal (CDR) "Memberikan Review & Rating [Mahasiswa ITS] v1.0".
// Nomor di komentar (2.1.1, 2.1.1.1, dst.) = nomor pesan pada gambar diagram tersebut.
// Setiap hal yang berbeda dari diagram ditandai "CATATAN" beserta alasannya.

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use App\Models\UlasanPeminjaman;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class UlasanController extends Controller
{
    // UC-14 (Thalia): hanya jika peminjaman milik user dan sudah selesai.
    //
    // Pesan pada diagram awal:
    //   1: Klik tombol Review Room (membuka popup_review, tanpa controller)
    //   2: Klik tombol Post
    //   2.1: Buka halaman Menampilkan menu utama
    //   2.1.1: updateRoomState()
    //   2.1.1.1: Update room status
    //   2.1.1.1.1.1: Load view menu utama
    //
    // CATATAN 1 (penamaan): nama method mengikuti diagram awal, updateRoomState() (sebelumnya addReview()).
    //   Nama yang sama juga dipakai PeminjamanController untuk Check-In/Check-Out; keduanya berbeda kelas
    //   sehingga tidak bentrok, dan route-nya berbeda (/bookings/{id}/ulasan).
    // CATATAN 2 (penamaan): lifeline controller pada diagram bernama AkunController (nama sementara).
    //   Di kode dipindah ke UlasanController karena yang disimpan adalah ulasan, bukan akun.
    public function updateRoomState(Request $request, int $id)
    {
        // 2.1.1: updateRoomState()
        // CATATAN 3 (tambahan): pencarian peminjaman milik user tidak ada di diagram. Ditambah agar
        //   ulasan hanya bisa dibuat untuk peminjaman sendiri (URL /bookings/{id}/ulasan bisa diubah user).
        $p = Peminjaman::where('id', $id)->where('id_mahasiswa', (int) Auth::user()->id_mahasiswa)->firstOrFail();

        // CATATAN 4 (tambahan): validasi rating 1-5 dan komentar maksimal 1000 karakter tidak digambar.
        //   Alasan: aturan kolom di DDL; tanpa ini bintang kosong ikut tersimpan.
        $data = $request->validate([
            'rating'   => 'required|integer|between:1,5',
            'komentar' => 'nullable|string|max:1000',
        ], [
            'rating.required'  => 'Pilih rating bintang terlebih dulu.',
            'rating.between'   => 'Pilih rating bintang terlebih dulu.',
            'komentar.max'     => 'Komentar maksimal :max karakter.',
        ]);

        // CATATAN 5 (tambahan): cek status 'selesai' dan cek "sudah diulas" tidak digambar.
        //   Alasan: aturan DDL (ulasan hanya setelah selesai, satu peminjaman satu ulasan) dan mencegah
        //   klik ganda pada tombol Post.
        if ($p->status !== 'selesai') {
            throw ValidationException::withMessages(['komentar' => 'Ulasan hanya dapat dibuat setelah booking selesai.']);
        }
        if (UlasanPeminjaman::where('id_peminjaman', $p->id)->exists()) {
            throw ValidationException::withMessages(['komentar' => 'Booking ini sudah diulas.']);
        }

        try {
            // 2.1.1.1: Update room status
            // CATATAN 6 (logika): diagram menulis "Update room status". Di kode addReview() TIDAK mengubah
            //   status peminjaman. Status sudah 'selesai' sejak Check-Out, dan ulasan adalah baris sendiri di
            //   ulasan_peminjaman, jadi yang dilakukan adalah INSERT ulasan (satu peminjaman satu ulasan).
            UlasanPeminjaman::create([
                'id_peminjaman'  => $p->id,
                'rating'         => $data['rating'],
                'komentar'       => $data['komentar'] ?? null,
                'tanggal_ulasan' => now(),
            ]);
        } catch (QueryException $e) {
            // Aturan database (trigger / satu ulasan per booking)
            throw ValidationException::withMessages(['komentar' => 'Ulasan gagal disimpan. Coba lagi.']);
        }

        // 2.1.1.1.1.1: Load view menu utama
        // ScreenList: setelah Post kembali ke menu utama.
        return redirect()->route('home')->with('status', 'Terima kasih, ulasanmu sudah terkirim.');
    }
}

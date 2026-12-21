<?php

// "PIC kode" per method = yang menerapkan kode (Pembagian_Tugas_Roomaster.xlsx). Bila pembuat sequence diagram
// pada Dokumen CDR v1.0 berbeda, ditulis juga "PIC diagram CDR".
// UC yang dicakup: UC-14 Memberikan Review & Rating (kode: Thalia; PIC diagram CDR: Satrio).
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
    // UC-14 (kode: Thalia): hanya jika peminjaman milik user dan sudah selesai.
    //
    // Pesan pada diagram awal:
    //   1: Klik tombol Review Room (membuka popup_review, tanpa controller)
    //   2: Klik tombol Post
    //   2.1: Buka halaman Menampilkan menu utama
    //   2.1.1: addReview()
    //   2.1.1.1: Tambah Ulasan (ke entity Ulasan Peminjaman) -> 2.1.1.1.1: (diterima)
    //   2.1.1.1.1.1: Load view menu_utama
    //   [alt] 3: Klik tombol Cancel (popup ditutup, tanpa controller)
    //
    // Nama method dan lifeline controller mengikuti diagram CDR "Memberikan Review & Rating [Mahasiswa ITS] v1.0"
    //   dan Penggabungan Class Diagram: UlasanController::addReview(). Sebelumnya bernama updateRoomState(),
    //   padahal updateRoomState() pada diagram adalah pesan Check-In/Check-Out (PeminjamanController).
    // PIC kode: Thalia Harnum Fathina (UC-14) | PIC diagram CDR: Muhammad Satrio Adjie
    public function addReview(Request $request, int $id)
    {
        // 2.1.1: addReview()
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
            // 2.1.1.1: Tambah Ulasan -> INSERT satu baris ulasan_peminjaman (sesuai diagram)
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

        // 2.1.1.1.1.1: Load view menu_utama
        // CATATAN (logika): menu utama dibuka lewat redirect, bukan view langsung. Alasan: pola Post/Redirect/Get,
        //   supaya refresh halaman tidak mengirim ulasan dua kali (akan ditolak aturan satu ulasan per booking).
        return redirect()->route('home')->with('status', 'Terima kasih, ulasanmu sudah terkirim.');
    }
}

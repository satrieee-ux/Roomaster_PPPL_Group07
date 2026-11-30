<?php

// Dibuat oleh: Muhammad Satrio Adjie (5026241065), kerangka method sesuai Katalog Penamaan.
// UC yang dicakup: UC-14 Memberikan Review & Rating (Thalia).

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UlasanController extends Controller
{
    // UC-14 (Thalia): hanya jika peminjaman milik user dan sudah selesai
    public function addReview(Request $request, int $id) {
        // + Satrio: rating wajib 1-5 supaya bintang kosong tidak lolos; pesan tampil di bawah kolom
        $p = Peminjaman::where('id', $id)->where('id_mahasiswa', (int) Auth::user()->id_mahasiswa)->firstOrFail();

        // Browser mengirim baris baru sebagai CRLF; samakan dulu supaya hitungan karakternya sama dengan di layar.
        if (is_string($request->input('komentar'))) {
            $request->merge(['komentar' => str_replace("\r\n", "\n", $request->input('komentar'))]);
        }

        $data = $request->validate([
            'rating'   => 'required|integer|between:1,5',
            'komentar' => 'nullable|string|max:1000',
        ], [
            'rating.required'  => 'Pilih rating bintang terlebih dulu.',
            'rating.between'   => 'Pilih rating bintang terlebih dulu.',
            'komentar.max'     => 'Komentar maksimal :max karakter.',
        ]);

        if ($p->status !== 'selesai') {
            throw ValidationException::withMessages(['komentar' => 'Ulasan hanya dapat dibuat setelah booking selesai.']);
        }
        if (DB::table('ulasan_peminjaman')->where('id_peminjaman', $p->id)->exists()) {
            throw ValidationException::withMessages(['komentar' => 'Booking ini sudah diulas.']);
        }

        try {
            DB::table('ulasan_peminjaman')->insert([
                'id_peminjaman' => $p->id,
                'rating'        => $data['rating'],
                'komentar'      => $data['komentar'] ?? null,
                'tanggal_ulasan' => now(),
            ]);
        } catch (QueryException $e) {
            // Aturan database (trigger / satu ulasan per booking)
            throw ValidationException::withMessages(['komentar' => 'Ulasan gagal disimpan. Coba lagi.']);
        }

        // ScreenList: setelah Post kembali ke menu utama.
        return redirect()->route('home')->with('status', 'Terima kasih, ulasanmu sudah terkirim.');
    }
}

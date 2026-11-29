<?php

// Dibuat oleh: Anastasia Azzahra Rafif (5026241036)
// UC-15 Mengirim Pesan

namespace App\Http\Controllers;

use App\Models\InformasiTu;
use App\Support\KirimSekali;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PesanController extends Controller
{
    // UC-15: kirim pesan. Input bernama isi_pesan (lihat component_chatbar)
    public function addMessage(Request $request, int $id)
    {
        $me = (int) Auth::user()->id_mahasiswa;   // ASSUMPTION: lihat LaporanController

        $isi = $this->isiPesan($request);

        $ada = DB::table('percakapan')
            ->where('id', $id)
            ->where(fn ($q) => $q->where('id_mahasiswa_1', $me)->orWhere('id_mahasiswa_2', $me))
            ->exists();
        abort_if(! $ada, 404);

        $this->simpanSekali($request, fn () => DB::table('pesan')->insert([
            'id_percakapan' => $id,
            'id_pengirim'   => $me,
            'isi_pesan'     => $isi,
            'waktu_kirim'   => now(),
            'sudah_dibaca'  => 0,
        ]));

        return redirect()->route('chat.show', $id);
    }

    // Kirim pesan ke PIC TU. Simulasi: hanya disimpan, tidak ada balasan.
    public function addMessageTu(Request $request, int $idTu)
    {
        InformasiTu::findOrFail($idTu);
        $isi = $this->isiPesan($request);

        $this->simpanSekali($request, fn () => DB::table('pesan_tu')->insert([
            'id_mahasiswa' => (int) Auth::user()->id_mahasiswa,
            'id_tu'        => $idTu,
            'isi_pesan'    => $isi,
            'waktu_kirim'  => now(),
        ]));

        return redirect()->route('chat.tu.show', $idTu);
    }

    // Simpan pesan sekali saja per form, walau permintaannya terkirim dua kali.
    // Pesan berisi sama yang memang diketik ulang tetap tersimpan karena tokennya berbeda.
    private function simpanSekali(Request $request, callable $simpan): void
    {
        if (! KirimSekali::klaim($request)) {
            return;
        }

        try {
            $simpan();
        } catch (\Throwable $e) {
            KirimSekali::lepas($request);
            throw $e;
        }
    }

    // Baris baru dari textarea dikirim sebagai CRLF; disamakan ke LF supaya hitungan 1000 karakter
    // sama dengan di browser.
    private function isiPesan(Request $request): string
    {
        if (is_string($isi = $request->input('isi_pesan'))) {   // bukan teks: biar ditolak validasi
            $request->merge(['isi_pesan' => str_replace("\r\n", "\n", $isi)]);
        }

        return $request->validate(
            ['isi_pesan' => ['required', 'string', 'max:1000']],
            ['isi_pesan.required' => 'Pesan tidak boleh kosong.', 'isi_pesan.max' => 'Pesan maksimal :max karakter.']
        )['isi_pesan'];
    }
}

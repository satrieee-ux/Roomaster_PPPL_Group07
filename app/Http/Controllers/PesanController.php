<?php

// "PIC kode" per method = yang menerapkan kode (Pembagian_Tugas_Roomaster.xlsx). Bila pembuat sequence diagram
// pada Dokumen CDR v1.0 berbeda, ditulis juga "PIC diagram CDR".
// UC-15 Mengirim Pesan
//
// Acuan: sequence diagram awal (CDR) "Mengirim Pesan [Mahasiswa ITS] v1.0" dan "[Tata Usaha] v1.0"
// (folder Drive "Pesan"). Nomor di komentar = nomor pesan pada gambar diagram. Hal yang berbeda dari
// diagram ditandai "CATATAN" + alasannya. Akses data memakai Eloquent ORM (tanpa DB::table).

namespace App\Http\Controllers;

use App\Models\InformasiTu;
use App\Models\Percakapan;
use App\Models\Pesan;
use App\Models\PesanTu;
use App\Support\KirimSekali;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PesanController extends Controller
{
    // UC-15: kirim pesan. Input bernama isi_pesan (lihat component_chatbar)
    // Diagram awal:
    //   1: Klik tombol Chat
    //   1.1: Buka halaman Mengirim pesan dengan peminjam
    //   1.1.1: addMessage()               <- method ini
    //   1.1.1.1: Tambah Chat (simpan ke tabel pesan)
    //   1.1.1.1.1.1: Load view mengirim pesan
    // CATATAN (beda dari diagram awal, penamaan): lifeline controller pada diagram bernama AkunController
    //   (nama sementara saat diagram dibuat). Di kode method ada di PesanController sesuai Katalog Penamaan.
    //   Alasan: AkunController hanya mengurus login, daftar, dan beranda.
    // PIC kode: Anastasia Azzahra Rafif (UC-15) | PIC diagram CDR: Muhammad Satrio Adjie
    public function addMessage(Request $request, int $id)
    {
        $me = (int) Auth::user()->id_mahasiswa;   // ASSUMPTION: lihat LaporanController

        // CATATAN (tambahan, tidak ada di diagram): validasi isi pesan (wajib, maks 1000 karakter) dan
        //   pemeriksaan bahwa percakapan milik user. Alasan: tanpa itu pesan kosong tersimpan dan user bisa
        //   menulis ke percakapan orang lain dengan mengubah id di URL.
        [$isi, $lampiran] = $this->bacaPesan($request);

        $ada = Percakapan::milik($me)->where('id', $id)->exists();
        abort_if(! $ada, 404);

        // 1.1.1.1: Tambah Chat (INSERT pesan). Trigger trg_pesan_ai membuat notifikasi untuk lawan bicara.
        // CATATAN (tambahan): simpanSekali() mencegah pesan tersimpan dua kali jika tombol kirim ditekan dua kali.
        $this->simpanSekali($request, fn () => Pesan::create([
            'id_percakapan' => $id,
            'id_pengirim'   => $me,
            'isi_pesan'     => $isi,
            'waktu_kirim'   => now(),
            'sudah_dibaca'  => 0,
        ] + $this->dataLampiran($lampiran)));

        // 1.1.1.1.1.1: Load view mengirim pesan (redirect ke halaman percakapan, pola Post/Redirect/Get)
        return redirect()->route('chat.show', $id);
    }

    // Kirim pesan ke PIC TU. Simulasi: hanya disimpan, tidak ada balasan.
    // Diagram awal "Mengirim Pesan [Tata Usaha] v1.0": pesan 1 s.d. 1.1.1.1.1.1 sama dengan addMessage().
    // CATATAN (beda dari diagram awal, logika): diagram menggambar TU sebagai aktor yang berbalas pesan.
    //   Di kode TU tidak punya akun; pesan disimpan di tabel pesan_tu tanpa balasan. Alasan: sistem hanya
    //   menyimulasikan TU (tidak ada login TU), jadi tabel dan method dipisah dari percakapan antar mahasiswa.
    // CATATAN (beda dari diagram awal, penamaan): method terpisah addMessageTu() (bukan addMessage()),
    //   agar jelas tujuannya TU dan tabel penyimpanannya berbeda.
    // PIC kode: Anastasia Azzahra Rafif (UC-15) | PIC diagram CDR: Muhammad Satrio Adjie
    public function addMessageTu(Request $request, int $idTu)
    {
        InformasiTu::findOrFail($idTu);
        [$isi, $lampiran] = $this->bacaPesan($request);

        // 1.1.1.1: Tambah Chat (INSERT pesan_tu)
        $this->simpanSekali($request, fn () => PesanTu::create([
            'id_mahasiswa' => (int) Auth::user()->id_mahasiswa,
            'id_tu'        => $idTu,
            'isi_pesan'    => $isi,
            'waktu_kirim'  => now(),
        ] + $this->dataLampiran($lampiran)));

        // 1.1.1.1.1.1: Load view mengirim pesan
        return redirect()->route('chat.tu.show', $idTu);
    }

    // Simpan pesan sekali saja per form, walau permintaannya terkirim dua kali.
    // Pesan berisi sama yang memang diketik ulang tetap tersimpan karena tokennya berbeda.
    // PIC kode: Anastasia Azzahra Rafif (UC-15) | PIC diagram CDR: Muhammad Satrio Adjie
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
    // CATATAN (tambahan, tidak ada di diagram awal): lampiran gambar/PDF (tombol klip di chat bar).
    //   Alasan: permintaan tim setelah asistensi; pesan boleh berisi teks, lampiran, atau keduanya.
    // Hasil: [teks (boleh ''), UploadedFile atau null].
    // PIC kode: Anastasia Azzahra Rafif (UC-15) | PIC diagram CDR: Muhammad Satrio Adjie
    private function bacaPesan(Request $request): array
    {
        if (is_string($isi = $request->input('isi_pesan'))) {   // bukan teks: biar ditolak validasi
            $request->merge(['isi_pesan' => str_replace("\r\n", "\n", $isi)]);
        }

        $data = $request->validate([
            'isi_pesan' => ['nullable', 'string', 'max:1000'],
            'lampiran'  => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'isi_pesan.max'     => 'Pesan maksimal :max karakter.',
            'lampiran.mimes'    => 'Lampiran harus berupa JPG, PNG, WEBP, atau PDF.',
            'lampiran.max'      => 'Ukuran lampiran maksimal 5 MB.',
            'lampiran.file'     => 'Lampiran gagal diunggah. Coba lagi.',
            'lampiran.uploaded' => 'Lampiran gagal diunggah. Ukurannya mungkin melebihi batas server.',
        ]);

        $teks = $data['isi_pesan'] ?? '';
        $file = $request->file('lampiran');
        if (trim($teks) === '' && ! $file) {
            throw ValidationException::withMessages(['isi_pesan' => 'Pesan tidak boleh kosong.']);
        }

        return [$teks, $file];
    }

    // Kolom lampiran untuk tabel pesan / pesan_tu. File disimpan di storage/app/public/lampiran_chat
    // (diakses lewat asset('storage/...'), sama seperti bukti laporan). Tanpa lampiran: semua kolom NULL.
    // PIC kode: Anastasia Azzahra Rafif (UC-15) | PIC diagram CDR: Muhammad Satrio Adjie
    private function dataLampiran(?UploadedFile $file): array
    {
        if (! $file) {
            return [];
        }

        return [
            'lampiran_path'   => $file->store('lampiran_chat', 'public'),
            'lampiran_nama'   => $file->getClientOriginalName(),
            'lampiran_jenis'  => str_starts_with((string) $file->getMimeType(), 'image') ? 'gambar' : 'pdf',
            'lampiran_ukuran' => $file->getSize(),
        ];
    }
}

<?php

// "PIC kode" per method = yang menerapkan kode. Bila PIC use case berbeda, ditulis juga "PIC use case".
// UC-15 Mengirim Pesan (buka percakapan), UC-16 Melihat Daftar Percakapan
// Diperbaiki oleh: Muhammad Satrio Adjie (5026241065), tambah prefix pages. pada view
//
// Acuan: sequence diagram awal (CDR) "Melihat Daftar Percakapan v1.0" dan "Mengirim Pesan v1.0"
// (folder Drive "Pesan"). Nomor di komentar = nomor pesan pada gambar diagram. Hal yang berbeda dari
// diagram ditandai "CATATAN" + alasannya. Akses data memakai Eloquent ORM (tanpa DB::table).

namespace App\Http\Controllers;

use App\Models\InformasiTu;
use App\Models\Mahasiswa;
use App\Models\Notifikasi;
use App\Models\Percakapan;
use App\Models\Pesan;
use App\Models\PesanTu;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    // id mahasiswa yang sedang login (asumsi sama dengan LaporanController).
    // PIC kode: Anastasia Azzahra Rafif (UC-15/UC-16) | PIC use case: Muhammad Satrio Adjie (UC-15), Anastasia Azzahra Rafif (UC-16)
    private function mahasiswaId(): int
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram
        return (int) Auth::user()->id_mahasiswa;   // ASSUMPTION: lihat LaporanController
    }

    // UC-16: daftar percakapan. Lawan bicara = mahasiswa_its (guide 5.7)
    // Diagram awal "Melihat Daftar Percakapan v1.0":
    //   1: klik ikon pesan -> 1.1: buka halaman daftar percakapan
    //   1.1.1: ambilDaftarPercakapan()            <- method ini
    //   1.1.1.1: getPercakapan() -> 1.1.1.1.1: daftarPercakapan() -> 1.1.1.1.1.1: daftarPercakapan()
    //   1.1.1.1.1.1.1: load view -> 1.1.1.1.1.1.1.1: tampilkan daftar percakapan
    // getPercakapan() (pesan ke kelas Percakapan) ada di model App\Models\Percakapan, sesuai diagram.
    // CATATAN (tambahan, tidak ada di diagram): tiap baris memuat pesan terakhir, jumlah belum dibaca, dan
    //   foto lawan bicara, serta digabung dengan percakapan PIC TU (percakapanTu). Alasan: kartu daftar
    //   percakapan pada ScreenList menampilkan pratinjau, jam, dan badge belum dibaca.
    // PIC kode: Anastasia Azzahra Rafif (UC-16)
    public function ambilDaftarPercakapan()
    {
        // 1.1.1: ambilDaftarPercakapan()
        $me = $this->mahasiswaId();

        // 1.1.1.1: getPercakapan() + 1.1.1.1.1: daftarPercakapan
        $conversations = Percakapan::getPercakapan($me)
            ->map(function ($p) use ($me) {
                $other   = Mahasiswa::find($p->idLawan($me));

                // ASSUMPTION: kolom pesan.id_percakapan
                $last = Pesan::where('id_percakapan', $p->id)
                    ->orderByDesc('waktu_kirim')
                    ->first();

                $unread = Pesan::where('id_percakapan', $p->id)
                    ->where('id_pengirim', '!=', $me)
                    ->where('sudah_dibaca', 0)
                    ->count();

                return [
                    'id'      => $p->id,
                    'name'    => $other->nama ?? 'Unknown',
                    'avatar'  => $other->foto_profil ?? null,
                    'preview' => $this->pratinjau($last),
                    'time'    => $last ? Carbon::parse($last->waktu_kirim)->format('H:i') : '',
                    'unread'  => $unread,
                    'sort'    => $last->waktu_kirim ?? '',
                    'href'    => route('chat.show', $p->id),
                ];
            })
            ->concat($this->percakapanTu($me))
            ->sortByDesc('sort')
            ->values()
            ->all();
        // 1.1.1.1.1.1: daftarPercakapan() (hasil diurutkan: percakapan terbaru di atas)

        // Daftar kontak untuk tombol New Message: PIC TU beserta ruangan yang dipegang.
        $kontakTu = InformasiTu::with(['ruangan' => fn ($q) => $q->orderBy('kode_ruangan')])
            ->orderBy('nama')->get();

        // 1.1.1.1.1.1.1: load view -> 1.1.1.1.1.1.1.1: tampilkan daftar percakapan
        return view('pages.inbox.halaman_daftar_percakapan', compact('conversations', 'kontakTu'));
    }

    // Percakapan dengan PIC TU yang sudah pernah dikirimi pesan.
    // PIC kode: Anastasia Azzahra Rafif (UC-16)
    private function percakapanTu(int $me)
    {
        // bagian dari 1.1.1.1: getPercakapan() (percakapan dengan TU)
        // CATATAN (tambahan, tidak ada di diagram awal): percakapan dengan PIC TU. Alasan: ScreenList menambah
        //   tombol New Message ke PIC TU; datanya di tabel pesan_tu, terpisah dari percakapan antar mahasiswa.
        return PesanTu::with('tu:id,nama,foto_profil')
            ->where('id_mahasiswa', $me)
            ->orderByDesc('waktu_kirim')
            ->orderByDesc('id')
            ->get()
            ->unique('id_tu')
            ->map(fn ($m) => [
                'id'      => 'tu-'.$m->id_tu,
                'name'    => $m->tu->nama,
                'avatar'  => $m->tu->foto_profil,
                'preview' => $this->pratinjau($m),
                'time'    => Carbon::parse($m->waktu_kirim)->format('H:i'),
                'unread'  => 0,
                'sort'    => $m->waktu_kirim,
                'href'    => route('chat.tu.show', $m->id_tu),
            ])
            ->values();
    }

    // Ruang chat dengan PIC TU. Simulasi: pesan tersimpan, tidak ada balasan.
    // CATATAN (tambahan, tidak ada di diagram awal): diagram "Mengirim Pesan [Tata Usaha]" menggambar TU
    //   sebagai pihak yang membalas. Di kode TU disimulasikan (tanpa akun), jadi halaman ini hanya menampilkan
    //   pesan yang pernah dikirim user. Alasan: tidak ada login TU di sistem.
    // PIC kode: Anastasia Azzahra Rafif (UC-15) | PIC use case: Muhammad Satrio Adjie
    public function showTu(int $idTu)
    {
        // [tambahan] tidak ada pesan di sequence diagram (percakapan dengan TU)
        $me = $this->mahasiswaId();
        $tu = InformasiTu::with('ruangan')->findOrFail($idTu);
        $meAvatar = Mahasiswa::where('id', $me)->value('foto_profil');

        $messages = PesanTu::where('id_mahasiswa', $me)->where('id_tu', $idTu)
            ->orderBy('waktu_kirim')->orderBy('id')
            ->get()
            ->map(fn ($m) => $this->gelembung('out', $m->isi_pesan, $m->waktu_kirim, $meAvatar, false, $this->lampiran($m)))
            ->all();

        $kode = $tu->ruangan->pluck('kode_ruangan')->sort()->implode(', ');

        return view('pages.inbox.pesan', [
            'admin'    => ['name' => $tu->nama, 'avatar' => $tu->foto_profil],
            'subjudul' => $kode ? 'PIC TU '.$kode : 'PIC TU',
            'sendUrl'  => route('chat.tu.send', $tu->id),
            'messages' => $messages,
            'segarkan' => false,
        ]);
    }

    // Data lampiran untuk gelembung (null bila pesan tanpa lampiran).
    // CATATAN (tambahan, tidak ada di diagram awal): lampiran gambar/PDF pada chat. Lihat PesanController::bacaPesan().
    // PIC kode: Anastasia Azzahra Rafif (UC-15/UC-16) | PIC use case: Muhammad Satrio Adjie (UC-15), Anastasia Azzahra Rafif (UC-16)
    private function lampiran($m): ?array
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram
        if (! $m->lampiran_path) {
            return null;
        }

        return [
            'url'    => asset('storage/'.$m->lampiran_path),
            'jenis'  => $m->lampiran_jenis,
            'nama'   => $m->lampiran_nama,
            'ukuran' => (int) $m->lampiran_ukuran,
        ];
    }

    // Teks pratinjau di daftar percakapan: isi pesan, atau nama lampiran bila pesannya hanya lampiran.
    // PIC kode: Anastasia Azzahra Rafif (UC-15/UC-16) | PIC use case: Muhammad Satrio Adjie (UC-15), Anastasia Azzahra Rafif (UC-16)
    private function pratinjau($m): string
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram
        if (! $m) {
            return '';
        }

        return $m->isi_pesan !== '' ? $m->isi_pesan : 'Lampiran: '.$m->lampiran_nama;
    }

    // Satu gelembung untuk x-chat_bubble. dibaca: null = pesan masuk.
    // PIC kode: Anastasia Azzahra Rafif (UC-15/UC-16) | PIC use case: Muhammad Satrio Adjie (UC-15), Anastasia Azzahra Rafif (UC-16)
    private function gelembung(string $sisi, string $isi, string $waktu, ?string $avatar, ?bool $dibaca, ?array $lampiran = null): array
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram
        $w = Carbon::parse($waktu);

        return [
            'side'    => $sisi,
            'text'    => $isi,
            'time'    => $w->format('H:i'),
            'tanggal' => $w->isToday() ? 'Today' : ($w->isYesterday() ? 'Yesterday' : $w->translatedFormat('l, d M Y')),
            'avatar'  => $avatar,
            'read'    => $dibaca,
            'lampiran' => $lampiran,
        ];
    }

    // UC-15: buka satu percakapan, tandai pesan lawan sudah dibaca
    // Diagram awal "Mengirim Pesan v1.0":
    //   1: Klik tombol Chat -> 1.1: Buka halaman Mengirim pesan dengan peminjam   <- method ini (menampilkan halaman)
    //   1.1.1.1.1.1: Load view mengirim pesan (setelah addMessage() di PesanController)
    // CATATAN (tambahan, tidak ada di diagram): membuka percakapan menandai pesan lawan dan notifikasi
    //   "pesan baru" dari lawan itu sudah dibaca. Alasan: badge belum dibaca di daftar percakapan dan di
    //   ikon pesan harus turun setelah percakapan dibuka.
    // CATATAN (beda dari diagram awal, logika): pada diagram pesan 1.1 langsung memanggil addMessage()
    //   (1.1.1.1: Tambah Chat) lalu memuat view mengirim_pesan. Di kode membuka halaman (GET, show()) dipisah
    //   dari mengirim pesan (POST, addMessage()). Alasan: membuka halaman tidak boleh menambah data.
    // PIC kode: Anastasia Azzahra Rafif (UC-15) | PIC use case: Muhammad Satrio Adjie
    public function show(int $id)
    {
        // UC-15: halaman mengirim_pesan (pada diagram dimuat oleh 1.1.1.1.1.1, lihat catatan)
        $me = $this->mahasiswaId();

        // CATATAN (tambahan): hanya peserta percakapan yang boleh membuka; selain itu 404.
        $p = Percakapan::milik($me)->where('id', $id)->first();
        abort_if(! $p, 404);

        $other    = Mahasiswa::find($p->idLawan($me));
        $meAvatar = Mahasiswa::where('id', $me)->value('foto_profil');

        Pesan::where('id_percakapan', $id)
            ->where('id_pengirim', '!=', $me)
            ->where('sudah_dibaca', 0)
            ->update(['sudah_dibaca' => 1]);

        // Notifikasi "pesan baru" dari lawan bicara ini dianggap sudah dibaca.
        Notifikasi::milik($me)->where('kategori', 'pesan')->belumDibaca()
            ->where('judul', mb_substr('Pesan baru dari '.($other->nama ?? ''), 0, 100))
            ->update(['sudah_dibaca' => 1]);

        $rows = Pesan::where('id_percakapan', $id)->orderBy('waktu_kirim')->orderBy('id')->get();

        $messages = $rows->map(function ($m) use ($me, $meAvatar, $other) {
            $keluar = $m->id_pengirim == $me;

            return $this->gelembung(
                $keluar ? 'out' : 'in',     // sesuai x-chat_bubble
                $m->isi_pesan,
                $m->waktu_kirim,
                $keluar ? $meAvatar : ($other->foto_profil ?? null),
                $keluar ? (bool) $m->sudah_dibaca : null,
                $this->lampiran($m),
            );
        })->all();

        return view('pages.inbox.pesan', [
            // Nama variabel $admin dipertahankan supaya pesan.blade.php tetap cocok
            'admin'    => ['name' => $other->nama ?? 'Unknown', 'avatar' => $other->foto_profil ?? null],
            'subjudul' => null,
            'sendUrl'  => route('chat.send', $id),
            'messages' => $messages,
            'segarkan' => true,
        ]);
    }
}

<?php

// Dibuat oleh: Anastasia Azzahra Rafif (5026241036)
// UC-15 Mengirim Pesan (buka percakapan), UC-16 Melihat Daftar Percakapan
// Diperbaiki oleh: Muhammad Satrio Adjie (5026241065), tambah prefix pages. pada view

namespace App\Http\Controllers;

use App\Models\InformasiTu;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    // id mahasiswa yang sedang login (asumsi sama dengan LaporanController).
    private function mahasiswaId(): int
    {
        return (int) Auth::user()->id_mahasiswa;   // ASSUMPTION: lihat LaporanController
    }

    // UC-16: daftar percakapan. Lawan bicara = mahasiswa_its (guide 5.7)
    public function ambilDaftarPercakapan()
    {
        $me = $this->mahasiswaId();

        $conversations = DB::table('percakapan as p')
            ->where(fn ($q) => $q->where('p.id_mahasiswa_1', $me)->orWhere('p.id_mahasiswa_2', $me))
            ->get()
            ->map(function ($p) use ($me) {
                $otherId = $p->id_mahasiswa_1 == $me ? $p->id_mahasiswa_2 : $p->id_mahasiswa_1;
                $other   = DB::table('mahasiswa_its')->where('id', $otherId)->first();

                // ASSUMPTION: kolom pesan.id_percakapan
                $last = DB::table('pesan')
                    ->where('id_percakapan', $p->id)
                    ->orderByDesc('waktu_kirim')
                    ->first();

                $unread = DB::table('pesan')
                    ->where('id_percakapan', $p->id)
                    ->where('id_pengirim', '!=', $me)
                    ->where('sudah_dibaca', 0)
                    ->count();

                return [
                    'id'      => $p->id,
                    'name'    => $other->nama ?? 'Unknown',
                    'avatar'  => $other->foto_profil ?? null,
                    'preview' => $last->isi_pesan ?? '',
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

        // Daftar kontak untuk tombol New Message: PIC TU beserta ruangan yang dipegang.
        $kontakTu = InformasiTu::with(['ruangan' => fn ($q) => $q->orderBy('kode_ruangan')])
            ->orderBy('nama')->get();

        return view('pages.inbox.percakapan', compact('conversations', 'kontakTu'));
    }

    // Percakapan dengan PIC TU yang sudah pernah dikirimi pesan.
    private function percakapanTu(int $me)
    {
        return DB::table('pesan_tu AS m')
            ->join('informasi_tu AS t', 't.id', '=', 'm.id_tu')
            ->where('m.id_mahasiswa', $me)
            ->orderByDesc('m.waktu_kirim')
            ->orderByDesc('m.id')
            ->get(['m.id_tu', 'm.isi_pesan', 'm.waktu_kirim', 't.nama', 't.foto_profil'])
            ->unique('id_tu')
            ->map(fn ($m) => [
                'id'      => 'tu-'.$m->id_tu,
                'name'    => $m->nama,
                'avatar'  => $m->foto_profil,
                'preview' => $m->isi_pesan,
                'time'    => Carbon::parse($m->waktu_kirim)->format('H:i'),
                'unread'  => 0,
                'sort'    => $m->waktu_kirim,
                'href'    => route('chat.tu.show', $m->id_tu),
            ])
            ->values();
    }

    // Ruang chat dengan PIC TU. Simulasi: pesan tersimpan, tidak ada balasan.
    public function showTu(int $idTu)
    {
        $me = $this->mahasiswaId();
        $tu = InformasiTu::with('ruangan')->findOrFail($idTu);
        $meAvatar = DB::table('mahasiswa_its')->where('id', $me)->value('foto_profil');

        $messages = DB::table('pesan_tu')
            ->where('id_mahasiswa', $me)->where('id_tu', $idTu)
            ->orderBy('waktu_kirim')->orderBy('id')
            ->get()
            ->map(fn ($m) => $this->gelembung('out', $m->isi_pesan, $m->waktu_kirim, $meAvatar, false))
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

    // Satu gelembung untuk x-chat_bubble. dibaca: null = pesan masuk.
    private function gelembung(string $sisi, string $isi, string $waktu, ?string $avatar, ?bool $dibaca): array
    {
        $w = Carbon::parse($waktu);

        return [
            'side'    => $sisi,
            'text'    => $isi,
            'time'    => $w->format('H:i'),
            'tanggal' => $w->isToday() ? 'Today' : ($w->isYesterday() ? 'Yesterday' : $w->translatedFormat('l, d M Y')),
            'avatar'  => $avatar,
            'read'    => $dibaca,
        ];
    }

    // UC-15: buka satu percakapan, tandai pesan lawan sudah dibaca
    public function show(int $id)
    {
        $me = $this->mahasiswaId();

        $p = DB::table('percakapan')
            ->where('id', $id)
            ->where(fn ($q) => $q->where('id_mahasiswa_1', $me)->orWhere('id_mahasiswa_2', $me))
            ->first();
        abort_if(! $p, 404);

        $otherId  = $p->id_mahasiswa_1 == $me ? $p->id_mahasiswa_2 : $p->id_mahasiswa_1;
        $other    = DB::table('mahasiswa_its')->where('id', $otherId)->first();
        $meAvatar = DB::table('mahasiswa_its')->where('id', $me)->value('foto_profil');

        DB::table('pesan')
            ->where('id_percakapan', $id)
            ->where('id_pengirim', '!=', $me)
            ->where('sudah_dibaca', 0)
            ->update(['sudah_dibaca' => 1]);

        // Notifikasi "pesan baru" dari lawan bicara ini dianggap sudah dibaca.
        DB::table('notifikasi')
            ->where('id_mahasiswa', $me)->where('kategori', 'pesan')->where('sudah_dibaca', 0)
            ->where('judul', mb_substr('Pesan baru dari '.($other->nama ?? ''), 0, 100))
            ->update(['sudah_dibaca' => 1]);

        $rows = DB::table('pesan')->where('id_percakapan', $id)->orderBy('waktu_kirim')->orderBy('id')->get();

        $messages = $rows->map(function ($m) use ($me, $meAvatar, $other) {
            $keluar = $m->id_pengirim == $me;

            return $this->gelembung(
                $keluar ? 'out' : 'in',     // sesuai x-chat_bubble
                $m->isi_pesan,
                $m->waktu_kirim,
                $keluar ? $meAvatar : ($other->foto_profil ?? null),
                $keluar ? (bool) $m->sudah_dibaca : null,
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

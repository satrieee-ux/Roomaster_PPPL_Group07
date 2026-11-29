<?php

// Dibuat oleh: Anastasia Azzahra Rafif (5026241036)
// UC-17 Memeriksa Notifikasi Pemberitahuan
// Diperbaiki oleh: Muhammad Satrio Adjie (5026241065), tambah prefix pages. pada view

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NotifikasiController extends Controller
{
    // kategori ENUM => [label, tujuan tombol]. Tombol hanya ke halaman daftar (guide 5.9)
    private const KATEGORI = [
        'peminjaman' => ['Bookings', '/bookings'],
        'pesan'      => ['Messages', '/chat'],
        'laporan'    => ['Reports',  '/qreporting/history'],
        'sistem'     => ['System',   null],
    ];

    // UC-17: ?filter=peminjaman|pesan|laporan|sistem
    public function ambilNotifikasi(Request $request)
    {
        $filter = $request->query('filter');
        $filter = is_string($filter) && array_key_exists($filter, self::KATEGORI) ? $filter : null;

        $baris = DB::table('notifikasi')
            ->where('id_mahasiswa', (int) Auth::user()->id_mahasiswa)   // ASSUMPTION: lihat LaporanController
            ->when($filter, fn ($q) => $q->where('kategori', $filter))
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->get();

        // Yang tampil sekarang dianggap sudah dibaca. $baris masih menyimpan status lama,
        // jadi titik "belum dibaca" tetap terlihat pada kunjungan ini.
        $belumDibaca = $baris->where('sudah_dibaca', 0)->pluck('id');
        if ($belumDibaca->isNotEmpty()) {
            DB::table('notifikasi')->whereIn('id', $belumDibaca)->update(['sudah_dibaca' => 1]);
        }

        $notifications = $baris
            ->map(function ($n) {
                [$label, $url] = self::KATEGORI[$n->kategori] ?? ['', null];

                return [
                    'type'    => $n->kategori,                          // dipakai x-card_notification
                    'title'   => $n->judul,
                    'time'    => Carbon::parse($n->waktu)->diffForHumans(),
                    'message' => $n->isi,
                    'read'    => (bool) $n->sudah_dibaca,
                    'actions' => $url ? [['label' => 'View ' . $label, 'href' => url($url)]] : [],
                ];
            })
            ->all();

        // Label tab harus sama persis dengan label di notifikasi.blade.php
        $active = $filter ? self::KATEGORI[$filter][0] : 'All';

        return view('pages.inbox.notifikasi', compact('notifications', 'active'));
    }
}

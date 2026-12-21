<?php

// "PIC kode" per method = yang menerapkan kode (Pembagian_Tugas_Roomaster.xlsx). Bila pembuat sequence diagram
// pada Dokumen CDR v1.0 berbeda, ditulis juga "PIC diagram CDR".
// UC-17 Memeriksa Notifikasi Pemberitahuan
// Diperbaiki oleh: Muhammad Satrio Adjie (5026241065), tambah prefix pages. pada view
//
// Acuan: sequence diagram awal (CDR) "Memeriksa Notifikasi Pemberitahuan v1.0" (folder Drive "Pesan").
// Nomor di komentar = nomor pesan pada gambar diagram. Hal yang berbeda dari diagram ditandai "CATATAN" + alasannya.
// Akses data memakai Eloquent ORM (tanpa DB::table).

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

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
    // Diagram awal:
    //   1: klik ikon lonceng -> 1.1: buka halaman notifikasi
    //   1.1.1: ambilNotifikasi()                 <- method ini
    //   1.1.1.1: getNotifikasi()                 -> query Eloquent Notifikasi di bawah
    //   1.1.1.1.1: daftarNotifikasi -> 1.1.1.1.1.1: daftarNotifikasi
    //   1.1.1.1.1.1.1: load view daftar notifikasi -> 1.1.1.1.1.1.1.1: tampilkan daftar notifikasi
    // getNotifikasi() (pesan ke kelas Notifikasi) ada di model App\Models\Notifikasi, sesuai diagram.
    // PIC kode: Anastasia Azzahra Rafif (UC-17)
    public function ambilNotifikasi(Request $request)
    {
        // CATATAN (tambahan): parameter filter kategori (tab Bookings/Messages/Reports/System) tidak ada di
        //   diagram. Alasan: ScreenList notifikasi punya empat tab di samping All.
        $filter = $request->query('filter');
        $filter = is_string($filter) && array_key_exists($filter, self::KATEGORI) ? $filter : null;

        // 1.1.1.1: getNotifikasi() + 1.1.1.1.1: daftarNotifikasi
        $baris = Notifikasi::getNotifikasi((int) Auth::user()->id_mahasiswa, $filter);   // ASSUMPTION: lihat LaporanController

        // CATATAN (tambahan, tidak ada di diagram): notifikasi yang tampil ditandai sudah dibaca.
        //   Alasan: badge angka pada ikon lonceng harus berkurang setelah user membuka halaman ini.
        // Yang tampil sekarang dianggap sudah dibaca. $baris masih menyimpan status lama,
        // jadi titik "belum dibaca" tetap terlihat pada kunjungan ini.
        $belumDibaca = $baris->where('sudah_dibaca', 0)->pluck('id');
        if ($belumDibaca->isNotEmpty()) {
            Notifikasi::whereIn('id', $belumDibaca)->update(['sudah_dibaca' => 1]);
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

        // Label tab harus sama persis dengan label di halaman_notifications.blade.php
        $active = $filter ? self::KATEGORI[$filter][0] : 'All';

        // 1.1.1.1.1.1.1: load view daftar notifikasi -> 1.1.1.1.1.1.1.1: tampilkan daftar notifikasi
        return view('pages.inbox.halaman_notifications', compact('notifications', 'active'));
    }
}

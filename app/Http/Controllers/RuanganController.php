<?php

// "PIC kode" per method = yang menerapkan kode. Bila PIC use case berbeda, ditulis juga "PIC use case".
// UC-02 Melihat Dashboard (tab Rooms, sesuai sequence diagram), UC-03 Mencari Ruangan & Hasil Pencarian, UC-04 Memeriksa Informasi & Fasilitas Ruangan, UC-18 ambilDataRuangan (Anastasia), UC-05 Membaca Ulasan (method reviews, Thalia)
// Diperbaiki oleh: Muhammad Satrio Adjie (5026241065), penyesuaian data untuk view Rooms dan hasil pencarian

namespace App\Http\Controllers;

use App\Models\Fasilitas;
use App\Models\KetersediaanRuangan;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\UlasanRuangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// RuanganController: dashboard Rooms (All / SKPB / Departemen / Favorites), pencarian, dan detail ruangan.
// Nama method mengikuti README sequence diagram. [tambahan] = tidak ada di diagram.
//
// Acuan: sequence diagram awal (CDR) di folder Drive "Rooms" (Melihat Dashboard), "Searching" (Mencari Ruangan),
// dan "Room Detail" (Memeriksa Informasi & Fasilitas; Membaca Ulasan). Nomor di komentar (mis. 2.1.1.1)
// = nomor pesan pada gambar diagram. Hal yang berbeda dari diagram ditandai "CATATAN" + alasannya.
// Semua akses data memakai Eloquent ORM (tanpa DB::table).
//
// CATATAN umum (beda dari diagram awal, penamaan): diagram menutup alur dengan pesan "showDashboardSkpb()",
//   "showDashboardDepartemen()", "showRoomDetail()", "showSearchResult()" dari controller ke halaman (view).
//   Di kode pesan itu adalah return view(...) di akhir tiap method, bukan method tersendiri.
//   Alasan: di Laravel menampilkan halaman cukup dengan return view(), method tambahan hanya meneruskan.
class RuanganController extends Controller
{
    // Rentang kapasitas di Pop up Filter => [minimal, maksimal]
    private const RENTANG_KAPASITAS = [
        '0-19'  => [0, 19],
        '20-49' => [20, 49],
        '50-99' => [50, 99],
        '100+'  => [100, null],
    ];

    // Jam operasional ruangan untuk cek "masih ada slot kosong" (08.00 - 19.00)
    private const JAM_BUKA = 8;
    private const JAM_TUTUP = 19;

    // Tab All: ruangan paling sering dipinjam + semua ruangan
    // Diagram awal "Melihat Dashboard (Menu Utama)":
    //   1: Klik tombol rooms -> 1.1: index() -> 1.1.1: index()
    //   1.1.1.1: ambil data ruangan -> 1.1.1.2: data ruangan diterima -> 1.1.1.3: daftar ruangan
    //   1.1.1.3.1: tampilkan halaman rooms -> 1.1.1.3.1.1: Halaman rooms tampil
    // CATATAN (beda dari diagram awal): data dibagi dua daftar, "sering dipinjam" (6 teratas) dan semua ruangan,
    //   serta ditandai favorit (tandaiFavorit). Alasan: layar Rooms pada ScreenList punya dua bagian itu.
    // PIC kode: Satya Azka Aqilla (UC-02)
    public function index()
    {
        // 1.1.1: index()
        // 1.1.1.1: ambil data ruangan + 1.1.1.2: data ruangan diterima (1.1.1.3: daftar ruangan)
        // 1.1.1.3.1: tampilkan halaman rooms
        return view('pages.rooms.halaman_rooms', [
            'sering'  => Ruangan::tandaiFavorit($this->palingSeringDipinjam(6)),
            'ruangan' => Ruangan::tandaiFavorit(Ruangan::orderBy('kode_ruangan')->get()),
        ]);
    }

    // Tab SKPB: data_ruangan.kategori = 'skpb'
    // Diagram awal: 2: klik tombol skpb -> 2.1: filterBySkpb() -> 2.1.1: filterBySkpb()
    //   2.1.1.1: ambil daftar ruangan dengan filter skpb -> 2.1.1.1.1: daftar ruangan skpb
    //   2.1.1.1.1.1: Daftar ruangan skpb -> 2.1.1.1.1.1.1: showDashboardSkpb() -> dashboard skpb tampil
    // [opt] 3: klik tombol all -> 3.1: kembali ke halaman rooms (route /rooms, method index())
    // PIC kode: Satya Azka Aqilla (UC-02)
    public function filterBySkpb()
    {
        // 2.1.1: filterBySkpb()
        // 2.1.1.1: ambil daftar ruangan dengan filter skpb (dataKategori) + 2.1.1.1.1.1.1: showDashboardSkpb()
        return view('pages.rooms.halaman_rooms_skpb', $this->dataKategori('skpb'));
    }

    // Tab Departemen: data_ruangan.kategori = 'departemen'
    // Diagram awal: 4: klik tombol departemen -> 4.1: filterByDepartemen() -> 4.1.1: filterByDepartemen()
    //   4.1.1.1: ambil daftar ruangan dengan filter departemen -> 4.1.1.2: daftar ruangan departemen diterima
    //   4.1.1.3: Daftar Ruangan Departemen -> 4.1.1.3.1: showDashboardDepartemen()
    //   4.1.1.3.1.1: dashboard departemen tampil
    // PIC kode: Satya Azka Aqilla (UC-02)
    public function filterByDepartemen()
    {
        // 4.1.1: filterByDepartemen()
        // 4.1.1.1 / 4.1.1.2: ambil daftar ruangan departemen (dataKategori) + 4.1.1.3.1: showDashboardDepartemen()
        return view('pages.rooms.halaman_rooms_departemen', $this->dataKategori('departemen'));
    }

    // Tab Favorites: ruangan_favorit milik mahasiswa yang login
    // Diagram awal: 6: klik tombol favorites -> 6.1: filterByFavorites() -> 6.1.1: filterByFavorites()
    //   6.1.1.1: ambil daftar ruangan dengan filter favorites -> 6.1.1.2: daftar ruangan favorites diterima
    //   6.1.1.3: Daftar ruangan favorites -> 6.1.1.3.1: showDashboardFavorites()
    //   6.1.1.3.1.1: Dashboard favorites tampil
    // PIC kode: Satya Azka Aqilla (UC-02)
    public function filterByFavorites()
    {
        // 6.1.1: filterByFavorites()
        // 6.1.1.1 / 6.1.1.2: ambil ruangan favorit milik mahasiswa yang login (relasi Mahasiswa::favorit)
        $favorit = Auth::user()->mahasiswa->favorit()->orderBy('kode_ruangan')->get();

        return view('pages.rooms.halaman_rooms_fav', ['favorit' => Ruangan::tandaiFavorit($favorit)]);
    }

    // Detail ruangan (tab About)
    // Diagram awal "Memeriksa Informasi & Fasilitas Ruangan" (v1.0 dan v2.0):
    //   1: Klik salah satu ruangan (atau tombol Book Now) -> 1.1 / 2.1: showDetail()   (v2.0: bukaDetailRuangan(idRuangan))
    //   2.1.1: showDetail()                                              <- method ini
    //   2.1.1.1: Ambil informasi ruangan yang dipilih beserta fasilitasnya
    //   2.1.1.2: Informasi ruangan dan fasilitas diterima -> 2.1.1.3: informasi ruangan dan fasilitas
    //   2.1.1.3.1: showRoomDetail() -> 2.1.1.3.1.1: Informasi dan fasilitas ruangan tampil
    // CATATAN (beda dari diagram awal, penamaan): diagram v2.0 menamai pesan ke controller showRuangan(idRuangan)
    //   dan v1.0 showDetail(). Kode memakai showDetail() sesuai versi v1.0 dan Katalog Penamaan.
    // CATATAN (tambahan, tidak ada di diagram): rating rata-rata, jumlah ulasan, penanda "Now Available",
    //   dan status favorit ikut diambil. Alasan: header halaman Room Detail menampilkan keempatnya.
    // PIC kode: Satya Azka Aqilla (UC-04)
    public function showDetail($id)
    {
        // 2.1.1: showDetail()
        // 2.1.1.1: Ambil informasi ruangan beserta fasilitasnya (dan PIC) + 2.1.1.2: diterima
        $ruangan = Ruangan::with(['fasilitas', 'pic'])->findOrFail($id);

        // Rating rata-rata dan jumlah ulasan dari view v_ulasan_ruangan (model UlasanRuangan)
        $ulasan = UlasanRuangan::where('id_ruangan', $id);
        $jumlahUlasan = $ulasan->count();
        $rataRating = $jumlahUlasan > 0 ? round($ulasan->avg('rating'), 1) : 0;

        // "Now Available": 1 = tidak ada peminjaman disetujui/berlangsung saat ini
        $tersedia = KetersediaanRuangan::where('id_ruangan', $id)->value('tersedia_sekarang');

        // 2.1.1.3: informasi ruangan dan fasilitas -> 2.1.1.3.1: showRoomDetail()

        return view('pages.rooms.halaman_room_detail', [
            'ruangan'      => $ruangan,
            'rataRating'   => $rataRating,
            'jumlahUlasan' => $jumlahUlasan,
            'tersedia'     => (int) $tersedia === 1,
            'favorit'      => Auth::user()->mahasiswa->favorit()->where('data_ruangan.id', $id)->exists(),
        ]);
    }

    // Ulasan ruangan. Screen pages/room_reviews milik Thalia; di sini hanya menyiapkan datanya.
    // Diagram awal "Membaca Ulasan Pengguna Ruangan v1.0" (UC-05):
    //   1: Klik tab Reviews
    //   1.1: bukaReviews(idRuangan)
    //   1.1.1: reviews(idRuangan)                          <- method ini
    //   1.1.1.1: cariPeminjamanRuangan(idRuangan) -> 1.1.1.2: daftarPeminjaman
    //   1.1.1.3: ambilUlasanPeminjaman(daftarPeminjaman) -> 1.1.1.4: daftarUlasan
    //   1.1.1.5: ambilProfilPengguna(daftarUlasan) -> 1.1.1.6: daftarPengulas
    //   1.1.1.7: renderReviews(daftarUlasan, dataPengulas) -> 1.1.1.7.1: Top Reviews dan Daftar Ulasan ditampilkan
    // CATATAN (beda dari diagram awal, logika): diagram menggambar empat langkah terpisah (cari peminjaman ->
    //   ambil ulasan -> ambil profil pengguna -> render). Di kode keempatnya dilakukan satu query ke view
    //   v_ulasan_ruangan (model UlasanRuangan) yang sudah menggabungkan ulasan_peminjaman, peminjaman, dan
    //   profil pengulas. Alasan: satu query lebih ringan daripada tiga round-trip, dan hasilnya sama.
    // CATATAN (beda dari diagram awal, penamaan): cariPeminjamanRuangan, ambilUlasanPeminjaman, dan
    //   ambilProfilPengguna tidak menjadi method; wujudnya adalah view v_ulasan_ruangan di database.
    // PIC kode: Thalia Harnum Fathina (UC-05)
    public function reviews($idRuangan)
    {
        // 1.1.1: reviews(idRuangan)
        $ruangan = Ruangan::findOrFail($idRuangan);
        // 1.1.1.1 s.d. 1.1.1.6: peminjaman ruangan -> ulasan -> profil pengulas (satu view, lihat catatan)
        $ulasan = UlasanRuangan::where('id_ruangan', $idRuangan);
        $tersedia = KetersediaanRuangan::where('id_ruangan', $idRuangan)->value('tersedia_sekarang');

        // 1.1.1.7: renderReviews(daftarUlasan, dataPengulas) + 1.1.1.7.1: Top Reviews dan Daftar Ulasan ditampilkan
        return view('pages.rooms.room_reviews', [
            'ruangan'      => $ruangan,
            // Top Reviews: rating tertinggi, lalu yang terbaru, ambil 3
            'topUlasan'    => (clone $ulasan)->orderByDesc('rating')->orderByDesc('tanggal_ulasan')->limit(3)->get(),
            // Semua ulasan: terbaru dulu
            'semuaUlasan'  => (clone $ulasan)->orderByDesc('tanggal_ulasan')->get(),
            'rataRating'   => round((clone $ulasan)->avg('rating') ?? 0, 1),
            'jumlahUlasan' => (clone $ulasan)->count(),
            'tersedia'     => (int) $tersedia === 1,
        ]);
    }

    // [tambahan] (tidak ada di diagram awal) Tombol hati: kalau belum favorit -> simpan, kalau sudah -> hapus (tabel ruangan_favorit)
    // PIC kode: Satya Azka Aqilla (UC-02/UC-04)
    public function toggleFavorite($id)
    {
        // [tambahan] tidak ada pesan di sequence diagram (tombol favorit)
        Ruangan::findOrFail($id); // pastikan ruangan ada
        Auth::user()->mahasiswa->favorit()->toggle($id);

        return back();
    }

    // ---------------------------------------------------------------
    // Pencarian
    // ---------------------------------------------------------------

    // Sequence diagram "Scan QR v1.0" (UC-18):
    //   2: scan/upload QR -> 2.1: kirim QR -> 2.1.1: ambilDataRuangan(QR)        <- method ini
    //   2.1.1.1: getRuangan(QR) -> 2.1.1.1.1: dataRuangan -> 2.1.1.1.1.1: dataRuangan
    //   2.1.1.1.1.1.1: load view detail kerusakan -> tampilkan detail kerusakan  (LaporanController::create)
    // PIC kode: Anastasia Azzahra Rafif (UC-18)
    public function ambilDataRuangan(Request $request)
    {
        // 2.1.1: ambilDataRuangan(QR)
        // QR berisi kode ruangan; kamera membaca QR di peramban lalu mengirim kodenya (?kode=)
        $kode = is_string($request->query('kode')) ? $request->query('kode') : '';

        // 2.1.1.1: getRuangan(QR) -> 2.1.1.1.1: dataRuangan
        $ruangan = Ruangan::getRuangan($kode);
        abort_if(! $ruangan, 404, 'Ruangan tidak ditemukan.');

        // 2.1.1.1.1.1.1: load view detail kerusakan (form laporan berisi data ruangan ini)
        return redirect()->route('report.create', ['ruangan' => $ruangan->id]);
    }

    // Halaman awal pencarian
    // Diagram awal "Mencari Ruangan (Explore Rooms) & Melihat Hasil Pencarian":
    //   1: Klik tombol search -> 1.1: showSearch() -> 1.1.1: showSearch()
    //   1.1.3: showSearchPage() -> 1.1.3.1: Halaman search tampil
    // CATATAN (tambahan): daftar "terakhir dipinjam", "untuk Anda" (rekomendasi), dan daftar fasilitas untuk
    //   popup filter ikut disiapkan. Alasan: ScreenList halaman search memuat ketiganya.
    // PIC kode: Satya Azka Aqilla (UC-03)
    public function showSearch(Request $request)
    {
        // 1.1.1: showSearch() -> 1.1.2: Halaman search -> 1.1.3: showSearchPage()
        $this->bersihkanKriteria($request);
        $idMahasiswa = Auth::user()->mahasiswa->id;

        return view('pages.search.halaman_melakukan_search', [
            // "Recently Searched" tidak punya tabel, diganti ruangan yang terakhir dipinjam
            'terakhir'  => Ruangan::tandaiFavorit(Ruangan::terakhirDipinjam($idMahasiswa, 5)),
            'untukAnda' => Ruangan::tandaiFavorit(Ruangan::rekomendasi()->take(4)->get()),
            'fasilitas' => Fasilitas::orderBy('nama_fasilitas')->get(),
        ]);
    }

    // Tiga pintu masuk pencarian, sesuai tombol yang ditekan (sequence diagram UC-03):
    //   kolom Search + Enter -> searchByName, Pop up Filter Apply -> searchByFilter,
    //   Pop up Datepicker Apply -> searchByDate.
    // Ketiganya memakai tampilkanHasil() agar kriteria yang sudah dipilih tetap digabung.
    // Diagram awal: 5: isi kapasitas, fasilitas, tipe ruangan -> 6: klik Apply
    //   6.1: search -> 6.1.1: searchByFilter() -> 6.1.1.1: ambil ruangan sesuai filter -> 6.1.1.1.1: informasi
    //   6.1.1.1.1.1: Hasil pencarian -> 6.1.1.1.1.1.1: showSearchResult()
    //   11: klik Apply (datepicker) -> 11.1: searchByDate() -> 11.1.1.1: ambil ruangan berdasarkan tanggal dan bulan
    //   11.1.1.3: Hasil pencarian -> 11.1.1.3.1: showSearchResult() -> 11.1.1.3.1.1: Hasil pencarian tampil
    // CATATAN (beda dari diagram awal, logika): diagram menggambar searchByFilter dan searchByDate sebagai dua
    //   alur terpisah dengan "Alur berlanjut seperti langkah 5 dan 6 / 10 dan 11". Di kode ketiganya
    //   (termasuk searchByName) memakai satu pembangun query tampilkanHasil() yang menggabungkan SEMUA kriteria di URL.
    //   Alasan: user bisa menggabungkan nama, filter, dan tanggal; alur terpisah akan menghapus kriteria
    //   sebelumnya setiap kali satu kriteria baru dipilih.
    // CATATAN (tambahan, tidak ada di diagram): searchByName() untuk kolom Search + Enter. Alasan: ScreenList
    //   memiliki kolom pencarian teks, sedangkan diagram hanya menggambar popup Filter dan Datepicker.
    // PIC kode: Satya Azka Aqilla (UC-03)
    public function searchByName(Request $request)
    {
        // 3.1.1: searchByName()
        return $this->tampilkanHasil($request);
    }

    // PIC kode: Satya Azka Aqilla (UC-03)
    public function searchByFilter(Request $request)
    {
        // 6.1.1: searchByFilter()
        return $this->tampilkanHasil($request);
    }

    // PIC kode: Satya Azka Aqilla (UC-03)
    public function searchByDate(Request $request)
    {
        // 11.1.1: searchByDate()
        return $this->tampilkanHasil($request);
    }

    // Saring data_ruangan dengan semua kriteria yang ada di URL lalu tampilkan halaman hasil
    // PIC kode: Satya Azka Aqilla (UC-03)
    private function tampilkanHasil(Request $request)
    {
        // 3.1.1.1 / 6.1.1.1 / 11.1.1.1: ambil informasi ruangan (dipakai bersama searchByName/Filter/Date)
        [
            'q'          => $q,
            'capacity'   => $kapasitas,    // contoh ['20-49', '100+']
            'facilities' => $fasilitas,    // id fasilitas
            'type'       => $kategori,     // 'skpb' / 'departemen'
            'date'       => $tanggal,      // YYYY-MM-DD atau null
        ] = $this->bersihkanKriteria($request);

        $query = Ruangan::query();

        // 1) Nama: cari di nama_ruangan (dan kode_ruangan agar "SI-4202" juga ketemu)
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('nama_ruangan', 'like', '%'.$q.'%')
                  ->orWhere('kode_ruangan', 'like', '%'.$q.'%');
            });
        }

        // 2) Kapasitas: boleh pilih beberapa rentang (digabung dengan OR)
        $rentangDipilih = array_intersect_key(self::RENTANG_KAPASITAS, array_flip($kapasitas));
        if ($rentangDipilih) {
            $query->where(function ($w) use ($rentangDipilih) {
                foreach ($rentangDipilih as [$min, $max]) {
                    $w->orWhere(function ($r) use ($min, $max) {
                        $r->where('kapasitas', '>=', $min);
                        if ($max !== null) {
                            $r->where('kapasitas', '<=', $max);
                        }
                    });
                }
            });
        }

        // 3) Fasilitas: ruangan harus punya SEMUA fasilitas yang dicentang
        foreach ($fasilitas as $idFasilitas) {
            $query->whereHas('fasilitas', fn ($f) => $f->where('fasilitas.id', $idFasilitas));
        }

        // 4) Kategori (Room Type)
        $kategori = array_intersect($kategori, ['skpb', 'departemen']);
        if ($kategori) {
            $query->whereIn('kategori', $kategori);
        }

        // 5) Tanggal: buang ruangan yang sudah penuh di tanggal itu
        //    (11.1.1.1: ambil ruangan berdasarkan tanggal)
        if ($tanggal) {
            $penuh = $this->ruanganPenuh($tanggal);
            if ($penuh) {
                $query->whereNotIn('id', $penuh);
            }
        }

        // 6.1.1.1: ambil ruangan sesuai filter + 6.1.1.1.1.1: Hasil pencarian
        $hasil = $query->orderBy('kode_ruangan')->get();

        // "More For You": rekomendasi yang tidak ada di hasil
        $lainnya = Ruangan::rekomendasi()->whereNotIn('data_ruangan.id', $hasil->pluck('id'))->take(4)->get();

        // 6.1.1.1.1.1.1 / 11.1.1.3.1: showSearchResult()
        return view('pages.search.halaman_melihat_hasil_search', [
            'hasil'     => Ruangan::tandaiFavorit($hasil),
            'lainnya'   => Ruangan::tandaiFavorit($lainnya),
            'fasilitas' => Fasilitas::orderBy('nama_fasilitas')->get(),
            'chip'      => $this->chipFilter($q, $kapasitas, $kategori, $fasilitas, $tanggal),
        ]);
    }

    // ---------------------------------------------------------------
    // Bantuan
    // ---------------------------------------------------------------

    // Kriteria dari URL bisa diubah siapa saja. Nilai yang bentuknya salah dibuang, bukan membuat error.
    // Query request ikut diganti supaya request('q') dan kawan-kawan di Blade menerima nilai bersih.
    // PIC kode: Satya Azka Aqilla (UC-03)
    private function bersihkanKriteria(Request $request): array
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram (merapikan kriteria pencarian)
        $teks = fn ($nilai) => is_string($nilai) ? trim($nilai) : '';
        $daftar = fn (string $nama) => array_values(array_unique(array_filter((array) $request->query($nama, []), 'is_string')));

        $tanggal = $teks($request->query('date'));
        $tanggalSah = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $tanggal, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);

        $bersih = [
            'q'          => mb_substr($teks($request->query('q')), 0, 100),
            'capacity'   => array_values(array_intersect($daftar('capacity'), array_keys(self::RENTANG_KAPASITAS))),
            'facilities' => array_values(array_filter($daftar('facilities'), 'ctype_digit')),
            'type'       => array_values(array_intersect($daftar('type'), ['skpb', 'departemen'])),
            'date'       => $tanggalSah ? $tanggal : null,
        ];

        foreach ($bersih as $nama => $nilai) {
            if ($nilai === '' || $nilai === null || $nilai === []) {
                $request->query->remove($nama);
            } else {
                $request->query->set($nama, $nilai);
            }
        }

        return $bersih;
    }

    // Data tab SKPB / Departemen: rekomendasi (rating tertinggi) + semua ruangan kategori tsb
    // PIC kode: Satya Azka Aqilla (UC-02)
    private function dataKategori(string $kategori): array
    {
        // 2.1.1.1 / 4.1.1.1: ambil daftar ruangan dengan filter skpb / departemen
        return [
            'rekomendasi' => Ruangan::tandaiFavorit(Ruangan::rekomendasi()->where('kategori', $kategori)->take(4)->get()),
            'ruangan'     => Ruangan::tandaiFavorit(Ruangan::where('kategori', $kategori)->orderBy('kode_ruangan')->get()),
        ];
    }

    // Ruangan dengan jumlah peminjaman terbanyak (status yang benar-benar terjadi/terjadwal)
    // PIC kode: Satya Azka Aqilla (UC-02)
    private function palingSeringDipinjam(int $jumlah)
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram (bagian "sering dipinjam" di index)
        // Hanya peminjaman yang benar-benar terjadi/terjadwal yang dihitung
        $aktif = fn ($q) => $q->whereIn('status', ['disetujui', 'berlangsung', 'selesai']);

        return Ruangan::whereHas('peminjaman', $aktif)
            ->withCount(['peminjaman as total' => $aktif])
            ->orderByDesc('total')
            ->orderBy('kode_ruangan')
            ->take($jumlah)
            ->get();
    }

    // Ruangan yang SEMUA jamnya (08-19) sudah terpakai pada tanggal tsb.
    // Slot dianggap terpakai hanya bila status 'disetujui' atau 'berlangsung' (aturan DDL / Panduan 3.5).
    // PIC kode: Satya Azka Aqilla (UC-03)
    private function ruanganPenuh(string $tanggal): array
    {
        // bagian dari 11.1.1.1: ambil informasi ruangan berdasarkan tanggal (ruangan yang penuh)
        $booking = Peminjaman::where('tanggal_pakai', $tanggal)
            ->whereIn('status', ['disetujui', 'berlangsung'])
            ->get(['id_ruangan', 'waktu_mulai', 'waktu_selesai']);

        // Catat jam yang terpakai per ruangan, contoh $terpakai[3] = [8 => true, 9 => true]
        $terpakai = [];
        foreach ($booking as $b) {
            for ($jam = self::JAM_BUKA; $jam < self::JAM_TUTUP; $jam++) {
                $awalSlot  = sprintf('%02d:00:00', $jam);
                $akhirSlot = sprintf('%02d:00:00', $jam + 1);
                // Slot jam ini bertabrakan dengan booking?
                if ($b->waktu_mulai < $akhirSlot && $b->waktu_selesai > $awalSlot) {
                    $terpakai[$b->id_ruangan][$jam] = true;
                }
            }
        }

        // Penuh = semua slot (19 - 8 = 11 slot) terpakai
        $jumlahSlot = self::JAM_TUTUP - self::JAM_BUKA;
        $penuh = [];
        foreach ($terpakai as $idRuangan => $jam) {
            if (count($jam) >= $jumlahSlot) {
                $penuh[] = $idRuangan;
            }
        }

        return $penuh;
    }

    // Chip di header hasil pencarian. Tombol "x" terakhir = hapus semua filter.
    // PIC kode: Satya Azka Aqilla (UC-03)
    private function chipFilter($q, $kapasitas, $kategori, $fasilitas, $tanggal): array
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram (chip kriteria di halaman hasil)
        $chip = [];
        if ($q !== '') {
            $chip[] = ['icon' => 'search', 'label' => $q];
        }
        foreach ($kapasitas as $k) {
            $chip[] = ['icon' => 'users', 'label' => $k];
        }
        foreach ($kategori as $k) {
            $chip[] = ['label' => $k === 'skpb' ? 'SKPB' : 'Departemen'];
        }
        if ($fasilitas) {
            $chip[] = ['icon' => 'air-vent', 'label' => count($fasilitas).' Facilities'];
        }
        if ($tanggal) {
            $chip[] = ['icon' => 'calendar', 'label' => date('d M', strtotime($tanggal))];
        }
        $chip[] = ['icon' => 'x', 'href' => url('/rooms/search')];

        return $chip;
    }
}

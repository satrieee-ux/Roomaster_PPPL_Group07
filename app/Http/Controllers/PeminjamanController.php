<?php

// "PIC kode" per method = yang menerapkan kode. Bila PIC use case berbeda, ditulis juga "PIC use case".
// UC yang dicakup (PIC kode): UC-06, UC-07, UC-11, UC-13 (Thalia); UC-08, UC-09, UC-10, UC-12 (Thoriq).
// PIC use case untuk UC-12 dan UC-13: Satrio.
// Isi method dikerjakan PIC masing-masing; tanda UC-xx (Nama) menunjukkan pemilik isinya.
//
// Acuan: sequence diagram awal (CDR) di folder Drive "Booking History" (UC-06, UC-07), "Booking Flow"
// (UC-08, UC-09, UC-10, UC-11) dan "Rooms" (UC-12, UC-13). Nomor di komentar kode (mis. 1.1.1.1)
// = nomor pesan pada gambar diagram tersebut. Hal yang berbeda dari diagram ditandai "CATATAN" + alasannya.
// Semua akses data memakai Eloquent ORM (tanpa DB::table).

namespace App\Http\Controllers;

use App\Models\DokumenPeminjaman;
use App\Models\Peminjaman;
use App\Models\PeminjamanTampil;
use App\Models\Ruangan;
use App\Models\UlasanPeminjaman;
use App\Support\StatusPeminjaman;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PeminjamanController extends Controller
{
    // Tab di halaman Your Bookings -> status peminjaman (DDL).
    // Tab mengikuti ScreenList: All | Approved | Pending | Active. Draft dan revisi masuk Pending;
    // selesai, ditolak, dan dibatalkan hanya tampil di All.
    private const KATEGORI_STATUS = [
        'approved' => ['disetujui'],
        'pending'  => ['draft', 'pending', 'revisi'],
        'active'   => ['berlangsung'],
    ];

    // UC-07 (Thalia) -> pages.daftar_bookings. Diagram awal: "Memantau Status Pengajuan V1.0".
    //   1: Membuka menu Scheduled
    //   1.1: mintaDaftarPengajuan()   (route /bookings)
    //   1.1.1: daftarPengajuan()      <- method ini
    //   1.1.1.1: ambilPeminjaman(idMahasiswa)   -> dikerjakan tampilkanDaftar()
    //   1.1.1.2: daftarPeminjaman
    //   1.1.2: dataPengajuan
    //   1.3: Menampilkan daftar dan status pengajuan
    // CATATAN (beda dari diagram awal): ambilPeminjaman(idMahasiswa) pada diagram adalah pesan ke kelas
    //   Peminjaman. Di kode ia tidak jadi method sendiri, tetapi query Eloquent di tampilkanDaftar().
    //   Alasan: query yang sama dipakai juga oleh filterPengajuan() (tab), sehingga satu helper private
    //   lebih ringkas daripada dua method model yang hampir kembar.
    // PIC kode: Thalia Harnum Fathina (UC-07)
    public function daftarPengajuan()
    {
        // 1.1.1: daftarPengajuan()
        // 1.1.1.1: ambilPeminjaman(idMahasiswa) + 1.1.1.2: daftarPeminjaman
        return $this->tampilkanDaftar('all');
    }

    // UC-07 (Thalia): kategori = approved | pending | active (kunci KATEGORI_STATUS).
    // Diagram awal:
    //   2: Memilih tab All/Active/Pending/History
    //   2.1: mintaPengajuan(kategori)
    //   2.1.1: filterPengajuan(kategori)   <- method ini
    //   2.1.1.1: cariPeminjaman(kategori)  -> dikerjakan tampilkanDaftar($kategori)
    //   2.1.1.2: daftarPeminjaman
    //   2.1.2: dataPengajuan
    //   2.3: Menampilkan hasil filter dan status
    // CATATAN (beda dari diagram awal, penamaan): pada diagram pesan 2.1.1.1 bernama cariPeminjaman(kategori).
    //   Nama cariPeminjaman di kode dipakai untuk pencarian satu peminjaman berdasarkan id (pesan 1.1.1.1 di
    //   diagram UC-06), sesuai arahan dosen. Pencarian per kategori dikerjakan tampilkanDaftar($kategori).
    //   Tab "History" pada diagram diganti tab Approved karena ScreenList final memakai All | Approved | Pending | Active.
    // PIC kode: Thalia Harnum Fathina (UC-07)
    public function filterPengajuan(string $kategori)
    {
        // 2.1.1: filterPengajuan(kategori)
        // 2.1.1.1: cariPeminjaman(kategori) + 2.1.1.2: daftarPeminjaman
        return $this->tampilkanDaftar($kategori);
    }

    // Dipakai daftarPengajuan() dan filterPengajuan(): ambil peminjaman milik user, saring per kategori,
    // ubah tiap baris menjadi props <x-card_booking>, lalu tampilkan pages.daftar_bookings.
    // PIC kode: Thalia Harnum Fathina (UC-07)
    private function tampilkanDaftar(string $kategori)
    {
        // 1.1.1.1 / 2.1.1.1: ambilPeminjaman(idMahasiswa) / cariPeminjaman(kategori) -> 1.1.1.2 / 2.1.1.2: daftarPeminjaman
        $idMahasiswa = (int) Auth::user()->id_mahasiswa;

        // Data dari view v_peminjaman_tampil (model PeminjamanTampil) + lokasi dan foto_ruangan dari data_ruangan
        $rows = PeminjamanTampil::with('ruangan:id,lokasi,foto_ruangan')
            ->where('id_mahasiswa', $idMahasiswa)
            ->when(isset(self::KATEGORI_STATUS[$kategori]),
                fn ($q) => $q->whereIn('status', self::KATEGORI_STATUS[$kategori]))
            ->orderByDesc('tanggal_pakai')
            ->orderByDesc('waktu_mulai')
            ->get();

        // Satu array per kartu, nama kuncinya mengikuti props <x-card_booking>
        $bookings = $rows->map(fn ($b) => [
            'id'          => $b->id,
            'title'       => $b->kode_ruangan,
            // Draft setengah terisi bisa belum punya tanggal/jam (lihat simpanDraftKeluar)
            'date'        => $b->tanggal_pakai ? Carbon::parse($b->tanggal_pakai)->format('d F Y') : '-',
            'time'        => $b->waktu_mulai && $b->waktu_selesai
                ? substr($b->waktu_mulai, 0, 5).' - '.substr($b->waktu_selesai, 0, 5).' WIB' : '-',
            'location'    => $b->ruangan?->lokasi,
            'image'       => $b->ruangan?->foto_ruangan,
            'status'      => $b->status,
            'isUpcoming'  => (bool) $b->is_upcoming,
            'href'        => route('bookings.summary', $b->id),
            // Tombol utama: Check-In (upcoming), Check-Out (berlangsung), atau Continue (draft)
            'primaryHref' => match ($b->status) {
                'draft'       => route('booking.form', ['id' => $b->id_ruangan, 'lanjut' => 1]),
                'berlangsung' => route('checkout', $b->id),
                default       => route('checkin', $b->id),
            },
        ])->all();

        return view('pages.booking.daftar_bookings', [
            'bookings'  => $bookings,
            'activeTab' => isset(self::KATEGORI_STATUS[$kategori]) ? $kategori : 'all',
        ]);
    }

    // UC-06 (Thalia) -> pages.booking_summary. {id} = id peminjaman milik user.
    // Diagram awal: "Melihat Riwayat Aktivitas dan Booking Summary V1.0" (versi [2]).
    //   1: Melihat Recent Activity
    //   1.1: mintaRiwayat(idPeminjaman)   (route /bookings/{id})
    //   1.1.1: riwayat(idPeminjaman)      <- method ini
    //   1.1.1.1: cariPeminjaman(idPeminjaman)
    //   1.1.1.2: dataPeminjaman
    //   1.1.1.3: ambilRiwayatAktivitas(idPeminjaman)
    //   1.1.1.4: dataTahapanAktivitas
    //   1.1.2: dataTahapanAktivitas
    //   1.2: tampilkanRiwayat(dataTahapanAktivitas)
    //   1.3: Menampilkan tahapan aktivitas peminjaman
    // PIC kode: Thalia Harnum Fathina (UC-06)
    public function riwayat(int $id)
    {
        // 1.1.1: riwayat(idPeminjaman)  | dipakai juga UC-11 5.1.1: dataPeminjaman(id) (tombol View Booking Details)
        // 1.1.1.1: cariPeminjaman(idPeminjaman) + 1.1.1.2: dataPeminjaman
        $p = $this->cariPeminjaman($id);
        // CATATAN (tambahan, tidak ada di diagram): data ruangan (fasilitas, kapasitas) dan baris view
        //   v_peminjaman_tampil (penanda is_upcoming) ikut diambil. Alasan: halaman Booking Summary pada
        //   ScreenList menampilkan kartu ruangan lengkap, bukan hanya Recent Activity.
        $ruangan = Ruangan::with('fasilitas')->findOrFail($p->id_ruangan);
        $tampil = PeminjamanTampil::findOrFail($p->id);

        return view('pages.booking.booking_summary', [
            'booking' => $this->dataRingkasan($p, $ruangan) + [
                'id'         => $p->id,
                'status'     => $p->status,
                'isUpcoming' => (bool) $tampil->is_upcoming,
                'updated'    => Carbon::parse($p->updated_at)->diffForHumans(),
            ],
            // 1.1.1.3: ambilRiwayatAktivitas(idPeminjaman) + 1.1.1.4: dataTahapanAktivitas
            // 1.1.2 / 1.2: dataTahapanAktivitas dikirim ke view (tampilkanRiwayat = komponen activity_timeline)
            'riwayat'     => $p->ambilRiwayatAktivitas(),
            // CATATAN (tambahan): penanda "sudah diulas" menentukan tombol Review tampil atau tidak (UC-14).
            'sudahDiulas' => UlasanPeminjaman::where('id_peminjaman', $p->id)->exists(),
            'ruanganId'   => $p->id_ruangan,
        ]);
    }

    // Tombol hapus pada kartu draft: buang draft beserta file dokumennya.
    // CATATAN (tambahan, tidak ada di diagram awal): fitur hapus draft muncul belakangan dari ScreenList
    //   (kartu draft di Your Bookings). Alasan: draft yang tidak jadi diajukan perlu bisa dibuang user.
    // PIC kode: Thalia Harnum Fathina (UC-07)
    public function hapusDraftPeminjaman(int $id)
    {
        // [tambahan] tidak ada pesan di sequence diagram (hapus draft)
        $p = $this->cariPeminjaman($id);
        abort_if($p->status !== 'draft', 403, 'Hanya draft yang dapat dihapus.');
        $this->hapusDraft($p);

        return redirect()->route('bookings')->with('status', 'Draft dihapus.');
    }

    // Pesan cariPeminjaman(idPeminjaman) pada diagram UC-06 (1.1.1.1) dan UC-12/13.
    // Peminjaman milik user yang login. Milik orang lain = 404.
    // CATATAN (beda dari diagram awal): pada diagram pesan ini dikirim ke kelas Peminjaman. Di kode ia private
    //   di controller karena sekaligus memeriksa kepemilikan (id_mahasiswa user login). Alasan: tanpa
    //   pemeriksaan itu user bisa membuka peminjaman orang lain dengan mengubah angka di URL.
    //   (Nama lama method ini peminjamanSaya, diganti cariPeminjaman sesuai diagram.)
    // PIC kode: Thalia Harnum Fathina (UC-06)
    private function cariPeminjaman(int $id): Peminjaman
    {
        // UC-06 1.1.1.1: cariPeminjaman(idPeminjaman) -> 1.1.1.2: dataPeminjaman
        return Peminjaman::where('id', $id)->where('id_mahasiswa', $this->idMahasiswa())->firstOrFail();
    }

    // Isi kartu ringkasan, dipakai UC-06 dan UC-11.
    // PIC kode: Thalia Harnum Fathina (UC-06)
    private function dataRingkasan(Peminjaman $p, Ruangan $ruangan): array
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram (menyusun data ringkasan)
        return [
            'code'          => str_pad($p->id, 6, '0', STR_PAD_LEFT),
            'room'          => $ruangan->nama_ruangan ?: $ruangan->kode_ruangan,
            'location'      => $ruangan->lokasi,
            'capacity'      => $ruangan->kapasitas.' Orang',
            'facilities'    => $ruangan->fasilitas->map(fn ($f) => ['icon' => $f->ikon(), 'label' => $f->nama_fasilitas])->all(),
            'date'          => $p->tanggal_pakai ? Carbon::parse($p->tanggal_pakai)->format('d F Y') : '-',
            'time'          => $p->waktu_mulai && $p->waktu_selesai
                ? substr($p->waktu_mulai, 0, 5).' - '.substr($p->waktu_selesai, 0, 5).' WIB' : '-',
            'activity_name' => $p->nama_kegiatan ?? '-',
            'description'   => $p->tujuan ?? '-',
            'documents'     => $p->dokumen()->get()->sortBy('jenis_dokumen')->values()->map(fn ($d) => [
                'nama_berkas'   => $d->nama_berkas,
                'ukuran_berkas' => $d->ukuran_berkas,
                'status'        => $d->status,
            ])->all(),
        ];
    }

    // =====================================================================
    // Alur booking UC-08 s.d. UC-11. Di route sebelum pengajuan dikirim, {id} = id RUANGAN.
    // Satu mahasiswa boleh punya banyak draft, tetapi hanya satu per ruangan.
    // Aturan bisnis (status, slot, pembekuan data) tetap dijaga trigger database.
    // =====================================================================

    private const JENIS_DOKUMEN = ['ktm_ktp', 'surat_kegiatan'];
    private const JAM_AWAL = 8;    // jam operasional di popup pilih jam: 08:00 s.d. 19:00 (slot terakhir 19-20)
    private const JAM_AKHIR = 19;

    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    private function idMahasiswa(): int
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram
        return (int) Auth::user()->id_mahasiswa;
    }

    // Draft setengah terisi (simpanDraftKeluar) belum boleh lanjut ke dokumen dan pengajuan.
    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    private function draftLengkap(Peminjaman $draft): bool
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram
        foreach (['nama_kegiatan', 'tujuan', 'departemen_penyelenggara', 'tanggal_pakai', 'waktu_mulai', 'waktu_selesai'] as $k) {
            if ($draft->{$k} === null || $draft->{$k} === '') {
                return false;
            }
        }

        return true;
    }

    // Draft milik user untuk ruangan ini, atau null.
    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    private function draftSaya(int $idRuangan): ?Peminjaman
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram
        return Peminjaman::draftUntuk($this->idMahasiswa(), $idRuangan)->first();
    }

    // UC-08: ambilJadwal(ruangan, tanggal) (diagram 4.1.1.1) -> dikerjakan di sini. Data jadwal = peminjaman ruangan itu.
    // Jam (8-19) yang ditahan peminjaman 'disetujui'/'berlangsung' di ruangan dan tanggal itu.
    // Peminjaman 13:00-15:00 menjadi [13, 14]. Draft dan pending tidak menahan slot.
    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    private function jamTerpakai(int $idRuangan, string $tanggal): array
    {
        // 4.1.1.1: ambilJadwal(ruangan, tanggal) -> 4.1.1.2: Data jadwal
        $jam = [];
        $rows = Peminjaman::ambilJadwal($idRuangan, $tanggal);

        foreach ($rows as $r) {
            $mulai = (int) substr($r->waktu_mulai, 0, 2);
            $akhir = (int) substr($r->waktu_selesai, 0, 2) + (substr($r->waktu_selesai, 3, 2) !== '00' ? 1 : 0);
            for ($h = $mulai; $h < $akhir; $h++) {
                $jam[$h] = $h;
            }
        }
        ksort($jam);

        return array_values($jam);
    }

    // Jam yang sudah lewat dari waktu sekarang (zona waktu aplikasi). Tanggal lampau = semua jam.
    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    private function jamLewat(string $tanggal): array
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram (jam yang sudah lewat hari ini)
        $hariIni = now()->toDateString();
        if ($tanggal > $hariIni) {
            return [];
        }

        $jam = [];
        for ($h = self::JAM_AWAL; $h <= self::JAM_AKHIR; $h++) {
            if ($tanggal < $hariIni || now()->setTime($h, 0)->lt(now())) {
                $jam[] = $h;
            }
        }

        return $jam;
    }

    // Jam yang tidak bisa dipilih di popup: terpakai ATAU sudah lewat.
    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    private function jamTidakTersedia(int $idRuangan, string $tanggal): array
    {
        // 4.1.1.1 + 4.1.1.2: jadwal terpakai digabung jam yang sudah lewat
        $gabung = array_unique(array_merge($this->jamTerpakai($idRuangan, $tanggal), $this->jamLewat($tanggal)));
        sort($gabung);

        return array_values($gabung);
    }

    // true jika rentang jam menabrak peminjaman 'disetujui'/'berlangsung' (sama dengan fn_slot_tersedia).
    // CATATAN (tambahan, tidak ada di diagram awal): pemeriksaan bentrok saat simpan draft dan kirim pengajuan.
    //   Alasan: diagram hanya menggambar pengecekan jadwal saat memilih waktu (UC-08). Pada kenyataannya dua
    //   mahasiswa bisa memilih jam sama lalu mengirim; aturan ini menutup celah itu (dan mengulang fn_slot_tersedia).
    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    private function slotBentrok(int $idRuangan, string $tanggal, string $mulai, string $selesai): bool
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram (cek bentrok saat simpan draft)
        return Peminjaman::where('id_ruangan', $idRuangan)
            ->where('tanggal_pakai', $tanggal)
            ->whereIn('status', ['disetujui', 'berlangsung'])
            ->where('waktu_mulai', '<', $selesai)
            ->where('waktu_selesai', '>', $mulai)
            ->exists();
    }

    // Data untuk halaman dokumen (UC-09 dan UC-10).
    // PIC kode: Muhammad Trinanda Thoriq (UC-09)
    private function dataDokumen(Ruangan $ruangan, Peminjaman $draft): array
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram
        return [
            'ruangan'    => $ruangan,
            'peminjaman' => $draft,
            'dokumen'    => $draft->dokumen()->get()->keyBy('jenis_dokumen'),
        ];
    }

    // Hapus draft beserta file dokumennya (baris dokumen dan riwayat ikut terhapus oleh ON DELETE CASCADE).
    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    private function hapusDraft(Peminjaman $draft): void
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram
        $paths = $draft->dokumen()->pluck('path_berkas')->all();
        $draft->delete();
        Storage::disk('local')->delete($paths);
    }

    // UC-08 (Thoriq) -> pages.booking_isiformulir_peminjaman. Diagram awal: "Mengisi Form Peminjaman v1.0".
    //   1: Isi nama kegiatan, tujuan, dan departemen   (input di form, tanpa controller)
    //   2 / 2.1 / 2.2: Klik field Date -> kalender tampil (komponen datepicker, tanpa controller)
    //   3: Pilih tanggal dan klik Apply -> 3.1: Buka halaman tanggal -> 3.1.1.1: Halaman tampil
    // CATATAN (beda dari diagram awal): method ini menggambar halaman form dan, bila ada ?lanjut=1, mengisi
    //   form dari draft. Pesan 1-3 pada diagram hanyalah interaksi layar. Alasan: ScreenList menambah alur
    //   "lanjutkan draft atau timpa" yang tidak ada saat diagram dibuat.
    // Tanpa ?lanjut=1 dan draft ada: form kosong + popup "lanjutkan atau timpa". Dengan ?lanjut=1: form terisi draft.
    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    public function isiFormulir(Request $request, int $id)
    {
        // [tambahan] tidak ada pesan di sequence diagram (pesan 1-3 UC-08 hanya interaksi layar formulir)
        $ruangan = Ruangan::findOrFail($id);
        $draft = $this->draftSaya($id);
        // Kembali dari halaman dokumen/ringkasan booking yang sama = lanjut, tanpa menanyakan "Draft Found" lagi.
        $dariBooking = preg_match('#^/booking/'.$id.'/#', (string) parse_url((string) $request->headers->get('referer'), PHP_URL_PATH)) === 1;
        $lanjut = $draft !== null && ($request->boolean('lanjut') || $dariBooking);

        $tanggal = $mulai = $selesai = null;
        if ($lanjut && $draft->tanggal_pakai && $draft->tanggal_pakai >= now()->toDateString()) {
            // Tanggal draft yang sudah lewat tidak dipakai lagi; user memilih ulang
            $tanggal = Carbon::parse($draft->tanggal_pakai)->toDateString();
            if ($draft->waktu_mulai && $draft->waktu_selesai) {
                $mulai = substr($draft->waktu_mulai, 0, 5);
                $selesai = substr($draft->waktu_selesai, 0, 5);
            }
        }

        return view('pages.booking.booking_isiformulir_peminjaman', [
            'ruangan'       => $ruangan,
            'peminjaman'    => $lanjut ? $draft : null,
            'draftAda'      => $draft !== null && ! $lanjut,
            'tanggal_pakai' => $tanggal,
            'waktu_mulai'   => $mulai,
            'waktu_selesai' => $selesai,
            'jamTerpakai'   => $tanggal ? $this->jamTidakTersedia($id, $tanggal) : [],
        ]);
    }

    // UC-08 (Thoriq): cek jam yang tidak tersedia pada ruangan dan tanggal.
    // ?tanggal=Y-m-d. JSON (dipakai popup pilih jam) atau halaman form dengan tanggal terpilih.
    // Diagram awal:
    //   4: Klik Check Availability
    //   4.1: Cek ketersediaan
    //   4.1.1: cekKetersediaan()            <- method ini
    //   4.1.1.1: ambilJadwal(ruangan, tanggal)       -> jamTerpakai()
    //   4.1.1.2: Data jadwal
    //   4.1.2: Jadwal tersedia
    //   4.2: Tampilkan jadwal
    //   4.3: Pilihan waktu tampil
    //   5: Pilih slot waktu dan klik Apply -> 5.1 -> 5.1.1 -> 5.1.1.1: Halaman tampil (layar saja)
    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    public function cekKetersediaan(Request $request, int $id)
    {
        // 4.1.1: cekKetersediaan()
        $ruangan = Ruangan::findOrFail($id);
        // CATATAN (tambahan): validasi format tanggal tidak digambar. Alasan: tanggal diterima lewat query string.
        $request->validate(['tanggal' => 'required|date_format:Y-m-d']);
        $tanggal = $request->query('tanggal');
        // 4.1.1.1: ambilJadwal(ruangan, tanggal) + 4.1.1.2: Data jadwal
        // CATATAN (tambahan): jam yang sudah lewat hari ini ikut dianggap tidak tersedia (jamLewat).
        //   Alasan: mencegah user memilih jam yang sudah berlalu.
        $jam = $this->jamTidakTersedia($id, $tanggal);

        // 4.1.2: Jadwal tersedia + 4.2: Tampilkan jadwal
        // CATATAN (tambahan): jawaban JSON dipakai popup pilih jam tanpa memuat ulang halaman.
        if ($request->expectsJson()) {
            return response()->json(['tanggal' => $tanggal, 'booked' => $jam]);
        }

        // 4.3: Pilihan waktu tampil

        return view('pages.booking.booking_pilihtanggal_peminjaman', [
            'ruangan'       => $ruangan,
            'peminjaman'    => $this->draftSaya($id),
            'tanggal_pakai' => $tanggal,
            'jamTerpakai'   => $jam,
        ]);
    }

    // UC-08 (Thoriq): validasi formulir, lalu simpan sebagai draft (buat baru atau perbarui draft ruangan ini).
    // CATATAN (tambahan, tidak ada di diagram awal): diagram UC-08 berhenti di pemilihan slot waktu. Penyimpanan
    //   draft ditambahkan di kode. Alasan: UC-09 (unggah dokumen) butuh baris peminjaman berstatus draft
    //   sebagai tempat dokumen menempel, dan user boleh menutup aplikasi lalu melanjutkan.
    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    public function simpanDraft(Request $request, int $id)
    {
        // [tambahan] tidak ada pesan di sequence diagram (simpan draft)
        Ruangan::findOrFail($id);

        // + Satrio: aturan sesuai DDL peminjaman; pesan per kolom tampil di bawah field (x-form_error)
        $data = $request->validate([
            'nama_kegiatan'            => 'required|string|max:150',
            'tujuan'                   => 'required|string',
            'departemen_penyelenggara' => 'required|string|max:100',
            'tanggal_pakai'            => 'required|date|after_or_equal:today',
            'waktu_mulai'              => 'required|date_format:H:i',
            'waktu_selesai'            => 'required|date_format:H:i|after:waktu_mulai',
        ], [
            'required'            => ':attribute wajib diisi.',
            'max.string'          => ':attribute maksimal :max karakter.',
            'after_or_equal'      => ':attribute tidak boleh sebelum hari ini.',
            'waktu_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ], [
            'nama_kegiatan' => 'Nama kegiatan', 'tujuan' => 'Tujuan',
            'departemen_penyelenggara' => 'Departemen', 'tanggal_pakai' => 'Tanggal',
            'waktu_mulai' => 'Jam mulai', 'waktu_selesai' => 'Jam selesai',
        ]);

        // Jam yang sudah lewat hari ini dan slot yang sudah terpakai tidak boleh disimpan
        if (Carbon::parse($data['tanggal_pakai'].' '.$data['waktu_mulai'])->lt(now())) {
            throw ValidationException::withMessages(['waktu_mulai' => 'Jam mulai sudah lewat.']);
        }
        if ($this->slotBentrok($id, $data['tanggal_pakai'], $data['waktu_mulai'], $data['waktu_selesai'])) {
            throw ValidationException::withMessages(['waktu_mulai' => 'Jam tersebut sudah terpakai. Pilih jam lain.']);
        }

        $draft = $this->draftSaya($id);
        if ($draft) {
            $draft->update($data);
        } else {
            Peminjaman::create($data + [
                'id_mahasiswa' => $this->idMahasiswa(),
                'id_ruangan'   => $id,
                'status'       => 'draft',
            ]);
        }

        return redirect()->route('booking.dokumen', $id);
    }

    // Tombol Back / X / Cancel di halaman pertama booking: popup "Save as Draft?" -> Save.
    // Menyimpan isian yang SUDAH terisi saja (draft boleh setengah terisi; lihat 10_draft_boleh_kosong.sql),
    // lalu ke daftar booking. Isian yang tidak sah (tanggal lewat, jam bentrok atau terbalik) dibuang diam-diam,
    // karena draft tidak boleh gagal disimpan saat user mau keluar.
    // CATATAN (tambahan, tidak ada di diagram awal): diagram UC-08 tidak menggambar keluar di tengah pengisian.
    //   Alasan: permintaan tim setelah asistensi; jalur Continue (simpanDraft) tetap mewajibkan semua isian.
    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    public function simpanDraftKeluar(Request $request, int $id)
    {
        // [tambahan] tidak ada pesan di sequence diagram (Back/X: Save as Draft)
        Ruangan::findOrFail($id);

        $data = $request->validate([
            'nama_kegiatan'            => 'nullable|string|max:150',
            'tujuan'                   => 'nullable|string',
            'departemen_penyelenggara' => 'nullable|string|max:100',
            'tanggal_pakai'            => 'nullable|date_format:Y-m-d',
            'waktu_mulai'              => 'nullable|date_format:H:i',
            'waktu_selesai'            => 'nullable|date_format:H:i',
        ]);

        $tanggal = $data['tanggal_pakai'] ?? null;
        $mulai = $data['waktu_mulai'] ?? null;
        $selesai = $data['waktu_selesai'] ?? null;

        if ($tanggal && $tanggal < now()->toDateString()) {
            $tanggal = null;
        }
        if (! $tanggal || ! $mulai || ! $selesai || $selesai <= $mulai
            || Carbon::parse($tanggal.' '.$mulai)->lt(now())
            || $this->slotBentrok($id, $tanggal, $mulai, $selesai)) {
            $mulai = $selesai = null;
        }

        $isi = [
            'nama_kegiatan'            => $data['nama_kegiatan'] ?? null,
            'tujuan'                   => $data['tujuan'] ?? null,
            'departemen_penyelenggara' => $data['departemen_penyelenggara'] ?? null,
            'tanggal_pakai'            => $tanggal,
            'waktu_mulai'              => $mulai,
            'waktu_selesai'            => $selesai,
        ];

        $draft = $this->draftSaya($id);
        if (collect($isi)->filter(fn ($v) => $v !== null)->isEmpty()) {
            return redirect()->route('rooms.detail', $id);   // tidak ada yang diisi: tidak ada yang disimpan
        }

        if ($draft) {
            $draft->update($isi);
        } else {
            Peminjaman::create($isi + [
                'id_mahasiswa' => $this->idMahasiswa(),
                'id_ruangan'   => $id,
                'status'       => 'draft',
            ]);
        }

        return redirect()->route('bookings.filter', 'pending')->with('status', 'Draft tersimpan.');
    }

    // Popup "timpa": buang draft lama ruangan ini, lalu mulai form kosong.
    // PIC kode: Muhammad Trinanda Thoriq (UC-08)
    public function timpaDraft(int $id)
    {
        // [tambahan] tidak ada pesan di sequence diagram (timpa draft lama)
        Ruangan::findOrFail($id);
        if ($draft = $this->draftSaya($id)) {
            $this->hapusDraft($draft);
        }

        return redirect()->route('booking.form', $id);
    }

    // UC-09 (Thoriq) -> pages.booking_melampirkan_dokumenpendukung (layar saja pada diagram, tanpa pesan controller)
    // PIC kode: Muhammad Trinanda Thoriq (UC-09)
    public function halamanDokumen(int $id)
    {
        // [tambahan] tidak ada pesan di sequence diagram (halaman Melampirkan Dokumen)
        $ruangan = Ruangan::findOrFail($id);
        $draft = $this->draftSaya($id);
        if (! $draft || ! $this->draftLengkap($draft)) {
            return redirect()->route('booking.form', ['id' => $id, 'lanjut' => $draft ? 1 : null]);
        }

        return view('pages.booking.booking_melampirkan_dokumenpendukung', $this->dataDokumen($ruangan, $draft));
    }

    // UC-09 (Thoriq): simpan berkas. Slot yang tidak diisi memakai dokumen lama. Jenis sama = ganti file lama.
    // Diagram awal: "Mengunggah Dokumen Surat Peminjaman v1.0".
    //   1: Klik Upload File KTM/KTP      -> 1.1: Kirim berkas KTM/KTP
    //   1.1.1: uploadDokumen()           <- method ini
    //   1.1.1.1: simpan(berkas)  -> 1.1.1.2: Tersimpan -> 1.1.2: Berhasil
    //   1.2: Tampilkan hasil upload -> 1.3: Berkas terunggah
    //   2 / 2.1 / 2.1.1 ... 2.3: urutan yang sama untuk Surat Kegiatan
    // CATATAN (beda dari diagram awal): diagram mengunggah satu berkas per klik (dua kali pemanggilan
    //   uploadDokumen). Di kode satu kiriman form membawa kedua berkas sekaligus, lalu loop menyimpan
    //   masing-masing. Alasan: layar Melampirkan Dokumen memiliki satu tombol Continue untuk dua slot,
    //   sehingga satu request lebih sederhana dan disimpan dalam satu transaksi (gagal satu = gagal semua).
    // PIC kode: Muhammad Trinanda Thoriq (UC-09)
    public function uploadDokumen(Request $request, int $id)
    {
        // 1.1.1 / 2.1.1: uploadDokumen()
        Ruangan::findOrFail($id);
        $draft = $this->draftSaya($id);
        if (! $draft || ! $this->draftLengkap($draft)) {
            return redirect()->route('booking.form', ['id' => $id, 'lanjut' => $draft ? 1 : null]);
        }

        $ada = $draft->dokumen()->get()->keyBy('jenis_dokumen');
        // CATATAN (tambahan): validasi tipe (PDF/JPG/PNG) dan ukuran maksimal 5 MB tidak digambar.
        //   Alasan: aturan dari spesifikasi kebutuhan; mencegah berkas yang tidak bisa dibuka TU.
        $aturan = [];
        foreach (self::JENIS_DOKUMEN as $jenis) {
            $aturan[$jenis] = [$ada->has($jenis) ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
        }

        $request->validate($aturan, [
            'required' => 'Berkas :attribute wajib diunggah.',
            'mimes'    => 'Format berkas harus PDF, JPG, atau PNG.',
            'max'      => 'Ukuran berkas maksimal 5 MB.',
            'file'     => 'Berkas gagal diunggah. Coba lagi.',
            'uploaded' => 'Berkas gagal diunggah. Coba lagi.',
        ], ['ktm_ktp' => 'KTM/KTP', 'surat_kegiatan' => 'Surat Peminjaman']);

        $pathLama = [];
        // 1.1.1.1 / 2.1.1.1: simpan(berkas) untuk tiap jenis dokumen
        DB::transaction(function () use ($request, $draft, $ada, &$pathLama) {
            foreach (self::JENIS_DOKUMEN as $jenis) {
                if (! $request->hasFile($jenis)) {
                    continue;
                }
                $file = $request->file($jenis);

                if ($lama = $ada->get($jenis)) {
                    $pathLama[] = $lama->path_berkas;
                    $lama->delete();
                }

                DokumenPeminjaman::create([
                    'id_peminjaman' => $draft->id,
                    'jenis_dokumen' => $jenis,
                    'nama_berkas'   => $file->getClientOriginalName(),
                    'path_berkas'   => $file->store('dokumen', 'local'),
                    'ukuran_berkas' => $file->getSize(),
                    'status'        => 'draft',
                ]);
            }
        });
        // File lama dihapus setelah transaksi berhasil
        Storage::disk('local')->delete($pathLama);

        // 1.1.2 / 2.1.2: Berhasil -> 1.2 / 2.2: Tampilkan hasil upload
        // CATATAN (beda dari diagram awal): diagram kembali ke halaman upload ("Berkas terunggah"). Di kode
        //   setelah berhasil langsung ke Ringkasan Peminjaman (UC-11). Alasan: ScreenList menyambungkan
        //   Continue ke ringkasan; halaman berkas terunggah tetap dapat dibuka dari tautan di ringkasan.
        return redirect()->route('booking.ringkasan', $id);
    }

    // UC-10 (Thoriq) -> pages.booking_berkasterunggah (halaman dokumen dengan aksi hapus)
    // Diagram awal: "Memeriksa Kembali Dokumen Peminjaman v1.0".
    //   1.1.1.3: ambilDokumen()      <- method ini
    //   1.1.1.4: Data berkas
    //   1.2: Tampilkan daftar berkas -> 1.3: Daftar berkas tampil
    // PIC kode: Muhammad Trinanda Thoriq (UC-10)
    public function ambilDokumen(int $id)
    {
        // 1.1.1.3: ambilDokumen() -> 1.1.1.4: Data berkas
        $ruangan = Ruangan::findOrFail($id);
        $draft = $this->draftSaya($id);
        if (! $draft || ! $this->draftLengkap($draft)) {
            return redirect()->route('booking.form', ['id' => $id, 'lanjut' => $draft ? 1 : null]);
        }

        // 1.1.1.4: Data berkas (daftar dokumen milik draft)
        return view('pages.booking.booking_berkasterunggah', $this->dataDokumen($ruangan, $draft));
    }

    // UC-10 (Thoriq): hapus satu dokumen (baris database dan filenya), lalu muat ulang halaman.
    // Diagram awal:
    //   1: Klik ikon hapus -> 1.1: Hapus berkas
    //   1.1.1: hapusDokumen()        <- method ini
    //   1.1.1.1: hapus(berkas) -> 1.1.1.2: Terhapus
    //   1.1.1.3: ambilDokumen() -> 1.1.1.4: Data berkas   (pada kode: redirect ke ambilDokumen)
    //   1.1.2: Berhasil
    // CATATAN (beda dari diagram awal): pada diagram hapusDokumen() memanggil ambilDokumen() langsung
    //   (1.1.1.3). Di kode hapusDokumen() mengarahkan (redirect) ke route yang menjalankan ambilDokumen().
    //   Alasan: pola Post/Redirect/Get; tanpa itu menekan refresh browser mengulang permintaan hapus.
    // PIC kode: Muhammad Trinanda Thoriq (UC-10)
    public function hapusDokumen(Request $request, int $id)
    {
        // 1.1.1: hapusDokumen()
        Ruangan::findOrFail($id);
        $draft = $this->draftSaya($id);
        if (! $draft || ! $this->draftLengkap($draft)) {
            return redirect()->route('booking.form', ['id' => $id, 'lanjut' => $draft ? 1 : null]);
        }

        $request->validate(['jenis_dokumen' => 'required|in:'.implode(',', self::JENIS_DOKUMEN)]);

        $dok = $draft->dokumen()->where('jenis_dokumen', $request->input('jenis_dokumen'))->first();
        if ($dok) {
            $path = $dok->path_berkas;
            // 1.1.1.1: hapus(berkas) + 1.1.1.2: Terhapus
            $dok->delete();
            Storage::disk('local')->delete($path);
        }

        // 1.1.1.3: ambilDokumen() (lewat redirect) -> 1.1.2: Berhasil
        return redirect()->route('booking.dokumen.terunggah', $id);
    }

    // UC-11 (Thalia) -> pages.booking_ringkasanpeminjaman
    // CATATAN (beda dari diagram awal, logika): pada diagram UC-11 ("Memesan Ruangan V1.0") pesan 1.1
    //   "Buka halaman Confirmation" langsung antar-boundary, tanpa controller. Di kode halaman ini dibuka lewat
    //   route dan method ini. Alasan: ringkasan harus memuat data draft (ruangan, jadwal, dokumen) dari database.
    // PIC kode: Thalia Harnum Fathina (UC-11)
    public function ambilDataPeminjaman(int $id)
    {
        // 1.1: Buka halaman Confirmation -> 1.2: Ringkasan peminjaman ditampilkan (pesan antar-boundary, lihat catatan)
        $ruangan = Ruangan::with('fasilitas')->findOrFail($id);
        $draft = $this->draftSaya($id);
        if (! $draft || ! $this->draftLengkap($draft)) {
            return redirect()->route('booking.form', ['id' => $id, 'lanjut' => $draft ? 1 : null]);
        }

        $dokumen = $draft->dokumen()->get();
        if ($dokumen->pluck('jenis_dokumen')->unique()->count() < count(self::JENIS_DOKUMEN)) {
            return redirect()->route('booking.dokumen', $id)
                ->withErrors(['surat_kegiatan' => 'Lengkapi dokumen KTM/KTP dan Surat Peminjaman terlebih dulu.']);
        }

        return view('pages.booking.booking_ringkasanpeminjaman', [
            'id'      => $id,
            'booking' => $this->dataRingkasan($draft, $ruangan),
        ]);
    }

    // UC-11 (Thalia): kirim pengajuan (draft -> pending). Trigger database mengisi tanggal_pengajuan,
    // riwayat, dan notifikasi. Setelah itu {id} di URL berikutnya = id PEMINJAMAN.
    // Diagram awal: "Memesan Ruangan V1.0".
    //   2: Klik Finish Booking -> 2.1: Menampilkan konfirmasi pemesanan
    //   3: Klik Proceed
    //   3.1: kirimPengajuan()
    //   3.1.1: simpanPengajuan()        <- method ini
    //   3.1.1.1: simpan(dataPeminjaman) -> 3.1.1.2: dataTersimpan
    //   3.1.2: pengajuanBerhasil -> 3.2: pengajuanBerhasil -> 3.3: Buka halaman Request Submitted
    //   3.4: Halaman Request Submitted ditampilkan
    //   [Cancel] 6 / 6.1: Konfirmasi ditutup
    // CATATAN (beda dari diagram awal, penamaan): pesan 3.1 (kirimPengajuan) dan 3.1.1 (simpanPengajuan)
    //   disatukan menjadi satu method simpanPengajuan() di controller. Alasan: kirimPengajuan() hanya
    //   meneruskan ke simpanPengajuan() tanpa logika, dan Katalog Penamaan mencatat satu method.
    // CATATAN (penamaan): pesan 1 pada diagram berlabel "Klik Continue to Payment", tetapi diagram maupun
    //   kode tidak punya langkah pembayaran; pesan itu hanya membuka halaman Confirmation (1.1).
    // PIC kode: Thalia Harnum Fathina (UC-11)
    public function simpanPengajuan(Request $request, int $id)
    {
        // 3.1.1: simpanPengajuan()
        Ruangan::findOrFail($id);
        $draft = $this->draftSaya($id);
        if (! $draft) {
            // Kiriman kedua dari klik ganda: pengajuan sudah terkirim, tampilkan halaman berhasil (SR-03).
            $baru = Peminjaman::where('id_mahasiswa', $this->idMahasiswa())
                ->where('id_ruangan', $id)
                ->whereIn('status', ['pending', 'disetujui'])
                ->where('tanggal_pengajuan', '>=', now()->subMinute())
                ->latest('tanggal_pengajuan')
                ->first();

            return $baru
                ? redirect()->route('booking.berhasil', $baru->id)
                : redirect()->route('booking.form', $id);
        }

        // CATATAN (tambahan): tiga pemeriksaan di bawah (dokumen lengkap, jadwal belum lewat, slot belum
        //   dipakai orang lain) tidak digambar. Alasan: antara membuat draft dan menekan Proceed bisa ada
        //   jeda lama; data harus dicek ulang sebelum diajukan.
        $jumlahJenis = $draft->dokumen()->distinct()->count('jenis_dokumen');
        if ($jumlahJenis < count(self::JENIS_DOKUMEN)) {
            return redirect()->route('booking.dokumen', $id)
                ->withErrors(['surat_kegiatan' => 'Lengkapi dokumen KTM/KTP dan Surat Peminjaman terlebih dulu.']);
        }

        $tanggal = Carbon::parse($draft->tanggal_pakai)->toDateString();
        $mulai = substr($draft->waktu_mulai, 0, 5);
        $selesai = substr($draft->waktu_selesai, 0, 5);

        if (Carbon::parse($tanggal.' '.$mulai)->lt(now())) {
            return redirect()->route('booking.form', ['id' => $id, 'lanjut' => 1])
                ->withErrors(['tanggal_pakai' => 'Jadwal sudah lewat. Pilih tanggal dan jam yang baru.']);
        }
        if ($this->slotBentrok($id, $tanggal, $mulai, $selesai)) {
            return redirect()->route('booking.form', ['id' => $id, 'lanjut' => 1])
                ->withErrors(['waktu_mulai' => 'Slot ruangan sudah terpakai pada jam tersebut. Pilih jam lain.']);
        }

        try {
            // 3.1.1.1: simpan(dataPeminjaman) + 3.1.1.2: dataTersimpan
            //   (status draft -> pending; trigger database mengisi tanggal_pengajuan, riwayat, notifikasi)
            $draft->update(['status' => 'pending']);
        } catch (QueryException $e) {
            // Pesan dari trigger/aturan database (SQLSTATE 45000)
            return redirect()->route('booking.ringkasan', $id)
                ->withErrors(['kirim' => 'Pengajuan gagal dikirim. '.($e->errorInfo[2] ?? '')]);
        }

        // 3.1.2 / 3.2: pengajuanBerhasil -> 3.3: Buka halaman Request Submitted (lewat route booking.berhasil)
        return redirect()->route('booking.berhasil', $draft->id);
    }

    // UC-11 (Thalia) -> pages.booking_berhasil. {id} = id peminjaman yang baru dikirim.
    // PIC kode: Thalia Harnum Fathina (UC-11)
    public function berhasil(int $id)
    {
        // 3.3: Buka halaman Request Submitted -> 3.4: Halaman Request Submitted ditampilkan
        $p = Peminjaman::where('id', $id)
            ->where('id_mahasiswa', $this->idMahasiswa())
            ->where('status', '<>', 'draft')
            ->firstOrFail();

        return view('pages.booking.booking_berhasil', ['id' => $p->id]);
    }

    // UC-12 Check-In (kode: Thoriq) dan UC-13 Check-Out (kode: Thalia); PIC use case keduanya: Satrio
    // $aksi = 'checkin' | 'checkout' -> pages.checkin / checkout / berhasilcheckin / berhasilcheckout
    // Diagram awal: "Check-In Ruangan [Mahasiswa ITS] v1.0" dan "Check-Out Ruangan" (Mahasiswa ITS / Tata Usaha).
    //   1: Klik tombol Check-In (atau Check-Out) -> 1.1: halaman proses_check_in / proses_check_out tampil
    // CATATAN (beda dari diagram awal, logika): pesan 1 pada diagram tidak memanggil method. Di kode
    //   halamannya dibuka lewat halamanRoomState() agar bisa mengarahkan user bila statusnya tidak cocok
    //   (mis. sudah check-in lalu membuka halaman check-in lagi).
    // PIC kode: Muhammad Trinanda Thoriq (UC-12 Check-In) & Thalia Harnum Fathina (UC-13 Check-Out) | PIC use case: Muhammad Satrio Adjie
    public function halamanRoomState(int $id, string $aksi)
    {
        // 1.1: halaman proses_check_in / proses_check_out tampil (pesan layar, lihat catatan)
        $this->cariPeminjaman($id);   // 404 bila bukan milik user
        $booking = PeminjamanTampil::findOrFail($id);

        if ($aksi === 'checkin') {
            if ($booking->status === 'berlangsung') {
                return redirect()->route('checkout', $id);
            }
            if ($booking->status !== 'disetujui') {
                return redirect()->route('bookings.summary', $id);
            }

            return view('pages.checkin.checkin', [
                'booking'     => $booking,
                'bisaCheckin' => StatusPeminjaman::bisaCheckin($booking),
            ]);
        }

        if ($booking->status !== 'berlangsung') {
            return redirect()->route('bookings.summary', $id);
        }

        return view('pages.checkin.checkout', ['booking' => $booking]);
    }

    // Foto, catatan, dan checklist tidak disimpan (aturan DDL). Trigger menulis riwayat dan notifikasi.
    // Diagram awal (Check-In; Check-Out identik dengan tombol Check-Out):
    //   2: Klik tombol Proceed
    //   2.1: Buka halaman Berhasil Check-In
    //   2.1.1: updateRoomState()             <- method ini
    //   2.1.1.1: Update room status          -> Peminjaman::update(status, waktu_checkin/waktu_checkout)
    //   2.1.1.1.1.1: Load view berhasil_check_in (berhasil_check_out)
    //   [Klik tombol Cancel] 3 / 3.1: kembali, tidak memanggil method
    // CATATAN (beda dari diagram awal, logika): nilai $aksi ('checkin'|'checkout') menentukan status asal dan
    //   tujuan sehingga satu method melayani check-in dan check-out. Alasan: kedua alur identik pada diagram,
    //   hanya status dan kolom waktunya yang berbeda.
    // PIC kode: Muhammad Trinanda Thoriq (UC-12 Check-In) & Thalia Harnum Fathina (UC-13 Check-Out) | PIC use case: Muhammad Satrio Adjie
    public function updateRoomState(Request $request, int $id, string $aksi)
    {
        // 2.1.1: updateRoomState()
        $p = $this->cariPeminjaman($id);
        [$asal, $tujuan, $kolomWaktu] = $aksi === 'checkin'
            ? ['disetujui', 'berlangsung', 'waktu_checkin']
            : ['berlangsung', 'selesai', 'waktu_checkout'];

        // CATATAN (tambahan, tidak ada di diagram awal): tiga penjaga di bawah (kiriman ulang, status tidak
        //   cocok, jendela waktu check-in). Alasan: tombol Proceed bisa ditekan dua kali, dan aturan bisnis
        //   membatasi check-in 1 jam sebelum sampai 15 menit setelah jam mulai (StatusPeminjaman::bisaCheckin).
        // Kiriman ulang (klik ganda): aksi sudah berhasil.
        if ($p->status === $tujuan) {
            return redirect()->route($aksi.'.success', $id);
        }

        if ($p->status !== $asal) {
            return redirect()->route('bookings.summary', $id);
        }

        if ($aksi === 'checkin') {
            $baris = PeminjamanTampil::findOrFail($id);
            if (! StatusPeminjaman::bisaCheckin($baris)) {
                return redirect()->route('checkin', $id)->withErrors([
                    'checkin' => 'Check-in hanya dibuka 1 jam sebelum mulai sampai 15 menit setelah mulai.',
                ]);
            }
        }

        try {
            // 2.1.1.1: Update room status (UPDATE bersyarat: hanya jika status masih $asal, agar aman dari klik ganda)
            Peminjaman::where('id', $id)->where('status', $asal)
                ->update(['status' => $tujuan, $kolomWaktu => now()]);
        } catch (QueryException $e) {
            return redirect()->route($aksi, $id)->withErrors([$aksi => $e->errorInfo[2] ?? 'Gagal memperbarui status.']);
        }

        // 2.1.1.1.1.1: Load view berhasil_check_in / berhasil_check_out (lewat route *.success)
        return redirect()->route($aksi.'.success', $id);
    }

    // Halaman berhasil check-in / check-out.
    // Diagram awal: pesan 2.1.1.1.1.1 "Load view berhasil_check_in / berhasil_check_out".
    // CATATAN (beda dari diagram awal): view dimuat oleh method terpisah ini, bukan langsung dari
    //   updateRoomState(). Alasan: pola Post/Redirect/Get; refresh halaman berhasil tidak mengulang update status.
    // PIC kode: Muhammad Trinanda Thoriq (UC-12 Check-In) & Thalia Harnum Fathina (UC-13 Check-Out) | PIC use case: Muhammad Satrio Adjie
    public function berhasilRoomState(int $id, string $aksi)
    {
        // 2.1.1.1.1.1: Load view berhasil_check_in / berhasil_check_out
        $p = $this->cariPeminjaman($id);

        if ($aksi === 'checkin') {
            abort_if($p->status !== 'berlangsung', 404);

            return view('pages.checkin.berhasilcheckin');
        }

        abort_if($p->status !== 'selesai', 404);

        return view('pages.checkin.berhasilcheckout', [
            'id'          => $p->id,
            // CATATAN (tambahan): penanda sudah diulas menentukan tombol "Review Room" (UC-14) ditampilkan.
            'sudahDiulas' => UlasanPeminjaman::where('id_peminjaman', $p->id)->exists(),
        ]);
    }
}

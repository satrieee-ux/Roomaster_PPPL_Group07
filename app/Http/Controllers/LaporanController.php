<?php

// "PIC kode" per method = yang menerapkan kode. Bila PIC use case berbeda, ditulis juga "PIC use case".
// UC-18 Scan QR Ruangan, UC-19 Melaporkan Informasi Kerusakan Fasilitas, UC-20 Melihat Ringkasan & History Laporan
// Diperbaiki oleh: Muhammad Satrio Adjie (5026241065), tambah prefix pages. pada view dan validasi form laporan
//
// Acuan: sequence diagram awal (CDR) di folder Drive "QReport": "Scan QR v1.0" (UC-18), "Melaporkan Informasi
// Kerusakan Fasilitas v1.0" (UC-19), dan "Melihat Ringkasan & History Laporan v1.0" (UC-20). Nomor di
// komentar = nomor pesan pada gambar diagram. Hal yang berbeda dari diagram ditandai "CATATAN" + alasannya.
// Akses data memakai Eloquent ORM (tanpa DB::table).
//
// Pesan ke entity Laporan Kerusakan pada diagram UC-19 dan UC-20 dipetakan ke model LaporanKerusakan:
//   getRingkasan() dan getHistori() = method di model dengan nama yang sama.
//   save() = LaporanKerusakan::create() / update(); keduanya memanggil Model::save() milik Eloquent,
//   jadi tidak perlu method pembungkus bernama save() (akan menimpa save() bawaan Eloquent).

namespace App\Http\Controllers;

use App\Models\BuktiLaporan;
use App\Models\LaporanKerusakan;
use App\Models\Ruangan;
use App\Support\KirimSekali;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LaporanController extends Controller
{
    // ENUM laporan_kerusakan.kategori_kerusakan => label
    private const KATEGORI = [
        'ac' => 'Air Conditioning', 'proyektor_av' => 'Projector',
        'listrik' => 'Lighting', 'furnitur' => 'Desk/Seating',
        'jaringan' => 'Network', 'kebersihan' => 'Cleanliness', 'lainnya' => 'Others',
    ];

    // ENUM kategori_kerusakan => nama ikon (harus ada di components/icon.blade.php)
    private const IKON = [
        'ac' => 'air-vent', 'proyektor_av' => 'projector', 'listrik' => 'lightbulb',
        'furnitur' => 'armchair', 'jaringan' => 'wifi', 'kebersihan' => 'alert-circle', 'lainnya' => 'alert-circle',
    ];

    private const MAKS_BUKTI = 10;          // jumlah file bukti per laporan
    private const MAKS_BUKTI_KB = 20480;    // ukuran per file (20 MB)

    // ASSUMPTION: model auth profil_pengguna punya kolom id_mahasiswa.
    // Kalau login hanya menyimpan id di session, ganti dengan (int) session('id_mahasiswa').
    // PIC kode: Anastasia Azzahra Rafif (UC-18/UC-19/UC-20)
    private function mahasiswaId(): int
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram
        return (int) Auth::user()->id_mahasiswa;
    }

    // UC-18 Scan QR Ruangan.
    // Diagram awal "Scan QR v1.0":
    //   1: klik QReport -> halaman QReporting tampil   <- scan()
    //   2: scan/upload QR -> 2.1: kirim QR
    //   2.1.1: ambilDataRuangan(QR) -> 2.1.1.1: getRuangan(QR) -> 2.1.1.1.1: dataRuangan   <- RuanganController::ambilDataRuangan()
    //   2.1.1.1.1.1: dataRuangan -> 2.1.1.1.1.1.1: load view detail kerusakan -> tampilkan detail kerusakan   <- create()
    // CATATAN (beda dari diagram awal, logika): scan() menyediakan daftar kode ruangan untuk simulasi scan.
    //   Alasan: pembacaan kamera tidak bisa dijalankan saat demo di laptop, sehingga dipilih kode dari daftar.
    // PIC kode: Anastasia Azzahra Rafif (UC-18)
    public function scan()
    {
        // 1: klik QReport -> Halaman_QReporting tampil (pesan layar, lihat catatan)
        // Simulasi hasil scan: pakai kode ruangan pertama di data dummy
        $daftarKode = Ruangan::orderBy('id')->pluck('kode_ruangan')->all();
        $kodeDemo = $daftarKode[0] ?? '';

        return view('pages.laporan.halaman_qreporting', compact('kodeDemo', 'daftarKode'));
    }

    // UC-19: form laporan (view detail kerusakan). ?ruangan=ID (hasil scan) | ?draft=ID (lanjut draft)
    // CATATAN (logika): view detail kerusakan dibuka lewat redirect dari ambilDataRuangan(QR). Alasan: form yang sama
    //   juga dipakai melanjutkan draft laporan (UC-19), dan redirect mencegah kirim ulang saat halaman di-refresh.
    // Diagram awal "Melaporkan Informasi Kerusakan Fasilitas v1.0": pesan 1 "isi form detail" (di layar).
    // CATATAN (tambahan, tidak ada di diagram): ?draft=ID melanjutkan draft laporan. Alasan: ScreenList
    //   menambah tombol "Save as Draft" dan kartu draft di riwayat laporan.
    // PIC kode: Anastasia Azzahra Rafif (UC-18/UC-19)
    public function create(Request $request)
    {
        // 2.1.1.1.1.1.1: load view detail kerusakan (lanjutan ambilDataRuangan)
        $draft = null;
        // Hanya teks yang diterima; bentuk lain (mis. ?kode[]=x) dianggap kosong.
        $idDraft = is_string($request->query('draft')) ? $request->query('draft') : '';
        // ?ruangan=ID dikirim RuanganController::ambilDataRuangan() setelah getRuangan(QR) berhasil
        $idRuangan = is_string($request->query('ruangan')) ? $request->query('ruangan') : '';

        if (ctype_digit($idDraft)) {
            $draft = LaporanKerusakan::milik($this->mahasiswaId())
                ->where('id', $idDraft)
                ->where('status', 'draft')
                ->first();
        }

        // dataRuangan: dari draft, atau dari ruangan hasil ambilDataRuangan(QR)
        $ruangan = $draft
            ? Ruangan::find($draft->id_ruangan)
            : (ctype_digit($idRuangan) ? Ruangan::find((int) $idRuangan) : null);

        abort_if(! $ruangan, 404, 'Ruangan tidak ditemukan.');

        $location = [
            'id'      => $ruangan->id,
            'room'    => $ruangan->kode_ruangan . ' - ' . $ruangan->nama_ruangan,
            'address' => $ruangan->lokasi,
        ];

        // ASSUMPTION: nama ikon harus ada di icon.blade.php
        $categories = [
            ['value' => 'ac',           'label' => 'Air Conditioning', 'icon' => 'air-vent'],
            ['value' => 'proyektor_av', 'label' => 'Projector',        'icon' => 'projector'],
            ['value' => 'listrik',      'label' => 'Lighting',         'icon' => 'lightbulb'],
            ['value' => 'furnitur',     'label' => 'Desk/Seating',     'icon' => 'armchair'],
        ];

        // Bukti yang sudah tersimpan pada draft ini (ditampilkan lagi sebagai preview).
        $bukti = $draft
            ? $draft->bukti()->orderBy('id')->get()
                ->map(fn ($b) => [
                    'id'     => $b->id,
                    'url'    => asset('storage/'.$b->path_berkas),
                    'jenis'  => $b->jenis_media,
                    'nama'   => $b->nama_berkas,
                    'ukuran' => $b->ukuran_berkas,
                ])->all()
            : [];

        // 2.1.1.1.1.1.1: load view detail kerusakan -> tampilkan detail kerusakan
        return view('pages.laporan.halaman_reporting_detail_kerusakan', compact('location', 'categories', 'draft', 'bukti') + [
            'batas' => $this->batasUnggah(),
        ]);
    }

    // Batas unggah efektif: aturan aplikasi dibatasi lagi oleh php.ini.
    // PIC kode: Anastasia Azzahra Rafif (UC-19)
    private function batasUnggah(): array
    {
        // [pendukung] helper internal, tidak ada pesan di sequence diagram
        $byte = function (string $nilai): int {
            $angka = (int) $nilai;

            return match (strtoupper(substr(trim($nilai), -1))) {
                'G' => $angka * 1073741824,
                'M' => $angka * 1048576,
                'K' => $angka * 1024,
                default => $angka,
            };
        };
        $perFile = $byte((string) ini_get('upload_max_filesize'));
        $total = $byte((string) ini_get('post_max_size'));

        return [
            'jumlah'  => min(self::MAKS_BUKTI, (int) ini_get('max_file_uploads') ?: self::MAKS_BUKTI),
            'perFile' => min(self::MAKS_BUKTI_KB * 1024, $perFile ?: PHP_INT_MAX),
            // sisakan ruang untuk isian teks; 0 = tidak dibatasi
            'total'   => $total > 0 ? max(0, $total - 262144) : 0,
        ];
    }

    // UC-19: simpan laporan. aksi=draft -> status draft, aksi=kirim -> status pending.
    // Draft boleh belum lengkap; saat dikirim semua isian wajib.
    // Diagram awal "Melaporkan Informasi Kerusakan Fasilitas v1.0":
    //   2: klik send -> 2.1: kirim data
    //   2.1.1: simpanLaporan()                   <- method ini
    //   2.1.1.1: save() -> 2.1.1.1.1: hasilSimpan -> 2.1.1.1.1.1: hasilSimpan
    //   2.1.1.1.1.1.1: load view -> 2.1.1.1.1.1.1.1: tampilkan halaman report submitted
    // CATATAN (beda dari diagram awal, logika): diagram hanya menggambar satu penyimpanan (save()). Di kode
    //   ada dua jalur, aksi=draft (status draft) dan aksi=kirim (status pending), serta penyimpanan berkas
    //   bukti (tabel bukti_laporan) dalam satu transaksi. Alasan: ScreenList punya "Save as Draft", dan bukti
    //   foto/video disimpan bersama laporan agar tidak ada laporan tanpa bukti yang sudah diunggah.
    // CATATAN (tambahan): KirimSekali::klaim() mencegah laporan tersimpan dua kali saat tombol Send ditekan dua kali.
    // PIC kode: Anastasia Azzahra Rafif (UC-19)
    public function simpanLaporan(Request $request)
    {
        // 2.1.1: simpanLaporan()
        $wajib = $request->input('aksi') === 'kirim' ? 'required' : 'nullable';

        $data = $request->validate([
            'aksi'               => ['required', Rule::in(['draft', 'kirim'])],
            'id_draft'           => ['nullable', 'integer'],
            'id_ruangan'         => ['required', 'exists:data_ruangan,id'],
            'judul'              => [$wajib, 'string', 'max:150'],
            'kategori_kerusakan' => [$wajib, Rule::in(array_keys(self::KATEGORI))],
            'deskripsi_masalah'  => [$wajib, 'string'],
            'bukti'              => ['nullable', 'array', 'max:'.self::MAKS_BUKTI],
            'bukti.*'            => ['file', 'mimes:jpg,jpeg,png,webp,mp4,mov', 'max:'.self::MAKS_BUKTI_KB],
            'hapus_bukti'        => ['nullable', 'array'],
            'hapus_bukti.*'      => ['integer'],
        ], [
            'judul.required'              => 'Judul laporan wajib diisi.',
            'judul.max'                   => 'Judul maksimal :max karakter.',
            'kategori_kerusakan.required' => 'Pilih satu kategori.',
            'deskripsi_masalah.required'  => 'Deskripsi masalah wajib diisi.',
            'bukti.max'                   => 'Maksimal :max file bukti.',
            'bukti.*.mimes'               => 'Bukti harus berupa JPG, PNG, WEBP, MP4, atau MOV.',
            'bukti.*.max'                 => 'Ukuran tiap file bukti maksimal 20 MB.',
            'bukti.*.uploaded'            => 'File gagal diunggah. Ukurannya mungkin melebihi batas upload server.',
        ]);

        // Form yang sama terkirim dua kali: jangan simpan lagi.
        if (! KirimSekali::klaim($request)) {
            $tersimpan = KirimSekali::hasil($request);

            return $tersimpan && $data['aksi'] === 'kirim'
                ? redirect()->route('report.submitted', $tersimpan)
                : redirect()->route('report.history');
        }

        // Lanjut draft -> update baris lama, bukan buat baris baru
        $draft = ! empty($data['id_draft'])
            ? LaporanKerusakan::milik($this->mahasiswaId())
                ->where('id', $data['id_draft'])
                ->where('status', 'draft')
                ->first()
            : null;

        // Kiriman ulang draft yang sudah terkirim (klik ganda)
        if (! $draft && ! empty($data['id_draft'])) {
            return redirect()->route('report.history');
        }

        $hapus = $draft
            ? $draft->bukti()->whereIn('id', $data['hapus_bukti'] ?? [])->get()
            : collect();
        $tersisa = $draft ? $draft->bukti()->count() - $hapus->count() : 0;

        if ($tersisa + count($request->file('bukti', [])) > self::MAKS_BUKTI) {
            KirimSekali::lepas($request);

            return back()->withInput()->withErrors(['bukti' => 'Maksimal '.self::MAKS_BUKTI.' file bukti.']);
        }

        try {
            $id = DB::transaction(function () use ($data, $request, $draft, $hapus) {
                $payload = [
                    'id_ruangan'         => $data['id_ruangan'],
                    'id_mahasiswa'       => $this->mahasiswaId(),
                    // judul dan deskripsi NOT NULL: draft kosong disimpan sebagai teks kosong
                    'judul'              => $data['judul'] ?? '',
                    'kategori_kerusakan' => $data['kategori_kerusakan'] ?? null,
                    'deskripsi_masalah'  => $data['deskripsi_masalah'] ?? '',
                    'tanggal_lapor'      => now(),
                ];
                $status = $data['aksi'] === 'draft' ? 'draft' : 'pending';

                // 2.1.1.1: save() + 2.1.1.1.1: hasilSimpan (created_at/updated_at diisi otomatis oleh Eloquent)
                if ($draft) {
                    $draft->update($payload);
                    $id = $draft->id;
                } else {
                    $id = LaporanKerusakan::create($payload + ['status' => $status])->id;
                }

                if ($hapus->isNotEmpty()) {
                    BuktiLaporan::whereIn('id', $hapus->pluck('id'))->delete();
                }

                foreach ($request->file('bukti', []) as $file) {
                    BuktiLaporan::create([
                        'id_laporan'    => $id,
                        // ASSUMPTION: nilai ENUM jenis_media = 'foto' | 'video'
                        'jenis_media'   => str_starts_with($file->getMimeType(), 'video') ? 'video' : 'foto',
                        'nama_berkas'   => $file->getClientOriginalName(),
                        'path_berkas'   => $file->store('bukti_laporan', 'public'),
                        'ukuran_berkas' => $file->getSize(),
                    ]);
                }

                // Draft yang dikirim: status diubah paling akhir (trigger menulis notifikasi).
                if ($draft && $status === 'pending') {
                    $draft->update(['status' => 'pending']);
                }

                return $id;
            });
        } catch (\Throwable $e) {
            KirimSekali::lepas($request);   // gagal: boleh dikirim ulang
            throw $e;
        }
        KirimSekali::selesai($request, (int) $id);

        // File lama dibuang setelah database berhasil diperbarui.
        Storage::disk('public')->delete($hapus->pluck('path_berkas')->all());

        // 2.1.1.1.1.1.1: load view -> tampilkan halaman report submitted (aksi=kirim); draft kembali ke riwayat
        return $data['aksi'] === 'draft'
            ? redirect()->route('report.history')
            : redirect()->route('report.submitted', $id);
    }

    // UC-19: halaman "Report Submitted"
    // Diagram awal: 2.1.1.1.1.1.1.1: tampilkan halaman report submitted (dimuat lewat redirect dari simpanLaporan()).
    // CATATAN (beda dari diagram awal): halaman ini method sendiri, bukan langsung dari simpanLaporan().
    //   Alasan: pola Post/Redirect/Get; refresh halaman tidak mengirim ulang laporan.
    // PIC kode: Anastasia Azzahra Rafif (UC-19)
    public function submitted(int $id)
    {
        // 2.1.1.1.1.1.1: load view -> 2.1.1.1.1.1.1.1: tampilkan halaman report submitted
        $laporan = LaporanKerusakan::milik($this->mahasiswaId())->where('id', $id)->first();
        abort_if(! $laporan, 404);

        $kode = str_pad($laporan->id, 6, '0', STR_PAD_LEFT);   // guide 3.1

        return view('pages.laporan.halaman_report_submitted', compact('laporan', 'kode'));
    }

    // UC-20: ringkasan satu laporan
    // Diagram awal "Melihat Ringkasan & History Laporan v1.0":
    //   1: klik view detail -> 1.1: buka halaman Report Summary
    //   1.1.1: ambilRingkasanLaporan(id)          <- method ini
    //   1.1.1.1: getRingkasan() -> 1.1.1.1.1: dataRingkasan -> 1.1.1.1.1.1: dataRingkasan
    //   1.1.1.1.1.1.1: load view report summary -> 1.1.1.1.1.1.1.1: tampilkan report summary
    //   [alt] 3: klik Details di History -> 3.1.1: ambilRingkasanLaporan(id) (alur sama)
    // PIC kode: Anastasia Azzahra Rafif (UC-20)
    public function ambilRingkasanLaporan(int $id)
    {
        // 1.1.1 / 3.1.1: ambilRingkasanLaporan(id)
        // 1.1.1.1: getRingkasan() + 1.1.1.1.1: dataRingkasan (laporan milik user, beserta data ruangannya)
        $l = LaporanKerusakan::getRingkasan($id, $this->mahasiswaId());
        abort_if(! $l, 404);

        // Upload user => storage/app/public (guide 3.7)
        $evidence = $l->bukti()
            ->orderBy('id')
            ->get(['path_berkas', 'jenis_media'])
            ->map(fn ($b) => ['url' => asset('storage/'.$b->path_berkas), 'jenis' => $b->jenis_media])
            ->all();

        $report = [
            'status'      => $l->status,                                  // ENUM, untuk x-status_banner
            'updated'     => Carbon::parse($l->updated_at)->diffForHumans(),
            'code'        => str_pad($l->id, 6, '0', STR_PAD_LEFT),
            'judul'       => $l->judul,
            'room'        => $l->ruangan->kode_ruangan,
            'location'    => $l->ruangan->lokasi,
            'date'        => Carbon::parse($l->tanggal_lapor)->translatedFormat('j F Y'),
            'category'    => self::KATEGORI[$l->kategori_kerusakan ?? ''] ?? '-',   // SATU chip ('-' = draft belum memilih)
            'category_icon' => self::IKON[$l->kategori_kerusakan ?? ''] ?? 'alert-circle',
            'description' => $l->deskripsi_masalah,
            'evidence'    => $evidence,
        ];

        // 1.1.1.1.1.1.1: load view report summary -> tampilkan report summary
        return view('pages.laporan.halaman_ringkasan_laporan', compact('report'));
    }

    // UC-20: riwayat laporan milik user. ?filter=pending|diproses|selesai
    // Diagram awal: [alt] 2: klik back -> 2.1: buka halaman Report History
    //   2.1.1: ambilHistoriLaporan()              <- method ini
    //   2.1.1.1: getHistori() -> 2.1.1.1.1: dataHistori -> 2.1.1.1.1.1: dataHistori
    //   2.1.1.1.1.1.1: load view Report History -> 2.1.1.1.1.1.1.1: tampilkan Report History
    // CATATAN (tambahan): ?filter=pending|diproses|selesai (tab riwayat). Alasan: ScreenList riwayat laporan
    //   punya tab All, Pending, In Progress, Resolved; draft hanya muncul di tab All.
    // PIC kode: Anastasia Azzahra Rafif (UC-20)
    public function ambilHistoriLaporan(Request $request)
    {
        // 2.1.1: ambilHistoriLaporan()
        $filter = $request->query('filter');
        $filter = in_array($filter, ['pending', 'diproses', 'selesai'], true) ? $filter : null;

        // 2.1.1.1: getHistori() + 2.1.1.1.1: dataHistori
        // draft hanya muncul di tab All (filter kosong)
        $reports = LaporanKerusakan::getHistori($this->mahasiswaId(), $filter)
            ->map(fn ($r) => [
                'id'           => $r->id,
                'judul'        => $r->judul,
                'tanggal'      => $r->tanggal_lapor,
                'kategori'     => $r->kategori_kerusakan,
                'status'       => $r->status,
                'kode_ruangan' => $r->ruangan->kode_ruangan,
                'lokasi'       => $r->ruangan->lokasi,
            ])
            ->all();

        $active = ['pending' => 'Pending', 'diproses' => 'In Progress', 'selesai' => 'Resolved'][$filter] ?? 'All';

        // 2.1.1.1.1.1.1: load view Report History -> tampilkan Report History
        return view('pages.laporan.halaman_history_laporan', compact('reports', 'active'));
    }
}

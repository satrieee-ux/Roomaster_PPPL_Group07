<?php

// Dibuat oleh: Anastasia Azzahra Rafif (5026241036)
// UC-18 Scan QR Ruangan, UC-19 Melaporkan Informasi Kerusakan Fasilitas, UC-20 Melihat Ringkasan & History Laporan
// Diperbaiki oleh: Muhammad Satrio Adjie (5026241065), tambah prefix pages. pada view dan validasi form laporan

namespace App\Http\Controllers;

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
    private function mahasiswaId(): int
    {
        return (int) Auth::user()->id_mahasiswa;
    }

    // UC-18 (Tasia): Katalog menaruh ambilDataRuangan(QR) di RuanganController. Sengaja dipertahankan di
    // LaporanController (scan() dan create()) karena langsung terkait alur laporan. Dicatat di Satrio, 21 Nov 2026.
    public function scan()
    {
        // Simulasi hasil scan: pakai kode ruangan pertama di data dummy
        $daftarKode = DB::table('data_ruangan')->orderBy('id')->pluck('kode_ruangan')->all();
        $kodeDemo = $daftarKode[0] ?? '';

        return view('pages.laporan.Qreporting', compact('kodeDemo', 'daftarKode'));
    }

    // UC-19: form laporan. ?kode=SI-4202 (hasil scan) | ?draft=ID (lanjut draft)
    public function create(Request $request)
    {
        $draft = null;
        // Hanya teks yang diterima; bentuk lain (mis. ?kode[]=x) dianggap kosong.
        $idDraft = is_string($request->query('draft')) ? $request->query('draft') : '';
        $kode = is_string($request->query('kode')) ? $request->query('kode') : '';

        if (ctype_digit($idDraft)) {
            $draft = DB::table('laporan_kerusakan')
                ->where('id', $idDraft)
                ->where('id_mahasiswa', $this->mahasiswaId())
                ->where('status', 'draft')
                ->first();
        }

        $ruangan = DB::table('data_ruangan')
            ->when($draft, fn ($q) => $q->where('id', $draft->id_ruangan))
            ->when(! $draft, fn ($q) => $q->where('kode_ruangan', $kode))
            ->first();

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
            ? DB::table('bukti_laporan')->where('id_laporan', $draft->id)->orderBy('id')->get()
                ->map(fn ($b) => [
                    'id'     => $b->id,
                    'url'    => asset('storage/'.$b->path_berkas),
                    'jenis'  => $b->jenis_media,
                    'nama'   => $b->nama_berkas,
                    'ukuran' => $b->ukuran_berkas,
                ])->all()
            : [];

        return view('pages.laporan.laporkerusakan', compact('location', 'categories', 'draft', 'bukti') + [
            'batas' => $this->batasUnggah(),
        ]);
    }

    // Batas unggah efektif: aturan aplikasi dibatasi lagi oleh php.ini.
    private function batasUnggah(): array
    {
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
    public function simpanLaporan(Request $request)
    {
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
            ? DB::table('laporan_kerusakan')
                ->where('id', $data['id_draft'])
                ->where('id_mahasiswa', $this->mahasiswaId())
                ->where('status', 'draft')
                ->first()
            : null;

        // Kiriman ulang draft yang sudah terkirim (klik ganda)
        if (! $draft && ! empty($data['id_draft'])) {
            return redirect()->route('report.history');
        }

        $hapus = $draft
            ? DB::table('bukti_laporan')->where('id_laporan', $draft->id)
                ->whereIn('id', $data['hapus_bukti'] ?? [])->get()
            : collect();
        $tersisa = $draft ? DB::table('bukti_laporan')->where('id_laporan', $draft->id)->count() - $hapus->count() : 0;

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
                    'updated_at'         => now(),
                ];
                $status = $data['aksi'] === 'draft' ? 'draft' : 'pending';

                if ($draft) {
                    DB::table('laporan_kerusakan')->where('id', $draft->id)->update($payload);
                    $id = $draft->id;
                } else {
                    $id = DB::table('laporan_kerusakan')
                        ->insertGetId($payload + ['status' => $status, 'created_at' => now()]);
                }

                if ($hapus->isNotEmpty()) {
                    DB::table('bukti_laporan')->whereIn('id', $hapus->pluck('id'))->delete();
                }

                foreach ($request->file('bukti', []) as $file) {
                    DB::table('bukti_laporan')->insert([
                        'id_laporan'    => $id,
                        // ASSUMPTION: nilai ENUM jenis_media = 'foto' | 'video'
                        'jenis_media'   => str_starts_with($file->getMimeType(), 'video') ? 'video' : 'foto',
                        'nama_berkas'   => $file->getClientOriginalName(),
                        'path_berkas'   => $file->store('bukti_laporan', 'public'),
                        'ukuran_berkas' => $file->getSize(),
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                }

                // Draft yang dikirim: status diubah paling akhir (trigger menulis notifikasi).
                if ($draft && $status === 'pending') {
                    DB::table('laporan_kerusakan')->where('id', $id)->update(['status' => 'pending']);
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

        return $data['aksi'] === 'draft'
            ? redirect()->route('report.history')
            : redirect()->route('report.submitted', $id);
    }

    // UC-19: halaman "Report Submitted"
    public function submitted(int $id)
    {
        $laporan = DB::table('laporan_kerusakan')
            ->where('id', $id)
            ->where('id_mahasiswa', $this->mahasiswaId())
            ->first();
        abort_if(! $laporan, 404);

        $kode = str_pad($laporan->id, 6, '0', STR_PAD_LEFT);   // guide 3.1

        return view('pages.laporan.laporkerusakan_submitted', compact('laporan', 'kode'));
    }

    // UC-20: ringkasan satu laporan
    public function ambilRingkasanLaporan(int $id)
    {
        $l = DB::table('laporan_kerusakan as l')
            ->join('data_ruangan as r', 'r.id', '=', 'l.id_ruangan')
            ->where('l.id', $id)
            ->where('l.id_mahasiswa', $this->mahasiswaId())
            ->select('l.*', 'r.kode_ruangan', 'r.nama_ruangan', 'r.lokasi')
            ->first();
        abort_if(! $l, 404);

        // Upload user => storage/app/public (guide 3.7)
        $evidence = DB::table('bukti_laporan')
            ->where('id_laporan', $id)
            ->orderBy('id')
            ->get(['path_berkas', 'jenis_media'])
            ->map(fn ($b) => ['url' => asset('storage/'.$b->path_berkas), 'jenis' => $b->jenis_media])
            ->all();

        $report = [
            'status'      => $l->status,                                  // ENUM, untuk x-status_banner
            'updated'     => Carbon::parse($l->updated_at)->diffForHumans(),
            'code'        => str_pad($l->id, 6, '0', STR_PAD_LEFT),
            'judul'       => $l->judul,
            'room'        => $l->kode_ruangan,
            'location'    => $l->lokasi,
            'date'        => Carbon::parse($l->tanggal_lapor)->translatedFormat('j F Y'),
            'category'    => self::KATEGORI[$l->kategori_kerusakan ?? ''] ?? '-',   // SATU chip ('-' = draft belum memilih)
            'category_icon' => self::IKON[$l->kategori_kerusakan ?? ''] ?? 'alert-circle',
            'description' => $l->deskripsi_masalah,
            'evidence'    => $evidence,
        ];

        return view('pages.laporan.ringkasanlaporan', compact('report'));
    }

    // UC-20: riwayat laporan milik user. ?filter=pending|diproses|selesai
    public function ambilHistoriLaporan(Request $request)
    {
        $filter = $request->query('filter');
        $filter = in_array($filter, ['pending', 'diproses', 'selesai'], true) ? $filter : null;

        $reports = DB::table('laporan_kerusakan as l')
            ->join('data_ruangan as r', 'r.id', '=', 'l.id_ruangan')
            ->where('l.id_mahasiswa', $this->mahasiswaId())
            ->when($filter, fn ($q) => $q->where('l.status', $filter))   // draft hanya muncul di tab All
            ->orderByDesc('l.created_at')
            ->select(
                'l.id', 'l.judul', 'l.tanggal_lapor as tanggal', 'l.kategori_kerusakan as kategori',
                'l.status', 'r.kode_ruangan', 'r.lokasi'
            )
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();

        $active = ['pending' => 'Pending', 'diproses' => 'In Progress', 'selesai' => 'Resolved'][$filter] ?? 'All';

        return view('pages.laporan.riwayatlaporan', compact('reports', 'active'));
    }
}

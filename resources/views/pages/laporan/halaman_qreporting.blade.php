{{-- CATATAN penamaan: Di sequence diagram boundary ini bernama "Halaman_QReporting" (huruf besar), tidak sesuai format snake_case huruf kecil. Nama file diseragamkan menjadi halaman_qreporting. --}}
{{-- Dibuat oleh: Anastasia Azzahra Rafif (5026241036) --}}
{{-- Lifeline boundary pada sequence diagram: Halaman_QReporting (UC-18) --}}
{{-- UC-18 Scan QR Ruangan --}}
@extends('layouts.app')

@section('content')
<div class="flex min-h-full flex-col bg-grey-100">
  <header class="sticky top-0 z-20 flex h-[112px] shrink-0 items-center justify-between bg-grey-100 px-4 pt-14">
    <a href="{{ route('home') }}" data-back aria-label="Kembali" class="flex size-6 items-center justify-center text-grey-800"><x-icon name="arrow-left" :size="24" /></a>
    <h1 class="text-[16px] leading-6 font-semibold text-grey-800">QReporting</h1>
    <span class="size-6"></span>
  </header>

  <main class="flex flex-1 flex-col px-6 pb-5 pt-2">
    {{-- Tampilan kamera 342x595 --}}
    <div class="relative h-[595px] overflow-hidden rounded-3xl bg-grey-800">
      <video id="qr-video" autoplay playsinline muted class="size-full object-cover"></video>
      <img id="qr-gambar" alt="Gambar QR yang diunggah" class="absolute inset-0 hidden size-full bg-grey-800 object-contain">
      <p id="qr-status" class="absolute inset-x-5 top-5 z-10 hidden rounded-xl bg-white px-4 py-3 text-center text-[14px] leading-5 font-medium text-grey-800 shadow-card" role="status"></p>

      {{-- Bingkai pemindai: ketuk = anggap QR terbaca (simulasi) → form laporan dengan kode ruangan --}}
      <a href="{{ route('qreporting.scan', ['kode' => $kodeDemo ?? '']) }}" aria-label="Pindai QR" class="absolute left-1/2 top-[153px] size-[230px] -translate-x-1/2">
        <span class="absolute left-0 top-0 size-10 rounded-tl-2xl border-l-[3px] border-t-[3px] border-white"></span>
        <span class="absolute right-0 top-0 size-10 rounded-tr-2xl border-r-[3px] border-t-[3px] border-white"></span>
        <span class="absolute bottom-0 left-0 size-10 rounded-bl-2xl border-b-[3px] border-l-[3px] border-white"></span>
        <span class="absolute bottom-0 right-0 size-10 rounded-br-2xl border-b-[3px] border-r-[3px] border-white"></span>
      </a>

      <label class="absolute bottom-9 left-5 flex size-[72px] cursor-pointer items-center justify-center rounded-full bg-white text-primary-500" aria-label="Unggah gambar QR">
        <x-icon name="image" :size="28" />
        <input id="qr-berkas" type="file" accept="image/*" class="sr-only">
      </label>
      <a href="{{ url('/qreporting/history') }}" aria-label="Riwayat laporan"
         class="absolute bottom-9 right-5 flex size-[72px] items-center justify-center rounded-full bg-white text-primary-500">
        <x-icon name="history" :size="28" />
      </a>
    </div>

    <p class="mt-6 px-4 text-center text-[14px] leading-5 font-normal text-grey-600">Scan or Upload Designated QR from rooms to make a report.</p>
  </main>
</div>

<script>
  (function () {
    var status = document.getElementById('qr-status');
    function beri(teks) { status.textContent = teks; status.classList.remove('hidden'); }

    // Nyalakan kamera belakang sebagai pratinjau pemindai. Pemindaian kamera disimulasikan lewat ketukan pada bingkai.
    var v = document.getElementById('qr-video');
    var tanpaKamera = 'Kamera tidak tersedia. Unggah gambar QR, atau ketuk bingkai (simulasi).';
    if (!navigator.mediaDevices) { beri(tanpaKamera); }
    else {
      navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
        .then(function (s) { v.srcObject = s; })
        .catch(function () { beri(tanpaKamera); });
    }

    // Unggah gambar QR. Browser yang punya BarcodeDetector membaca isinya;
    // browser lain memakai simulasi yang sama dengan ketukan bingkai.
    var berkas = document.getElementById('qr-berkas');
    var gambar = document.getElementById('qr-gambar');
    var daftarKode = @json($daftarKode ?? []);
    var kodeDemo = @json($kodeDemo ?? '');
    var dasar = @json(route('qreporting.scan'));

    function buka(kode, jeda) {
      setTimeout(function () { location.assign(dasar + '?kode=' + encodeURIComponent(kode)); }, jeda);
    }
    function cocokkan(isi) {
      // Kode terpanjang dulu, supaya kode yang mirip tidak tertukar.
      return daftarKode.slice().sort(function (a, b) { return b.length - a.length; })
        .filter(function (k) { return isi.toUpperCase().indexOf(k.toUpperCase()) !== -1; })[0];
    }
    function simulasi() {
      beri('Gambar diterima. Pembacaan QR disimulasikan: ruangan ' + kodeDemo + '.');
      buka(kodeDemo, 1500);
    }

    berkas.addEventListener('change', function () {
      var f = berkas.files[0];
      if (!f) return;
      if (!/^image\//.test(f.type)) { beri('Pilih file gambar.'); return; }
      gambar.src = URL.createObjectURL(f);
      gambar.classList.remove('hidden');
      beri('Membaca QR...');

      if (!('BarcodeDetector' in window)) { simulasi(); return; }
      createImageBitmap(f)
        .then(function (bmp) { return new BarcodeDetector({ formats: ['qr_code'] }).detect(bmp); })
        .then(function (hasil) {
          var kode = hasil.length ? cocokkan(hasil[0].rawValue) : null;
          if (kode) { beri('QR terbaca: ' + kode); buka(kode, 700); }
          else { beri('QR ruangan tidak ditemukan pada gambar. Coba gambar lain.'); berkas.value = ''; }
        })
        .catch(simulasi);
    });
  })();
</script>
@endsection

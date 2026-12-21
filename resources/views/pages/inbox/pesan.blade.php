{{-- Dibuat oleh: Anastasia Azzahra Rafif (5026241036) --}}
{{-- PIC diagram CDR v1.0: Muhammad Satrio Adjie (5026241065); kode dikerjakan oleh nama di atas (Pembagian_Tugas_Roomaster.xlsx) --}}
{{-- UC-15 Mengirim Pesan --}}
@extends('layouts.app')

@section('content')
<div class="flex min-h-full flex-col bg-grey-50">
  <x-header_chat :name="$admin['name']" :avatar="$admin['avatar'] ?? null" :back="url('/chat')" :response="$subjudul" />

  <main class="flex flex-1 flex-col gap-6 pb-5 pt-4" data-pesan>
    @php $tanggalSebelumnya = null; @endphp
    @forelse($messages as $m)
      @if($m['tanggal'] !== $tanggalSebelumnya)
        <span class="self-center rounded-full bg-grey-800 px-3 py-1 text-[12px] leading-4 font-medium text-white">{{ $m['tanggal'] }}</span>
        @php $tanggalSebelumnya = $m['tanggal']; @endphp
      @endif
      <x-chat_bubble :side="$m['side']" :text="$m['text']" :time="$m['time']" :avatar="$m['avatar'] ?? null" :read="$m['read']" :lampiran="$m['lampiran'] ?? null" />
    @empty
      <p class="py-10 text-center text-[14px] leading-5 font-normal text-grey-500">Belum ada pesan. Mulai percakapan di bawah.</p>
    @endforelse
  </main>

  <div class="sticky bottom-0 z-30">
    <x-form_error name="isi_pesan" class="bg-grey-50 px-6 py-1" />
    <x-form_error name="lampiran" class="bg-grey-50 px-6 py-1" />
    <x-component_chatbar :action="$sendUrl" />
  </div>
</div>

<script>
  (function () {
    // Yang menggulir adalah bingkai HP (<main data-scroll-root>), bukan window.
    var bingkai = document.querySelector('[data-scroll-root]');
    function keBawah() { bingkai.scrollTop = bingkai.scrollHeight; }
    keBawah();
    window.addEventListener('load', keBawah);   // ulang setelah font dan gambar selesai dimuat

    @if($segarkan)
    // Cek pesan baru tiap 5 detik selama tab terlihat (TQ-24).
    var daftar = document.querySelector('[data-pesan]');
    var sibuk = false;
    setInterval(function () {
      if (document.hidden || sibuk) return;
      sibuk = true;
      fetch(location.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { if (!r.ok || r.redirected) throw new Error(r.status); return r.text(); })
        .then(function (html) {
          var baru = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-pesan]');
          if (!baru || baru.innerHTML === daftar.innerHTML) return;
          var diBawah = bingkai.scrollHeight - bingkai.scrollTop - bingkai.clientHeight < 80;
          daftar.innerHTML = baru.innerHTML;
          if (diBawah) keBawah();
        })
        .catch(function () {})
        .then(function () { sibuk = false; });
    }, 5000);
    @endif
  })();
</script>
@endsection

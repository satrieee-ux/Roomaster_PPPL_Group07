{{-- Dibuat oleh: Muhammad Satrio Adjie (5026241065) --}}
{{-- Komponen bersama (dipakai lintas banyak UC) --}}
{{-- Dasar popup. Buka: elemen apa pun dengan data-popup-open="ID". Tutup: data-popup-close, klik latar gelap,
     atau geser popup ke bawah (layar sentuh).
     Slot: default (isi), body (pesan kaya/HTML), actions (tombol). stack=true → tombol bertumpuk. --}}
@props([
  'id' => null, 'title' => '', 'message' => null, 'icon' => null, 'tone' => 'primary',
  'open' => true, 'sheet' => false, 'stack' => false,
])
@php
// Warna lingkaran ikon di atas judul popup per tone.
$tones = [
  'primary'   => 'bg-primary-50 text-primary-500',
  'danger'    => 'bg-danger-50 text-danger-500',
  'success'   => 'bg-success-50 text-success-500',
  'secondary' => 'bg-secondary-50 text-secondary-500',
];
// Slot kosong berarti popup tanpa isi tambahan, jadi area slot tidak dirender.
$hasSlot = trim((string) $slot) !== '';
@endphp
<div @if($id) id="{{ $id }}" @endif data-popup role="dialog" aria-modal="true"
     @class(['fixed inset-0 z-50 flex justify-center bg-black/50', 'items-end' => $sheet, 'items-center px-5' => ! $sheet, 'hidden' => ! $open])>
  <div @class([
    'w-full bg-grey-50 shadow-card',
    'max-w-[390px] rounded-t-3xl p-6' => $sheet,
    'max-w-[350px] rounded-2xl border border-grey-200 p-6' => ! $sheet,
  ])>
    @if($icon)
      <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full {{ $tones[$tone] ?? $tones['primary'] }}">
        <x-icon :name="$icon" :size="28" />
      </div>
    @endif
    @if($title)<h2 class="text-center text-[16px] leading-6 font-semibold text-grey-800">{{ $title }}</h2>@endif
    @if($message)<p class="mt-0.5 text-center text-[14px] leading-5 font-normal text-grey-500">{{ $message }}</p>@endif
    @isset($body)<div class="mt-0.5 text-center text-[14px] leading-5 font-normal text-grey-500">{{ $body }}</div>@endisset
    @if($hasSlot)<div class="{{ ($title || $message || isset($body)) ? 'mt-5' : '' }}">{{ $slot }}</div>@endif
    @isset($actions)
      <div @class(['mt-5 flex', 'flex-col gap-2' => $stack, 'gap-3' => ! $stack])>{{ $actions }}</div>
    @endisset
  </div>
</div>

@once
<script>
  // Satu pendengar klik untuk semua popup: [data-popup-open="id"] membuka popup ber-id itu,
  // [data-popup-close] menutup popup terdekat, dan klik pada latar gelap juga menutup.
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-popup-open]');
    if (o) { e.preventDefault(); var p = document.getElementById(o.dataset.popupOpen); if (p) p.classList.remove('hidden'); return; }
    var c = e.target.closest('[data-popup-close]');
    if (c) { e.preventDefault(); var q = c.closest('[data-popup]'); if (q) q.classList.add('hidden'); return; }
    if (e.target.hasAttribute && e.target.hasAttribute('data-popup')) e.target.classList.add('hidden');
  });

  // Swipe down: geser panel popup ke bawah untuk menutup (efeknya sama dengan mengetuk latar gelap).
  // Selama isi popup masih bisa digulir ke atas, geseran dipakai untuk menggulir, bukan menutup.
  (function () {
    var geser = null;   // { popup, panel, x, y, dy, waktu, aktif }

    // true bila ada area gulir (dari titik sentuh sampai panel) yang belum berada di paling atas.
    function masihBisaNaik(el, batas) {
      for (; el && el !== batas.parentElement; el = el.parentElement) {
        if (el.scrollTop > 0 && el.scrollHeight > el.clientHeight) return true;
      }
      return false;
    }

    function kembalikan(panel) {
      panel.style.transition = 'transform .2s ease-out';
      panel.style.transform = '';
    }

    document.addEventListener('touchstart', function (e) {
      if (geser && geser.aktif) kembalikan(geser.panel);
      geser = null;
      if (e.touches.length !== 1) return;
      var popup = e.target.closest('[data-popup]');
      var panel = popup && popup.firstElementChild;
      if (!panel || !panel.contains(e.target) || masihBisaNaik(e.target, panel)) return;
      geser = { popup: popup, panel: panel, x: e.touches[0].clientX, y: e.touches[0].clientY, dy: 0, waktu: Date.now(), aktif: false };
    }, { passive: true });

    document.addEventListener('touchmove', function (e) {
      if (!geser) return;
      var dx = e.touches[0].clientX - geser.x;
      var dy = e.touches[0].clientY - geser.y;
      if (!geser.aktif) {
        if (dy <= 0 || Math.abs(dx) > dy) {
          if (Math.abs(dx) > 8 || dy < -8) geser = null;   // geser ke atas atau menyamping: bukan swipe down
          return;
        }
        if (e.cancelable) e.preventDefault();              // cegah tarik-untuk-muat-ulang
        if (dy < 8) return;
        geser.aktif = true;
        geser.panel.style.transition = 'none';
      } else if (e.cancelable) {
        e.preventDefault();
      }
      geser.dy = Math.max(0, dy);
      geser.panel.style.transform = 'translateY(' + geser.dy + 'px)';
    }, { passive: false });

    function selesai(e) {
      if (!geser) return;
      var g = geser;
      geser = null;
      if (!g.aktif) return;
      var jauh = g.dy > Math.min(120, g.panel.offsetHeight * 0.3);
      var cepat = g.dy > 40 && g.dy / Math.max(1, Date.now() - g.waktu) > 0.5;
      if (e.type === 'touchcancel' || !(jauh || cepat)) { kembalikan(g.panel); return; }
      g.panel.style.transition = 'transform .18s ease-in';
      g.panel.style.transform = 'translateY(100vh)';
      setTimeout(function () {
        g.popup.classList.add('hidden');
        g.panel.style.transition = g.panel.style.transform = '';
      }, 180);
    }
    document.addEventListener('touchend', selesai);
    document.addEventListener('touchcancel', selesai);
  })();
</script>
@endonce

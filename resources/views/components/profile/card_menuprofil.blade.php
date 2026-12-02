{{-- Dibuat oleh: Anastasia Azzahra Rafif (5026241036) --}}
{{-- Fitur tambahan Profil. Satu baris menu di halaman Profile: ikon kiri, label, panah kanan.
     Dua jenis: link ke halaman lain (href) atau pembuka popup (popup = id popup, lewat data-popup-open).
     danger=true → teks merah dan tanpa panah (dipakai Log Out).
     Baris ditaruh di dalam kartu pembungkus yang punya divide-y, jadi garis pemisah diatur oleh pembungkus.
     <x-card_menuprofil icon="user" label="Account Info" :href="route('profile.akun')" />
     <x-card_menuprofil icon="log-out" label="Log Out" popup="popup-logout" :danger="true" /> --}}
@props(['icon', 'label', 'href' => null, 'popup' => null, 'danger' => false])
@php
$cls = 'flex min-h-[44px] w-full items-center gap-3 px-5 py-3 text-left transition-colors hover:bg-grey-100 '
     .($danger ? 'text-danger-500' : 'text-grey-800');
@endphp

@if($href)
<a href="{{ $href }}" {{ $attributes->class([$cls]) }}>
@else
<button type="button" @if($popup) data-popup-open="{{ $popup }}" @endif {{ $attributes->class([$cls]) }}>
@endif
  <x-icon :name="$icon" :size="20" />
  <span class="flex-1 text-[14px] leading-5 font-semibold">{{ $label }}</span>
  @unless($danger)<x-icon name="chevron-right" :size="20" class="text-grey-500" />@endunless
@if($href)
</a>
@else
</button>
@endif

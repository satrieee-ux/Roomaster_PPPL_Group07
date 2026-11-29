{{-- Dibuat oleh: Satya Azka Aqilla (5026241199) --}}
{{-- UC-02 Melihat Dashboard (Menu Utama) --}}
{{-- Header screen. variant: topbar (back + judul + home, lihat "Notifications") | home (gelap, sapaan + search).
     Home: tinggi 224 = navbar atas 108 + sapaan 28 + gap 12 + search 50 + bawah 26.
     Teks sapaan (urutan prioritas):
       1) prop heading="..." (paling menang)
       2) otomatis dari route yang dibuka, lihat $headings di bawah
       3) default "Welcome Back, {name}!"
     Judul screen maksimal H4 (aturan Text Hierarchy).
     Nama dan avatar otomatis dari mahasiswa_its milik akun yang login (nama, foto_profil),
     kecuali diisi lewat prop name / avatar. Titik hijau "online" dihapus (tidak ada di DDL). --}}
@props([
  'variant' => 'topbar',
  'title' => '',
  'heading' => null,
  'back' => null,
  'homeUrl' => '/home',
  'name' => null,
  'avatar' => null,
  'searchUrl' => '/rooms/search',
  'chatUrl' => '/chat',
  'notifUrl' => '/notifikasi',
])
@php
// Data mahasiswa yang sedang login (null bila belum login)
$mahasiswa = auth()->user()?->mahasiswa;
$name   ??= $mahasiswa ? explode(' ', $mahasiswa->nama)[0] : 'Guest'; // sapaan cukup nama depan
$avatar ??= $mahasiswa?->foto_profil;                                  // path relatif, contoh images/avatar.jpg

// Tambah halaman baru di sini: pola route => teks sapaan.
$headings = [
  'rooms*' => 'Let’s book your room.',
];
if ($heading === null) {
  foreach ($headings as $pattern => $text) {
    if (request()->routeIs($pattern)) { $heading = $text; break; }
  }
}
$heading ??= 'Welcome Back, '.$name.'!';
@endphp
@if($variant === 'home')
  <header {{ $attributes->class(['sticky top-0 z-20 shrink-0 rounded-b-[32px] bg-primary-900 pb-[26px] text-white']) }}>
    <div class="flex h-[108px] items-end justify-between px-2 pb-4">
        <x-avatar :src="$avatar" :name="$name" size="size-8" online class="mx-4 mb-1.5" />
      <div class="flex">
        <a href="{{ url($chatUrl) }}" aria-label="Chat" class="relative flex h-11 w-12 items-center justify-center"><x-icon name="message-square" :size="24" /><x-badge_angka :jumlah="\App\Support\Badge::pesan()" /></a>
        <a href="{{ url($notifUrl) }}" aria-label="Notifikasi" class="relative flex h-11 w-12 items-center justify-center"><x-icon name="bell" :size="24" /><x-badge_angka :jumlah="\App\Support\Badge::notifikasi()" /></a>
      </div>
    </div>
    <div class="px-6">
      <h4 class="text-[24px] leading-7 font-extrabold">{{ $heading }}</h4>
      <a href="{{ url($searchUrl) }}" class="mt-3 flex h-[50px] items-center gap-3 rounded-xl bg-grey-100 p-3 text-[16px] leading-6 font-normal text-grey-500">
        <x-icon name="search" :size="24" /> Search
      </a>
    </div>
  </header>
@else
  <header {{ $attributes->class(['flex h-16 shrink-0 items-center justify-between rounded-b-3xl bg-white px-6 shadow-card']) }}>
    <a href="{{ $back ?? $homeUrl }}" data-back aria-label="Kembali" class="text-grey-900"><x-icon name="arrow-left" :size="24" /></a>
    <h1 class="text-[16px] leading-6 font-semibold text-grey-900">{{ $title }}</h1>
    <a href="{{ $homeUrl }}" aria-label="Beranda" class="text-grey-900"><x-icon name="home" :size="24" /></a>
  </header>
@endif

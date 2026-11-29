{{-- Angka kecil di pojok ikon header. Tidak tampil bila 0. Induk harus "relative". --}}
@props(['jumlah' => 0])
@if($jumlah > 0)
  <span class="absolute right-1.5 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-secondary-500 px-1 text-[10px] leading-[14px] font-semibold text-white">{{ $jumlah > 99 ? '99+' : $jumlah }}</span>
@endif

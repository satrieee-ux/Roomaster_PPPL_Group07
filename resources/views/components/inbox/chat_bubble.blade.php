{{-- Dibuat oleh: Anastasia Azzahra Rafif (5026241036) --}}
{{-- PIC diagram CDR v1.0: Muhammad Satrio Adjie (5026241065); kode dikerjakan oleh nama di atas (Pembagian_Tugas_Roomaster.xlsx) --}}
{{-- UC-15 Mengirim Pesan --}}
{{-- Gelembung chat. Lampiran (gambar atau PDF) tampil di atas teks bila ada. side: in (masuk, abu) | out (keluar, gelap).
     Teks 14/20 dan padding 16 sesuai gambar referensi. Titik hijau online statis (sesuai Figma). --}}
@props(['side' => 'in', 'text' => '', 'time' => '', 'avatar' => null, 'read' => null, 'lampiran' => null])
@php $out = $side === 'out'; @endphp

<div @class(['flex items-end gap-3 px-5', 'flex-row-reverse' => $out])>
  <x-avatar :src="$avatar" size="size-8" online />

  <div @class(['flex min-w-0 flex-col gap-1', 'items-end' => $out, 'items-start' => ! $out])>
    @if($lampiran)
      @if(($lampiran['jenis'] ?? '') === 'gambar')
        <a href="{{ $lampiran['url'] }}" target="_blank" rel="noopener" class="block max-w-[220px] overflow-hidden rounded-2xl border border-grey-200">
          <img src="{{ $lampiran['url'] }}" alt="{{ $lampiran['nama'] }}" loading="lazy" class="block max-h-[220px] w-full object-cover">
        </a>
      @else
        @php $kb = max(1, (int) round(($lampiran['ukuran'] ?? 0) / 1024)); @endphp
        <a href="{{ $lampiran['url'] }}" target="_blank" rel="noopener" @class([
          'flex w-[220px] items-center gap-3 rounded-2xl p-3',
          'bg-grey-200 text-grey-800' => ! $out,
          'bg-primary-900 text-white' => $out,
        ])>
          <x-icon name="file-text" :size="24" class="shrink-0" />
          <span class="flex min-w-0 flex-col">
            <span class="truncate text-[14px] leading-5 font-medium">{{ $lampiran['nama'] }}</span>
            <span class="text-[12px] leading-4 font-normal opacity-70">PDF · {{ $kb >= 1024 ? round($kb / 1024, 1).' MB' : $kb.' KB' }}</span>
          </span>
        </a>
      @endif
    @endif
    @if($text !== '')
    <p @class([
      'max-w-[220px] whitespace-pre-wrap rounded-2xl p-4 text-[14px] leading-5 font-normal break-words',
      'bg-grey-200 text-grey-800' => ! $out,
      'bg-primary-900 text-white' => $out,
    ])>{{ $text }}</p>
    @endif
    <span class="text-[12px] leading-4 font-medium text-grey-800/70">{{ $time }}@if($out && $read !== null) · {{ $read ? 'Read' : 'Sent' }}@endif</span>
  </div>
</div>

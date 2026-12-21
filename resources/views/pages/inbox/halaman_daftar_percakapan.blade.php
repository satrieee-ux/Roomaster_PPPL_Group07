{{-- CATATAN penamaan: Di sequence diagram boundary ini bernama "Halaman_Daftar_Percakapan" (huruf besar), tidak sesuai format snake_case huruf kecil. Nama file diseragamkan menjadi halaman_daftar_percakapan. --}}
{{-- Dibuat oleh: Anastasia Azzahra Rafif (5026241036) --}}
{{-- Lifeline boundary pada sequence diagram: Halaman_Daftar_Percakapan (UC-16) --}}
{{-- UC-16 Melihat Daftar Percakapan --}}
@extends('layouts.app')

@section('content')
<div class="flex min-h-full flex-col bg-grey-50">
  <x-header_topappbar title="Chats" :back="route('home')" />

  <main class="flex flex-1 flex-col gap-8 px-4 pb-5 pt-5">
    <label class="flex h-[50px] items-center gap-3 rounded-xl border border-grey-300 bg-grey-50 px-3">
      <x-icon name="search" :size="20" class="shrink-0 text-grey-500" />
      <input type="search" placeholder="Search conversations..." aria-label="Cari percakapan" data-cari-percakapan
             class="min-w-0 flex-1 bg-transparent text-[16px] leading-6 font-normal text-grey-800 outline-hidden placeholder:text-grey-500">
    </label>

    @foreach($conversations as $c)
      <x-card_conversation :name="$c['name']" :preview="$c['preview']" :time="$c['time']"
                           :unread="$c['unread']" :avatar="$c['avatar'] ?? null" :href="$c['href']"
                           data-percakapan :data-cari="$c['name'].' '.$c['preview']" />
    @endforeach

    <p data-cari-kosong class="hidden text-center text-[14px] leading-5 font-normal text-grey-500" role="status">Tidak ada percakapan yang cocok.</p>

    <div class="flex h-[413px] flex-col items-center justify-center gap-1 rounded-xl border border-dashed border-grey-400 px-4 text-center">
      <x-icon name="messages-square" :size="32" class="text-grey-500" />
      <h3 class="mt-3 text-[16px] leading-6 font-semibold text-grey-800">Start a new conversation?</h3>
      <p class="text-[14px] leading-5 font-normal text-grey-500">Contact administrators for facility requests.</p>
      <x-button type="button" variant="primary" size="medium" class="mt-3" data-popup-open="popup-kontaktu">New Message</x-button>
    </div>
  </main>

  {{-- New Message: pilih PIC TU (satu PIC per ruangan). Chat TU bersifat simulasi, tanpa balasan. --}}
  <x-popup id="popup-kontaktu" :open="false" :sheet="true" title="New Message" message="Choose the administrator of a room.">
    <div class="no-scrollbar flex max-h-[420px] flex-col gap-2 overflow-y-auto">
      @foreach($kontakTu as $tu)
        <a href="{{ route('chat.tu.show', $tu->id) }}" class="flex items-center gap-3 rounded-xl border border-grey-200 bg-white px-4 py-3">
          <x-avatar :src="$tu->foto_profil" :name="$tu->nama" size="size-10" />
          <span class="flex min-w-0 flex-col">
            <span class="truncate text-[14px] leading-5 font-semibold text-grey-800">{{ $tu->nama }}</span>
            <span class="truncate text-[12px] leading-4 font-medium text-grey-500">PIC TU {{ $tu->ruangan->pluck('kode_ruangan')->implode(', ') }}</span>
          </span>
        </a>
      @endforeach
    </div>
    <x-button type="button" variant="outline" size="large" class="mt-4 w-full" data-popup-close>Cancel</x-button>
  </x-popup>
</div>
<script src="{{ asset('js/cari-percakapan.js') }}?v={{ filemtime(public_path('js/cari-percakapan.js')) }}"></script>
@endsection

{{-- Dibuat oleh: Thalia Harnum Fathina (5026241201) (pemilik sesuai tab "Komponen Bersama" Pembagian_Tugas_Roomaster.xlsx) --}}
{{-- UC-04 Memeriksa Informasi & Fasilitas Ruangan --}}
{{-- Diperbaiki oleh: Muhammad Satrio Adjie (5026241065), tombol favorit lewat favoriteAction --}}

{{-- BookBar Room Detail.
     Book Now menuju alur pemesanan.
     Favorit mengikuti tabel ruangan_favorit.
--}}

@props([
    'href' => '#',
    'favorite' => false,
    'favoriteAction' => null,
])

<div {{ $attributes->class([
    'sticky bottom-0 z-30 flex h-[100px] w-full shrink-0 items-start gap-4 rounded-t-[32px] bg-primary-900 px-6 pt-5'
]) }}>

    <x-button
        :href="$href"
        variant="secondary"
        size="medium"
        class="flex-1"
    >
        Book Now
    </x-button>

    @if($favoriteAction)
        {{-- Tombol favorit: POST ke $favoriteAction (toggleFavorite). Tanpa action, tombol dinonaktifkan. --}}
        <form action="{{ $favoriteAction }}" method="POST">
            @csrf

            <button
                type="submit"
                aria-label="{{ $favorite ? 'Hapus dari favorit' : 'Tambah ke favorit' }}"
                aria-pressed="{{ $favorite ? 'true' : 'false' }}"
                class="flex size-10 shrink-0 items-center justify-center rounded-full bg-grey-50 text-primary-500"
            >
                <x-icon name="heart" :size="20" :class="$favorite ? 'fill-current' : ''" />
            </button>
        </form>
    @else
        <button
            type="button"
            disabled
            aria-label="Favorit belum tersedia"
            class="flex size-10 shrink-0 items-center justify-center rounded-full bg-grey-50 text-primary-500 opacity-50"
        >
            <x-icon name="heart" :size="20" :class="$favorite ? 'fill-current' : ''" />
        </button>
    @endif

</div>

{{-- UC-08 Mengisi Form Peminjaman --}}
{{-- Popup "Save as Draft?": muncul saat user menekan Back, X, atau Cancel di halaman pertama booking
     dan sebagian isian sudah terisi (jika masih kosong, user langsung keluar tanpa popup).
     Contoh: <x-popup_simpandraft :discardUrl="route('rooms.detail', $id)" />
     Save as Draft = kirim isian ke route booking.keluar (lihat skrip di booking_form).
     Discard       = keluar tanpa menyimpan (draft lama, bila ada, tetap seperti semula).
     Keep Editing  = tutup popup. --}}
@props(['id' => 'popup-simpandraft', 'open' => false, 'discardUrl' => null])
<x-popup :id="$id" :open="$open" icon="alert-circle" tone="primary" title="Save as Draft?"
         message="You have unsaved details. Save them as a draft so you can continue later?" :stack="true">
  <x-slot:actions>
    <x-button type="button" variant="primary" size="large" class="w-full" data-simpan-draft>Save as Draft</x-button>
    <x-button :href="$discardUrl" variant="outline" size="large" class="w-full">Discard</x-button>
    <x-button type="button" variant="soft" size="large" class="w-full" data-popup-close>Keep Editing</x-button>
  </x-slot:actions>
</x-popup>

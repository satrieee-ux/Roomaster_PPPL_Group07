{{-- Konfirmasi hapus draft peminjaman (tombol hapus pada kartu draft). --}}
@props(['idPeminjaman'])
<x-popup :id="'popup-hapusdraft-'.$idPeminjaman" :open="false" title="Delete Draft?" :stack="true">
  <x-slot:body>Draft dan berkas yang sudah diunggah akan dihapus permanen.</x-slot:body>
  <x-slot:actions>
    <form method="POST" action="{{ route('bookings.draft.destroy', $idPeminjaman) }}" class="w-full">
      @csrf
      @method('DELETE')
      <x-button type="submit" variant="primary" size="large" class="w-full">Delete</x-button>
    </form>
    <x-button type="button" variant="outline" size="large" class="w-full" data-popup-close>Cancel</x-button>
  </x-slot:actions>
</x-popup>

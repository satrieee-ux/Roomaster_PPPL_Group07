{{-- Dibuat oleh: Anastasia Azzahra Rafif (5026241036) --}}
{{-- Fitur tambahan Profil. Popup konfirmasi Log Out. Tersembunyi sampai ada elemen ber-data-popup-open="popup-logout".
     Tombol Log Out mengirim POST ke route logout (AkunController::logout), Cancel menutup popup. --}}
<x-popup id="popup-logout" :open="false" icon="log-out" tone="danger" title="Log out?"
         message="Kamu akan keluar dari akun ini." :stack="true">
  <x-slot:actions>
    <form method="POST" action="{{ route('logout') }}" class="w-full">
      @csrf
      <x-button type="submit" variant="primary" size="large" class="w-full">Log Out</x-button>
    </form>
    <x-button type="button" variant="outline" size="large" class="w-full" data-popup-close>Cancel</x-button>
  </x-slot:actions>
</x-popup>

{{-- Dibuat oleh: Anastasia Azzahra Rafif (5026241036) --}}
{{-- Fitur tambahan Profil. Popup konfirmasi Switch Account. Tersembunyi sampai ada elemen
     ber-data-popup-open="popup-gantiakun". Tombol Switch mengirim POST ke ProfilController::gantiAkun
     (keluar dari akun ini lalu ke halaman login), Cancel menutup popup. --}}
<x-popup id="popup-gantiakun" :open="false" icon="users-round" tone="primary" title="Switch account?"
         message="Kamu akan keluar dari akun ini dan masuk dengan akun lain." :stack="true">
  <x-slot:actions>
    <form method="POST" action="{{ route('profile.ganti') }}" class="w-full">
      @csrf
      <x-button type="submit" variant="primary" size="large" class="w-full">Switch Account</x-button>
    </form>
    <x-button type="button" variant="outline" size="large" class="w-full" data-popup-close>Cancel</x-button>
  </x-slot:actions>
</x-popup>

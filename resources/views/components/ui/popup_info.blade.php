{{-- Popup bersama, dipasang sekali di layouts/app.blade.php.
     popup-demo  : tombol untuk fitur yang belum ada di versi demo.
     popup-terms : Terms and Conditions (teks contoh).
     Buka dari mana saja dengan data-popup-open="popup-demo" atau "popup-terms". --}}
<x-popup id="popup-demo" :open="false" title="Belum Tersedia" message="Fitur ini belum tersedia di versi demo." :stack="true">
  <x-slot:actions>
    <x-button type="button" variant="primary" size="large" class="w-full" data-popup-close>OK</x-button>
  </x-slot:actions>
</x-popup>

<x-popup id="popup-terms" :open="false" title="Terms and Conditions" :stack="true">
  <x-slot:body>
    <div class="max-h-[360px] overflow-y-auto text-left">
      <p class="font-semibold text-grey-800">Teks contoh untuk demo, bukan ketentuan resmi.</p>
      <ol class="mt-2 flex list-decimal flex-col gap-2 pl-5">
        <li>Ruangan dipakai sesuai kegiatan, tanggal, dan jam yang disetujui.</li>
        <li>Pengajuan peminjaman dilengkapi KTM/KTP dan Surat Peminjaman.</li>
        <li>Check-in dibuka 1 jam sebelum sampai 15 menit setelah jadwal mulai. Lewat dari itu, booking dibatalkan.</li>
        <li>Check-out dilakukan setelah ruangan selesai dipakai dan dirapikan.</li>
        <li>Kerusakan fasilitas dilaporkan lewat QReport.</li>
      </ol>
    </div>
  </x-slot:body>
  <x-slot:actions>
    <x-button type="button" variant="primary" size="large" class="w-full" data-popup-close>Close</x-button>
  </x-slot:actions>
</x-popup>

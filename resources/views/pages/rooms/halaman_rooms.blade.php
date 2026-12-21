{{-- CATATAN penamaan: Layar ini punya dua nama boundary di sequence diagram: halaman_rooms (UC-02) dan halaman_dashboard (UC-03, UC-04). Nama file memakai halaman_rooms. --}}
{{-- Dibuat oleh: Satya Azka Aqilla (5026241199) --}}
{{-- Lifeline boundary pada sequence diagram: halaman_rooms (UC-02), halaman_dashboard (UC-03, UC-04) --}}
{{-- UC-02 Melihat Dashboard (Menu Utama) --}}
@extends('layouts.app')

@section('content')
{{-- Tab All. $sering = paling sering dipinjam, $ruangan = semua data_ruangan (RuanganController@index) --}}
<x-rooms_page :active="0">
  <x-room_section title="Frequently Booked" :rooms="$sering" empty="No bookings yet." />
  <x-room_section title="All Rooms" layout="stack" :rooms="$ruangan" />
</x-rooms_page>
@endsection

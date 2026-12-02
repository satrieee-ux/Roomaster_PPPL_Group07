{{-- Dibuat oleh: Anastasia Azzahra Rafif (5026241036) --}}
{{-- Fitur tambahan Profil: halaman Account Info (hanya baca).
     Variabel dari ProfilController::showInfoAkun:
       $akun          = baris profil_pengguna yang login (dipakai: username)
       $mahasiswa     = baris mahasiswa_its (dipakai: nama, nrp, email_its, foto_profil)
       $terakhirLogin = teks waktu login terakhir, "-" bila kosong
       $akunDibuat    = teks waktu akun dibuat, "-" bila kosong --}}
@extends('layouts.app')

@section('content')
@php
// label => isi. Urutan di sini = urutan tampil.
$baris = [
  'Name'            => $mahasiswa->nama,
  'NRP'             => $mahasiswa->nrp,
  'Email ITS'       => $mahasiswa->email_its,
  'Username'        => $akun->username,
  'Status'          => 'Mahasiswa ITS',
  'Last Login'      => $terakhirLogin,
  'Account Created' => $akunDibuat,
];
@endphp
<div class="flex min-h-full flex-col bg-grey-100">
  <x-header_topappbar title="Account Info" :back="route('profile')" :showHome="false" />

  <main class="flex flex-1 flex-col px-6 pb-8 pt-8">
    <div class="flex flex-col items-center text-center">
      <x-avatar :src="$mahasiswa->foto_profil" :name="$mahasiswa->nama" size="size-24" />
      <h2 class="mt-4 text-[24px] leading-7 font-extrabold text-grey-800">{{ $mahasiswa->nama }}</h2>
      <p class="mt-1 text-[14px] leading-5 font-normal text-grey-500">{{ $akun->username }}</p>
    </div>

    <dl class="mt-8 flex flex-col gap-4 rounded-xl border border-grey-300 bg-grey-50 p-5 shadow-card">
      @foreach($baris as $label => $isi)
        <div class="flex flex-col gap-1">
          <dt class="text-[14px] leading-5 font-semibold text-grey-500">{{ $label }}</dt>
          <dd class="break-all text-[16px] leading-6 font-normal text-grey-800">{{ $isi }}</dd>
        </div>
      @endforeach
    </dl>

    <x-button :href="route('profile.edit')" variant="primary" size="large" class="mt-8 w-full">Edit Profile</x-button>
  </main>
</div>
@endsection

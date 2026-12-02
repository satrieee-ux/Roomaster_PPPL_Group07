{{-- Halaman Profile: identitas mahasiswa yang login dan menu (Account Info, Edit Profile, Switch Account, Log Out).
     Foto bawaan: ganti file di public/images/profile/<NRP>.jpg (lihat BACA_SAYA.txt di folder itu).
     Foto hasil unggahan pengguna disimpan di storage/app/public/profil (lewat Edit Profile). --}}
{{-- Diperluas oleh: Anastasia Azzahra Rafif (5026241036), fitur tambahan Profil: menu, Account Info, Edit Profile, Switch Account, popup Log Out --}}
@extends('layouts.app')

@section('content')
<div class="flex min-h-full flex-col bg-grey-100">
  <header class="sticky top-0 z-20 flex h-[112px] shrink-0 items-center justify-center rounded-b-3xl bg-white px-10 pb-3 pt-14 shadow-card">
    <h1 class="text-[16px] leading-6 font-semibold text-grey-800">Profile</h1>
  </header>

  <main class="flex flex-1 flex-col px-6 pb-5 pt-8">
    <div class="flex flex-col items-center text-center">
      <x-avatar :src="$mahasiswa->foto_profil" :name="$mahasiswa->nama" size="size-24" />
      <h2 class="mt-4 text-[24px] leading-7 font-extrabold text-grey-800">{{ $mahasiswa->nama }}</h2>
      <p class="mt-1 text-[14px] leading-5 font-normal text-grey-500">Mahasiswa ITS</p>
    </div>

    <dl class="mt-8 flex flex-col gap-4 rounded-xl border border-grey-300 bg-grey-50 p-5 shadow-card">
      <div class="flex flex-col gap-1">
        <dt class="text-[14px] leading-5 font-semibold text-grey-500">NRP</dt>
        <dd class="text-[16px] leading-6 font-semibold text-grey-800">{{ $mahasiswa->nrp }}</dd>
      </div>
      <div class="flex flex-col gap-1">
        <dt class="text-[14px] leading-5 font-semibold text-grey-500">Email ITS</dt>
        <dd class="break-all text-[16px] leading-6 font-normal text-grey-800">{{ $mahasiswa->email_its }}</dd>
      </div>
    </dl>

    {{-- Menu: dua link ke halaman lain, dua pembuka popup konfirmasi --}}
    <div class="mt-6 flex flex-col divide-y divide-grey-200 overflow-hidden rounded-xl border border-grey-300 bg-grey-50 shadow-card">
      <x-card_menuprofil icon="user" label="Account Info" :href="route('profile.akun')" />
      <x-card_menuprofil icon="pencil" label="Edit Profile" :href="route('profile.edit')" />
      <x-card_menuprofil icon="users-round" label="Switch Account" popup="popup-gantiakun" />
      <x-card_menuprofil icon="log-out" label="Log Out" popup="popup-logout" :danger="true" />
    </div>
  </main>

  <x-component_navbar active="profile" />
</div>

<x-popup_logout />
<x-popup_gantiakun />
@endsection

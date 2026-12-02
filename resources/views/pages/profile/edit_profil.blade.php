{{-- Dibuat oleh: Anastasia Azzahra Rafif (5026241036) --}}
{{-- Fitur tambahan Profil: halaman Edit Profile. Dua form terpisah:
     1) foto, nama, username  → PUT route('profile.update')   (ProfilController::simpanProfil)
     2) ganti password        → PUT route('profile.password') (ProfilController::gantiPassword)
     NRP dan Email ITS hanya ditampilkan (data dari MyITS, tidak bisa diubah).
     Variabel dari ProfilController::showEditProfil: $akun (profil_pengguna), $mahasiswa (mahasiswa_its). --}}
@extends('layouts.app')

@section('content')
<div class="flex min-h-full flex-col bg-grey-100">
  <x-header_topappbar title="Edit Profile" :back="route('profile')" :showHome="false" />

  <main class="flex flex-1 flex-col gap-8 px-6 pb-8 pt-8">

    {{-- ===== Form 1: foto, nama, username ===== --}}
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="flex flex-col gap-5">
      @csrf
      @method('PUT')

      <div class="flex flex-col items-center gap-2">
        <div class="relative">
          <x-avatar data-foto-preview :src="$mahasiswa->foto_profil" :name="$mahasiswa->nama" size="size-24" />
          <button type="button" aria-label="Ubah foto" onclick="document.getElementById('input-foto').click()"
                  class="absolute bottom-0 right-0 flex size-8 items-center justify-center rounded-full border-2 border-white bg-primary-800 text-white">
            <x-icon name="camera-plus" :size="16" />
          </button>
        </div>
        <input id="input-foto" type="file" name="foto" accept="image/png,image/jpeg" class="hidden">
        <p id="foto-hint" class="text-center text-[12px] leading-4 font-normal text-grey-500">JPG atau PNG, maksimal 2 MB.</p>
        @error('foto')
          <p class="text-center text-[12px] leading-4 font-medium text-danger-500">{{ $message }}</p>
        @enderror
      </div>

      <x-form_field label="Nama" name="nama" placeholder="Nama lengkap" :value="old('nama', $mahasiswa->nama)" />
      <x-form_field label="Username" name="username" placeholder="Username" :value="old('username', $akun->username)" />

      {{-- Data dari MyITS: hanya tampil --}}
      <dl class="flex flex-col gap-4 rounded-xl border border-grey-300 bg-grey-50 p-5">
        <div class="flex flex-col gap-1">
          <dt class="text-[14px] leading-5 font-semibold text-grey-500">NRP</dt>
          <dd class="text-[16px] leading-6 font-normal text-grey-800">{{ $mahasiswa->nrp }}</dd>
        </div>
        <div class="flex flex-col gap-1">
          <dt class="text-[14px] leading-5 font-semibold text-grey-500">Email ITS</dt>
          <dd class="break-all text-[16px] leading-6 font-normal text-grey-800">{{ $mahasiswa->email_its }}</dd>
        </div>
        <p class="text-[12px] leading-4 font-normal text-grey-500">NRP dan Email ITS berasal dari MyITS dan tidak bisa diubah.</p>
      </dl>

      <x-button type="submit" variant="primary" size="large" class="w-full">Save Changes</x-button>
    </form>

    {{-- ===== Form 2: ganti password ===== --}}
    <form method="POST" action="{{ route('profile.password') }}" class="flex flex-col gap-5">
      @csrf
      @method('PUT')

      <div>
        <h2 class="text-[16px] leading-6 font-semibold text-grey-800">Change Password</h2>
        <p class="mt-0.5 text-[14px] leading-5 font-normal text-grey-500">Password baru minimal 6 karakter.</p>
      </div>

      <x-form_field label="Password saat ini" name="password_lama" type="password" placeholder="Password saat ini" />
      <x-form_field label="Password baru" name="password" type="password" placeholder="Password baru" />
      <x-form_field label="Ulangi password baru" name="password_confirmation" type="password" placeholder="Ulangi password baru" />

      <x-button type="submit" variant="outline" size="large" class="w-full">Change Password</x-button>
    </form>
  </main>
</div>

<script>
  // Pratinjau foto: setelah memilih file, foto di lingkaran langsung berganti (belum disimpan sampai Save Changes).
  // File yang bukan JPG/PNG atau lebih dari 2 MB ditolak di sini; server tetap memeriksa ulang.
  (function () {
    var input = document.getElementById('input-foto');
    var img = document.querySelector('[data-foto-preview] img');
    var hint = document.getElementById('foto-hint');
    if (!input || !img || !hint) return;
    var teksAwal = hint.textContent;

    input.addEventListener('change', function () {
      var f = input.files && input.files[0];
      if (!f) return;

      if (!/^image\/(jpeg|png)$/.test(f.type) || f.size > 2 * 1024 * 1024) {
        input.value = '';
        hint.textContent = 'Foto harus JPG atau PNG dan maksimal 2 MB.';
        hint.classList.add('text-danger-500');
        return;
      }

      hint.textContent = teksAwal;
      hint.classList.remove('text-danger-500');
      var reader = new FileReader();
      reader.onload = function (e) { img.src = e.target.result; };
      reader.readAsDataURL(f);
    });
  })();
</script>
@endsection

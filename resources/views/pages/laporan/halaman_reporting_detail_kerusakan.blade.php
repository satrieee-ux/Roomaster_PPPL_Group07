{{-- CATATAN penamaan: Di sequence diagram boundary ini bernama "Halaman_Reporting_Detail_Kerusakan" (huruf besar), tidak sesuai format snake_case huruf kecil. Nama file diseragamkan menjadi halaman_reporting_detail_kerusakan. --}}
{{-- Dibuat oleh: Anastasia Azzahra Rafif (5026241036) --}}
{{-- Lifeline boundary pada sequence diagram: Halaman_Reporting_Detail_Kerusakan (UC-18, UC-19) --}}
{{-- UC-19 Melaporkan Informasi Kerusakan Fasilitas --}}
{{-- Diperbaiki oleh: Muhammad Satrio Adjie (5026241065), pesan error per kolom dan penyesuaian gambar referensi --}}
@extends('layouts.app')

@section('content')
<div class="flex min-h-full flex-col bg-grey-100">
  <x-header_topappbar title="Reporting" :back="url('/qreporting')" endIcon="x" :endUrl="url('/qreporting')" popup="popup-reportconfirm" />

  {{-- Form laporan: POST ke report.store (LaporanController@simpanLaporan). Tombol dengan aksi=draft menyimpan draft, --}}
  {{-- aksi=kirim mengirim laporan. id_draft hanya ada saat melanjutkan draft. --}}
  <form id="report-form" action="{{ route('report.store') }}" method="POST" enctype="multipart/form-data" class="flex flex-1 flex-col" novalidate>
    @csrf
    <x-token_kirim />
    <input type="hidden" name="id_ruangan" value="{{ $location['id'] }}">
    @if(!empty($draft))
      <input type="hidden" name="id_draft" value="{{ $draft->id }}">
    @endif

    <main class="flex flex-1 flex-col gap-5 px-6 pb-5 pt-5">
      <div class="flex flex-col gap-1">
        <h2 class="text-[24px] leading-7 font-extrabold text-grey-800">Damage Report</h2>
        <p class="text-[16px] leading-6 font-normal text-grey-600">Please provide details about the issue to help our maintenance team resolve it quickly.</p>
      </div>

      {{-- Room Location --}}
      <div class="flex flex-col gap-2">
        <h3 class="text-[16px] leading-6 font-semibold text-grey-800">Room Location</h3>
        <div class="flex items-center gap-3 rounded-xl border border-grey-300 bg-grey-50 p-4">
          <x-icon name="map-pin" :size="24" class="shrink-0 text-grey-800" />
          <div class="flex min-w-0 flex-1 flex-col">
            <span class="text-[14px] leading-5 font-semibold text-grey-800">{{ $location['room'] }}</span>
            <span class="text-[10px] leading-[14px] font-medium text-grey-600">{{ $location['address'] }}</span>
          </div>
          <a href="{{ url('/qreporting') }}" aria-label="Ubah lokasi" class="shrink-0 text-grey-600"><x-icon name="pencil" :size="24" /></a>
        </div>
      </div>

      {{-- Judul (wajib di DDL) --}}
      <div class="flex flex-col gap-2.5">
        <label for="judul" class="text-[14px] leading-5 font-semibold text-grey-800">Report Title</label>
        <input id="judul" name="judul" type="text" maxlength="150" value="{{ old('judul', $draft->judul ?? '') }}"
          placeholder="e.g. AC leaking in Room 4202"
          class="h-12 w-full rounded-xl border {{ $errors->has('judul') ? 'border-danger-500' : 'border-grey-200' }} bg-grey-50 px-3 text-[14px] leading-5 font-normal text-grey-800 outline-hidden placeholder:text-grey-500">
        <x-form_error name="judul" />
      </div>

      {{-- Categories: SATU pilihan (radio), nilai = ENUM kategori_kerusakan --}}
      @php $picked = old('kategori_kerusakan', $draft->kategori_kerusakan ?? ''); @endphp
      <div class="flex flex-col gap-2.5">
        <h3 class="text-[16px] leading-6 font-semibold text-grey-800">Categories</h3>
        <div class="flex flex-wrap gap-3">
          @foreach($categories as $c)
            <label class="cursor-pointer">
              <input type="radio" name="kategori_kerusakan" value="{{ $c['value'] }}" class="peer sr-only" @checked($picked === $c['value'])>
              <span class="inline-flex h-10 items-center gap-2 rounded-full bg-grey-200 pl-3 pr-4 text-[12px] leading-4 font-medium text-primary-500 peer-checked:bg-primary-800 peer-checked:text-white">
                <x-icon :name="$c['icon']" :size="24" /> {{ $c['label'] }}
              </span>
            </label>
          @endforeach
          <label class="cursor-pointer">
            <input type="radio" name="kategori_kerusakan" value="lainnya" class="peer sr-only" @checked($picked === 'lainnya')>
            <span class="flex size-10 items-center justify-center rounded-full bg-grey-200 text-primary-500 peer-checked:bg-primary-800 peer-checked:text-white" aria-label="Lainnya">
              <x-icon name="ellipsis" :size="24" />
            </span>
          </label>
        </div>
        <x-form_error name="kategori_kerusakan" />
      </div>

      <hr class="border-grey-300">

      {{-- Issue Description (satu kotak saja) --}}
      <div class="flex flex-col gap-2.5">
        <label for="issue" class="text-[14px] leading-5 font-semibold text-grey-800">Issue Description</label>
        <textarea id="issue" name="deskripsi_masalah" placeholder="Briefly describe the issue"
          class="h-[106px] w-full resize-none rounded-xl border {{ $errors->has('deskripsi_masalah') ? 'border-danger-500' : 'border-grey-200' }} bg-grey-50 p-3 text-[14px] leading-5 font-normal text-grey-800 outline-hidden placeholder:text-grey-500">{{ old('deskripsi_masalah', $draft->deskripsi_masalah ?? '') }}</textarea>
        <x-form_error name="deskripsi_masalah" />
      </div>

      {{-- Evidence = unggah bukti (bukti_laporan) --}}
      <div class="flex flex-col gap-4">
        <div class="flex flex-col gap-1">
          <h3 class="text-[16px] leading-6 font-semibold text-grey-800">Evidence</h3>
          <p class="text-[14px] leading-5 font-normal text-grey-600">Upload photos or videos of the damage.</p>
        </div>
        <div class="grid grid-cols-2 gap-4" data-bukti
             data-maks="{{ $batas['jumlah'] }}" data-maks-file="{{ $batas['perFile'] }}" data-maks-total="{{ $batas['total'] }}">
          <label data-bukti-tambah class="flex h-[140px] cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-grey-400 bg-grey-100 text-grey-600">
            <x-icon name="image-plus" :size="24" />
            <span class="text-[14px] leading-5 font-medium">Add Media</span>
            <input id="bukti-input" type="file" name="bukti[]" accept=".jpg,.jpeg,.png,.webp,.mp4,.mov" multiple class="sr-only">
          </label>

          {{-- Bukti yang sudah tersimpan di draft --}}
          @foreach($bukti as $b)
            <div class="relative h-[140px] overflow-hidden rounded-xl border border-grey-300 bg-grey-800" data-bukti-lama="{{ $b['id'] }}" data-ukuran="{{ $b['ukuran'] }}">
              @if($b['jenis'] === 'video')
                <video src="{{ $b['url'] }}" controls playsinline preload="metadata" class="size-full object-cover"></video>
              @else
                <img src="{{ $b['url'] }}" alt="{{ $b['nama'] }}" class="size-full object-cover">
              @endif
              <button type="button" data-bukti-hapus aria-label="Hapus {{ $b['nama'] }}"
                      class="absolute right-2 top-2 flex size-7 items-center justify-center rounded-full bg-white text-grey-800 shadow-card">
                <x-icon name="x" :size="16" />
              </button>
            </div>
          @endforeach

          {{-- Kotak kosong, tampil selama belum ada bukti --}}
          <div data-bukti-kosong @class(['flex h-[140px] items-center justify-center rounded-xl border border-grey-800 bg-white text-grey-400', 'hidden' => count($bukti)])>
            <x-icon name="mountain" :size="32" />
          </div>
        </div>

        {{-- Cetakan tombol hapus untuk preview file baru --}}
        <template data-bukti-cetakan>
          <button type="button" data-bukti-hapus class="absolute right-2 top-2 flex size-7 items-center justify-center rounded-full bg-white text-grey-800 shadow-card">
            <x-icon name="x" :size="16" />
          </button>
        </template>

        <p data-bukti-pesan class="hidden text-[12px] leading-4 font-medium text-danger-500" role="alert"></p>
        <x-form_error name="bukti" />
        <x-form_error name="bukti.*" />
      </div>
      <p data-form-pesan class="hidden rounded-xl bg-danger-50 px-4 py-3 text-[14px] leading-5 font-medium text-danger-500" role="alert"></p>
    </main>

    {{-- Cancel -> popup "Save as Draft?" | Send -> popup "Kirim Laporan?" --}}
    <x-component_reportbar />
  </form>

  <x-popup_reportconfirm form-id="report-form" :noUrl="url('/qreporting')" />

  <x-popup id="popup-reportsend" :open="false" title="Kirim Laporan?" :stack="true">
    <x-slot:body>Laporan kerusakan akan dikirim ke admin dan tidak dapat diubah setelah dikirim.</x-slot:body>
    <x-slot:actions>
      <x-button type="submit" form="report-form" name="aksi" value="kirim" variant="primary" size="large" class="w-full">Submit</x-button>
      <x-button type="button" variant="outline" size="large" class="w-full" data-popup-close>Back</x-button>
    </x-slot:actions>
  </x-popup>
</div>

<script src="{{ asset('js/bukti.js') }}?v={{ filemtime(public_path('js/bukti.js')) }}"></script>
@endsection

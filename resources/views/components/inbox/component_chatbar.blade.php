{{-- Dibuat oleh: Anastasia Azzahra Rafif (5026241036) --}}
{{-- PIC diagram CDR v1.0: Muhammad Satrio Adjie (5026241065); kode dikerjakan oleh nama di atas (Pembagian_Tugas_Roomaster.xlsx) --}}
{{-- UC-15 Mengirim Pesan --}}
{{-- ChatBar: bar pengetik sticky bawah. Tombol klip (kiri) melampirkan satu file: gambar JPG/PNG/WEBP atau PDF,
     maksimal 5 MB. Input bernama isi_pesan = kolom pesan.isi_pesan, input file bernama lampiran.
     Pesan boleh berisi teks, lampiran, atau keduanya. --}}
@props(['action' => '#', 'placeholder' => 'Type a message...'])

<div class="w-full shrink-0">
  {{-- Pratinjau lampiran terpilih (tersembunyi sampai ada file) --}}
  <div data-lampiran-chip class="hidden items-center gap-3 bg-grey-50 px-6 py-2">
    <x-icon name="file" :size="20" class="shrink-0 text-grey-600" />
    <span data-lampiran-nama class="min-w-0 flex-1 truncate text-[14px] leading-5 font-medium text-grey-800"></span>
    <span data-lampiran-info class="shrink-0 text-[12px] leading-4 font-normal text-grey-500"></span>
    <button type="button" data-lampiran-hapus aria-label="Hapus lampiran" class="flex size-6 shrink-0 items-center justify-center text-grey-600">
      <x-icon name="x" :size="20" />
    </button>
  </div>

  {{-- Kirim pesan: POST ke $action (PesanController@addMessage / addMessageTu). --}}
  <form action="{{ $action }}" method="POST" enctype="multipart/form-data"
        {{ $attributes->class(['flex h-[100px] w-full shrink-0 items-start gap-3 rounded-t-[32px] bg-primary-900 px-6 pt-5']) }}>
    @csrf
    <x-token_kirim />
    <input type="file" name="lampiran" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" class="hidden" data-lampiran-input>
    <button type="button" aria-label="Lampirkan file" data-lampiran-buka
            class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white/15 text-white">
      <x-icon name="paperclip" :size="22" />
    </button>
    {{-- Enter = kirim, Shift+Enter = baris baru. Di layar sentuh, Enter = baris baru. Tinggi mengikuti isi (maks 3 baris). --}}
    <label class="flex min-h-10 min-w-0 flex-1 items-center rounded-[20px] bg-grey-200 px-4 py-2.5">
      <textarea name="isi_pesan" rows="1" placeholder="{{ $placeholder }}" autocomplete="off" maxlength="1000" data-chat-input
                class="no-scrollbar block max-h-[60px] w-full resize-none bg-transparent text-[14px] leading-5 font-normal text-grey-800 outline-none placeholder:text-grey-400"></textarea>
    </label>
    <button type="submit" aria-label="Kirim"
            class="flex h-10 w-12 shrink-0 items-center justify-center rounded-full bg-secondary-500 text-white">
      <x-icon name="send" :size="24" />
    </button>
  </form>
</div>

@once
<script>
  (function () {
    var BATAS = 5 * 1024 * 1024;
    var JENIS = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

    function atur(t) { t.style.height = 'auto'; t.style.height = Math.min(t.scrollHeight, 60) + 'px'; }
    function adaFile(f) { var i = f.querySelector('[data-lampiran-input]'); return !!(i && i.files && i.files.length); }
    function ukuran(b) { return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }

    function tampilChip(bar, file, galat) {
      var chip = bar.querySelector('[data-lampiran-chip]');
      if (!file) { chip.classList.add('hidden'); chip.classList.remove('flex'); return; }
      chip.querySelector('[data-lampiran-nama]').textContent = file.name;
      var info = chip.querySelector('[data-lampiran-info]');
      info.textContent = galat || ukuran(file.size);
      info.classList.toggle('text-danger-500', !!galat);
      chip.classList.remove('hidden'); chip.classList.add('flex');
    }

    document.addEventListener('input', function (e) {
      if (e.target.matches('[data-chat-input]')) atur(e.target);
    });

    document.addEventListener('click', function (e) {
      var buka = e.target.closest && e.target.closest('[data-lampiran-buka]');
      if (buka) { buka.closest('form').querySelector('[data-lampiran-input]').click(); return; }
      var hapus = e.target.closest && e.target.closest('[data-lampiran-hapus]');
      if (hapus) {
        var wadah = hapus.closest('div.w-full');
        var input = wadah.querySelector('[data-lampiran-input]');
        input.value = '';
        tampilChip(wadah, null);
      }
    });

    document.addEventListener('change', function (e) {
      var input = e.target;
      if (!input.matches || !input.matches('[data-lampiran-input]')) return;
      var wadah = input.closest('div.w-full');
      var file = input.files && input.files[0];
      if (!file) { tampilChip(wadah, null); return; }
      // Cek di sisi browser supaya user langsung tahu; server tetap memvalidasi ulang.
      if (JENIS.indexOf(file.type) === -1) { input.value = ''; tampilChip(wadah, file, 'Hanya JPG, PNG, WEBP, atau PDF'); return; }
      if (file.size > BATAS) { input.value = ''; tampilChip(wadah, file, 'Maksimal 5 MB'); return; }
      tampilChip(wadah, file);
    });

    document.addEventListener('keydown', function (e) {
      var t = e.target;
      if (!t.matches || !t.matches('[data-chat-input]')) return;
      if (e.key !== 'Enter' || e.shiftKey || e.isComposing || window.matchMedia('(pointer: coarse)').matches) return;
      e.preventDefault();
      if (t.value.trim() || adaFile(t.form)) t.form.requestSubmit();
    });
  })();
</script>
@endonce

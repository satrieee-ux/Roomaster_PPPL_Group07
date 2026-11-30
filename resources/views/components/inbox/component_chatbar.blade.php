{{-- Dibuat oleh: Anastasia Azzahra Rafif (5026241036) --}}
{{-- UC-15 Mengirim Pesan --}}
{{-- ChatBar: bar pengetik sticky bawah. Tanpa ikon klip (guide 5.7).
     Input bernama isi_pesan = kolom pesan.isi_pesan. --}}
@props(['action' => '#', 'placeholder' => 'Type a message...'])

{{-- Teks boleh melebihi batas; saat dikirim ditolak di sini (tanpa memuat ulang, jadi ketikan tidak hilang).
     Server tetap memeriksa ulang di PesanController. --}}
<p data-chat-pesan role="alert" class="hidden bg-grey-50 px-6 py-1 text-[12px] leading-4 font-medium text-danger-500">Pesan maksimal 1000 karakter.</p>

{{-- Kirim pesan: POST ke $action (PesanController@addMessage). Isinya diambil dari input isi_pesan. --}}
<form action="{{ $action }}" method="POST"
      {{ $attributes->class(['flex h-[100px] w-full shrink-0 items-start gap-4 rounded-t-[32px] bg-primary-900 px-6 pt-5']) }}>
  @csrf
  <x-token_kirim />
  {{-- Enter = kirim, Shift+Enter = baris baru. Di layar sentuh, Enter = baris baru. Tinggi mengikuti isi (maks 3 baris). --}}
  <label class="flex min-h-10 min-w-0 flex-1 items-center rounded-[20px] bg-grey-200 px-4 py-2.5">
    <textarea name="isi_pesan" rows="1" placeholder="{{ $placeholder }}" autocomplete="off" required data-chat-input data-batas="1000"
              class="no-scrollbar block max-h-[60px] w-full resize-none bg-transparent text-[14px] leading-5 font-normal text-grey-800 outline-none placeholder:text-grey-400">{{ is_string(old('isi_pesan')) ? old('isi_pesan') : '' }}</textarea>
  </label>
  <button type="submit" aria-label="Kirim"
          class="flex h-10 w-14 shrink-0 items-center justify-center rounded-full bg-secondary-500 text-white">
    <x-icon name="send" :size="24" />
  </button>
</form>

@once
<script>
  (function () {
    function atur(t) { t.style.height = 'auto'; t.style.height = Math.min(t.scrollHeight, 60) + 'px'; }
    // Hitung per karakter seperti server (emoji = 1), spasi di ujung tidak dihitung.
    function kelebihan(t) { return Array.from(t.value.trim()).length > +t.dataset.batas; }
    function peringatan(t, tampil) {
      var p = t.form.previousElementSibling;
      if (p && p.hasAttribute('data-chat-pesan')) p.classList.toggle('hidden', !tampil);
    }
    document.addEventListener('input', function (e) {
      if (!e.target.matches('[data-chat-input]')) return;
      atur(e.target);
      if (!kelebihan(e.target)) peringatan(e.target, false);
    });
    document.addEventListener('submit', function (e) {
      var t = e.target.querySelector('[data-chat-input]');
      if (!t || !kelebihan(t)) return;
      e.preventDefault();
      peringatan(t, true);
    });
    document.querySelectorAll('[data-chat-input]').forEach(atur);   // isian yang dikembalikan server
    document.addEventListener('keydown', function (e) {
      var t = e.target;
      if (!t.matches || !t.matches('[data-chat-input]')) return;
      if (e.key !== 'Enter' || e.shiftKey || e.isComposing || window.matchMedia('(pointer: coarse)').matches) return;
      e.preventDefault();
      if (t.value.trim()) t.form.requestSubmit();
    });
  })();
</script>
@endonce

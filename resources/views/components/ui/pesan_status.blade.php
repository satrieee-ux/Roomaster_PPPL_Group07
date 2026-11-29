{{-- Pesan sukses dari redirect()->with('status', ...). Dipasang sekali di layouts/app.blade.php.
     Menempel di bawah header, lalu hilang sendiri setelah 4 detik atau saat diketuk. --}}
@if(session('status'))
<div class="pointer-events-none sticky top-0 z-40 h-0" data-pesan-status>
  <button type="button" role="status" onclick="this.parentElement.remove()"
          class="pointer-events-auto absolute inset-x-6 top-[72px] flex items-center gap-2 rounded-xl bg-grey-800 px-4 py-3 text-left text-[14px] leading-5 font-medium text-white shadow-card">
    <x-icon name="check-circle" :size="20" class="shrink-0" />
    <span>{{ session('status') }}</span>
  </button>
</div>
<script>
  setTimeout(function () {
    var p = document.querySelector('[data-pesan-status]');
    if (p) p.remove();
  }, 4000);
</script>
@endif

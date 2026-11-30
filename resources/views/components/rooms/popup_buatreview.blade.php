{{-- Dibuat oleh: Thalia Harnum Fathina (5026241201) --}}
{{-- UC-14 Memberikan Review & Rating; juga dipakai di UC-06, UC-13 --}}
{{-- Diperbaiki oleh: Muhammad Satrio Adjie (5026241065), tambah submitUrl untuk form review --}}

{{-- Popup UC-14: memberikan rating dan komentar.
     submitUrl harus merupakan endpoint POST ulasan yang valid.
--}}

@props([
    'id' => 'popup-buatreview',
    'open' => false,
    'submitUrl' => null,
])

@php $open = $open || $errors->hasAny(['rating', 'komentar']); @endphp {{-- buka lagi bila ada error --}}
<x-popup :id="$id" :open="$open" title="Rate & Review">

    <x-slot:body>
        Keep your messages short, but make sure they cover everything you need to say.
    </x-slot:body>

    {{-- Form review: POST ke $submitUrl (UlasanController@addReview). Field: rating (1-5) dan komentar. --}}
    <form
        action="{{ $submitUrl ?? '#' }}"
        method="POST"
    >
        @csrf

        <div class="flex justify-center gap-1.5" data-rating>
            @for($i = 1; $i <= 5; $i++)
                <button
                    type="button"
                    data-star="{{ $i }}"
                    aria-label="{{ $i }} bintang"
                    class="text-grey-400"
                >
                    <x-icon
                        name="star"
                        :size="36"
                        class="fill-current"
                    />
                </button>
            @endfor
        </div>

        <input
            type="hidden"
            name="rating"
            value="{{ old('rating', 0) }}"
        >
        <x-form_error name="rating" class="mt-2 text-center" />

        <textarea
            name="komentar"
            rows="8"
            data-batas="1000"
            placeholder="Fill your review here..."
            class="mt-5 h-[222px] w-full resize-hidden rounded-xl border border-grey-200 bg-white p-3 text-[14px] leading-5 text-grey-800 outline-none placeholder:text-grey-400 {{ $errors->has('komentar') ? 'border-danger-500!' : '' }}"
        >{{ old('komentar') }}</textarea>

        <x-form_error name="komentar" class="mt-1" />
        <p data-komentar-pesan role="alert" class="mt-1 hidden text-[12px] leading-4 font-medium text-danger-500">Komentar maksimal 1000 karakter.</p>

        <div class="mt-6 flex gap-4">

            <x-button
                type="button"
                variant="outline"
                size="large"
                class="flex-1"
                data-popup-close
            >
                Cancel
            </x-button>

            <x-button
                type="submit"
                :variant="$submitUrl ? 'primary' : 'disabled'"
                size="large"
                class="flex-1"
            >
                Post
            </x-button>

        </div>

    </form>
</x-popup>

<script>
// Rating bintang: klik bintang ke-N mengisi input rating dengan N,
// bintang 1..N diberi warna aktif dan sisanya abu-abu.
document.querySelectorAll('#{{ $id }} [data-rating]').forEach(function (box) {
    var input = box.parentElement.querySelector('input[name="rating"]');

    function warnai(selectedRating) {
        box.querySelectorAll('[data-star]').forEach(function (star) {
            var active = Number(star.dataset.star) <= selectedRating;

            star.classList.toggle('text-secondary-300', active);
            star.classList.toggle('text-grey-400', !active);
        });
    }

    box.addEventListener('click', function (event) {
        var button = event.target.closest('[data-star]');
        if (!button) return;

        input.value = Number(button.dataset.star);
        warnai(Number(button.dataset.star));
    });

    warnai(Number(input.value));   // pulihkan pilihan setelah validasi gagal

    // Komentar boleh melebihi batas saat diketik, tetapi ditolak saat dikirim.
    var form = box.parentElement;
    var komentar = form.querySelector('textarea[name="komentar"]');
    var pesan = form.querySelector('[data-komentar-pesan]');

    function kelebihan() { return Array.from(komentar.value.trim()).length > Number(komentar.dataset.batas); }

    komentar.addEventListener('input', function () {
        if (!kelebihan()) pesan.classList.add('hidden');
    });
    form.addEventListener('submit', function (event) {
        if (!kelebihan()) return;
        event.preventDefault();
        pesan.classList.remove('hidden');
    });

    // Kosongkan isian setiap popup ditutup, dengan cara apa pun (Cancel, latar gelap, atau geser).
    var popup = box.closest('[data-popup]');
    var tadinyaTerbuka = !popup.classList.contains('hidden');

    new MutationObserver(function () {
        var terbuka = !popup.classList.contains('hidden');

        if (tadinyaTerbuka && !terbuka) {
            input.value = 0;
            warnai(0);
            komentar.value = '';
            komentar.classList.remove('border-danger-500!');
            form.querySelectorAll('p.text-danger-500').forEach(function (p) { p.classList.add('hidden'); });
        }

        tadinyaTerbuka = terbuka;
    }).observe(popup, { attributes: true, attributeFilter: ['class'] });
});
</script>

// Search conversations: saring kartu percakapan menurut nama dan pesan terakhir.
(function () {
  'use strict';
  var kolom = document.querySelector('[data-cari-percakapan]');
  if (!kolom) return;
  var kosong = document.querySelector('[data-cari-kosong]');

  function saring() {
    var kata = kolom.value.trim().toLowerCase();
    var kartu = document.querySelectorAll('[data-percakapan]');
    var cocok = 0;
    kartu.forEach(function (k) {
      var tampil = (k.dataset.cari || '').toLowerCase().indexOf(kata) !== -1;
      k.classList.toggle('hidden', !tampil);
      if (tampil) cocok++;
    });
    kosong.classList.toggle('hidden', !kata || cocok > 0);
  }

  kolom.addEventListener('input', saring);
  window.addEventListener('pageshow', saring);   // isi kolom bisa dipulihkan saat kembali
})();

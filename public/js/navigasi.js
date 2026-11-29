// Tombol Back Roomaster: kembali ke halaman yang terakhir dibuka.
//  * Riwayat halaman disimpan di sessionStorage (per tab browser).
//  * Pindah tab dalam satu layar (About/Reviews, filter daftar) tidak dihitung halaman baru.
//  * Halaman yang sama dimuat ulang (kirim pesan, error validasi) tidak dihitung.
//  * Tanpa riwayat, tombol memakai href-nya sebagai cadangan.
(function (global) {
  'use strict';

  var KUNCI = 'roomaster.riwayat';

  // Satu "layar" = satu kunci.
  function kunciLayar(path) {
    return path
      .replace(/^(\/rooms\/\d+)\/reviews$/, '$1')
      .replace(/^\/bookings\/(approved|pending|active)$/, '/bookings')
      .replace(/\/+$/, '') || '/';
  }

  // Beranda dan halaman sukses memulai riwayat baru (alur sebelumnya sudah selesai).
  function mulaiUlang(path) {
    return path === '/home' || /\/berhasil$/.test(path) || /^\/qreporting\/submitted\//.test(path);
  }

  // Hitung riwayat baru setelah halaman dibuka.
  function catat(riwayat, path, url) {
    var k = kunciLayar(path);
    if (mulaiUlang(path)) {
      return k === '/home' ? [{ k: k, u: url }] : [{ k: '/home', u: '/home' }, { k: k, u: url }];
    }
    for (var i = riwayat.length - 1; i >= 0; i--) {
      if (riwayat[i].k === k) {            // layar ini sudah ada: mundur ke sana
        return riwayat.slice(0, i).concat([{ k: k, u: url }]);
      }
    }
    return riwayat.concat([{ k: k, u: url }]).slice(-30);
  }

  // URL tujuan tombol Back, atau null bila tidak ada halaman sebelumnya.
  function sebelumnya(riwayat, path) {
    var k = kunciLayar(path);
    for (var i = riwayat.length - 1; i >= 0; i--) {
      if (riwayat[i].k !== k) return riwayat[i].u;
    }
    return null;
  }

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = { catat: catat, sebelumnya: sebelumnya, kunciLayar: kunciLayar };
    return;
  }

  function baca() {
    try { return JSON.parse(global.sessionStorage.getItem(KUNCI)) || []; } catch (e) { return []; }
  }
  function simpan(r) {
    try { global.sessionStorage.setItem(KUNCI, JSON.stringify(r)); } catch (e) { /* abaikan */ }
  }

  // Form hanya terkirim sekali walaupun tombolnya diklik berkali-kali (SR-03).
  // Dipasang di window supaya berjalan setelah validasi milik form.
  global.addEventListener('submit', function (e) {
    var f = e.target;
    if (e.defaultPrevented) return;
    if (f.dataset.terkirim) { e.preventDefault(); return; }
    f.dataset.terkirim = '1';
    if (e.submitter) e.submitter.classList.add('opacity-60');
  });

  global.addEventListener('pageshow', function () {
    // Kembali dari cache browser: form boleh dikirim lagi.
    document.querySelectorAll('form[data-terkirim]').forEach(function (f) { delete f.dataset.terkirim; });
    document.querySelectorAll('button.opacity-60').forEach(function (b) { b.classList.remove('opacity-60'); });

    var l = global.location;
    // Halaman login/daftar: buang riwayat akun sebelumnya.
    if (l.pathname === '/' || l.pathname === '/login' || l.pathname === '/signup') { simpan([]); return; }
    simpan(catat(baca(), l.pathname, l.pathname + l.search));
  });

  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[data-back]');
    if (!a || e.defaultPrevented) return;
    var tujuan = sebelumnya(baca(), global.location.pathname);
    if (!tujuan) return;                   // pakai href cadangan
    e.preventDefault();
    global.location.assign(tujuan);
  });
})(typeof window !== 'undefined' ? window : this);

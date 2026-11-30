// Evidence pada form laporan: pilih beberapa file (bisa bertahap), preview tiap file, hapus per file.
(function () {
  'use strict';
  var grid = document.querySelector('[data-bukti]');
  var input = document.getElementById('bukti-input');
  var form = document.getElementById('report-form');
  if (!grid || !input || !form) return;

  var kosong = grid.querySelector('[data-bukti-kosong]');
  var tambah = grid.querySelector('[data-bukti-tambah]');
  var pesan = form.querySelector('[data-bukti-pesan]');
  var pesanForm = form.querySelector('[data-form-pesan]');
  var cetakan = form.querySelector('[data-bukti-cetakan]');
  var maks = +grid.dataset.maks, maksFile = +grid.dataset.maksFile, maksTotal = +grid.dataset.maksTotal;
  var baru = [];   // { file, kotak, url }

  function mb(byte) { return (Math.floor(byte / 104857.6) / 10) + ' MB'; }
  function jumlahLama() { return grid.querySelectorAll('[data-bukti-lama]').length; }

  function tampilkanPesan(daftar) {
    pesan.textContent = daftar.join(' ');
    pesan.classList.toggle('hidden', !daftar.length);
  }

  // Samakan isi <input type=file> dengan daftar file yang sedang ditampilkan.
  function sinkron() {
    var dt = new DataTransfer();
    baru.forEach(function (b) { dt.items.add(b.file); });
    input.files = dt.files;
    var n = baru.length + jumlahLama();
    kosong.classList.toggle('hidden', n > 0);
    tambah.classList.toggle('opacity-50', n >= maks);
  }

  function buatKotak(file, url) {
    var kotak = document.createElement('div');
    kotak.className = 'relative h-[140px] overflow-hidden rounded-xl border border-grey-300 bg-grey-800';
    var video = /^video\//.test(file.type) || /\.(mp4|mov)$/i.test(file.name);
    var media = document.createElement(video ? 'video' : 'img');
    media.src = url;
    media.className = 'size-full object-cover';
    if (video) { media.controls = true; media.preload = 'metadata'; media.setAttribute('playsinline', ''); }
    else { media.alt = file.name; }
    kotak.appendChild(media);
    var hapus = cetakan.content.firstElementChild.cloneNode(true);
    hapus.setAttribute('aria-label', 'Hapus ' + file.name);
    kotak.appendChild(hapus);
    return kotak;
  }

  input.addEventListener('change', function () {
    var dipilih = Array.prototype.slice.call(input.files);
    var tolak = [];
    var total = baru.reduce(function (t, b) { return t + b.file.size; }, 0);

    dipilih.forEach(function (file) {
      var sudahAda = baru.some(function (b) {
        return b.file.name === file.name && b.file.size === file.size && b.file.lastModified === file.lastModified;
      });
      if (sudahAda) return;
      if (!/\.(jpe?g|png|webp|mp4|mov)$/i.test(file.name)) { tolak.push(file.name + ': format tidak didukung.'); return; }
      if (file.size > maksFile) { tolak.push(file.name + ': melebihi ' + mb(maksFile) + ' per file.'); return; }
      if (baru.length + jumlahLama() >= maks) { tolak.push('Maksimal ' + maks + ' file bukti.'); return; }
      if (maksTotal && total + file.size > maksTotal) {
        tolak.push(file.name + ': total unggahan sekali kirim maksimal ' + mb(maksTotal) + '. Simpan draft dulu, lalu tambah lagi.');
        return;
      }
      total += file.size;
      var url = URL.createObjectURL(file);
      var kotak = buatKotak(file, url);
      grid.insertBefore(kotak, kosong);
      baru.push({ file: file, kotak: kotak, url: url });
    });

    sinkron();
    tampilkanPesan(tolak.filter(function (t, i) { return tolak.indexOf(t) === i; }));
  });

  grid.addEventListener('click', function (e) {
    var tombol = e.target.closest('[data-bukti-hapus]');
    if (!tombol) return;
    var kotak = tombol.parentElement;
    if (kotak.dataset.buktiLama) {          // file di server: dihapus saat form disimpan
      var h = document.createElement('input');
      h.type = 'hidden'; h.name = 'hapus_bukti[]'; h.value = kotak.dataset.buktiLama;
      form.appendChild(h);
    } else {
      baru = baru.filter(function (b) {
        if (b.kotak !== kotak) return true;
        URL.revokeObjectURL(b.url);
        return false;
      });
    }
    kotak.remove();
    sinkron();
    tampilkanPesan([]);
  });

  function tahan(e, teks) {
    e.preventDefault();
    ['popup-reportsend', 'popup-reportconfirm'].forEach(function (id) {
      var popup = document.getElementById(id);
      if (popup) popup.classList.add('hidden');
    });
    pesanForm.textContent = teks;
    pesanForm.classList.remove('hidden');
    pesanForm.scrollIntoView({ block: 'center', behavior: 'smooth' });
  }

  // Cek isian sebelum mengirim, supaya file yang sudah dipilih tidak hilang karena halaman dimuat ulang.
  form.addEventListener('submit', function (e) {
    // Batas panjang berlaku untuk kirim maupun simpan draft (dihitung per karakter, seperti server).
    var panjang = Array.prototype.filter.call(form.querySelectorAll('[data-batas]'), function (el) {
      return Array.from(el.value.trim()).length > +el.dataset.batas;
    });
    if (panjang.length) {
      tahan(e, panjang.map(function (el) { return el.dataset.batasPesan; }).join(' '));
      return;
    }

    var aksi = e.submitter && e.submitter.value;
    if (aksi !== 'kirim') return;
    var kurang = [];
    if (!form.elements.judul.value.trim()) kurang.push('judul');
    if (!form.querySelector('input[name=kategori_kerusakan]:checked')) kurang.push('kategori');
    if (!form.elements.deskripsi_masalah.value.trim()) kurang.push('deskripsi');
    if (kurang.length) tahan(e, 'Lengkapi dulu: ' + kurang.join(', ') + '.');
  });
})();

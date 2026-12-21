<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\PesanController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\UlasanController;

// =====================================================================
// ===== Satya: UC-01 s.d. UC-04 (Login, Menu Utama, Rooms, Search, Room Detail)
// Nama route dan method mengikuti README sequence diagram (bagian 4. Registry).
// Method bertanda [tambahan] tidak ada di sequence diagram, tapi dibutuhkan aplikasi.
// =====================================================================

// ---------- AkunController (bisa dibuka tanpa login) ----------
Route::get('/', [AkunController::class, 'splash'])->name('splash');                        // [tambahan] halaman intro

Route::get('/signup', [AkunController::class, 'showSignup'])->name('signup');
Route::post('/signup', [AkunController::class, 'register'])->middleware('throttle:daftar');

// UC-01 1.1: showLogin() -> 1.1.1: showLogin()
Route::get('/login', [AkunController::class, 'showLogin'])->name('login');
Route::post('/login', [AkunController::class, 'login']);                                   // [tambahan] login testing username

// Simulasi MyITS SSO: pilih akun -> email -> password -> callback
// UC-01 2.1: redirect toMyITS() -> 2.1.1: redirect toMyITS()
Route::get('/auth/myits', [AkunController::class, 'redirectToMyITS'])->name('myits');
// UC-01 3.1: Buka halaman akun student (antar-boundary; route ditambah agar view bisa dimuat)
Route::get('/auth/myits/email', [AkunController::class, 'showEmailITS'])->name('myits.email');          // [tambahan] halaman MyITS
// UC-01 6.1: Buka Halaman password (antar-boundary; route ditambah agar email dicek dulu)
Route::get('/auth/myits/password', [AkunController::class, 'showPasswordITS'])->name('myits.password'); // [tambahan] halaman MyITS
// UC-01 9.1: handleMyITSCallback() -> 9.1.1: handleMyITSCallback()
Route::post('/auth/myits/callback', [AkunController::class, 'handleMyITSCallback'])->middleware('throttle:myits')->name('myits.callback');

Route::post('/logout', [AkunController::class, 'logout'])->name('logout');               // [tambahan]

// ---------- Halaman yang wajib login ----------
Route::middleware('auth')->group(function () {

    // Menu utama
    // UC-01 9.1.1.6.1: showHome() -> 9.1.1.6.1.1: Tampilkan halaman menu utama
    Route::get('/home', [AkunController::class, 'showHome'])->name('home');
    Route::redirect('/menu-utama', '/home');   // alamat lama, tetap jalan untuk link anggota lain

    // RuanganController: dashboard Rooms. Route literal ditulis SEBELUM /rooms/{id}.
    // UC-02 1.1: index() -> 1.1.1: index()
    Route::get('/rooms', [RuanganController::class, 'index'])->name('rooms');
    // UC-02 2.1: filterBySkpb() -> 2.1.1: filterBySkpb()
    Route::get('/rooms/skpb', [RuanganController::class, 'filterBySkpb'])->name('rooms.skpb');
    // UC-02 4.1: filterByDepartemen() -> 4.1.1: filterByDepartemen()
    Route::get('/rooms/departemen', [RuanganController::class, 'filterByDepartemen'])->name('rooms.departemen');
    // UC-02 6.1: filterByFavorites() -> 6.1.1: filterByFavorites()
    Route::get('/rooms/favorites', [RuanganController::class, 'filterByFavorites'])->name('rooms.favorites');

    // RuanganController: pencarian
    // UC-03 1.1: showSearch() -> 1.1.1: showSearch()
    Route::get('/rooms/search', [RuanganController::class, 'showSearch'])->name('rooms.search');
    // UC-03 3.1: searchByName() -> 3.1.1: searchByName()
    Route::get('/rooms/search/name', [RuanganController::class, 'searchByName'])->name('rooms.search.name');
    // UC-03 6.1: searchByFilter() -> 6.1.1: searchByFilter()
    Route::get('/rooms/search/filter', [RuanganController::class, 'searchByFilter'])->name('rooms.search.filter');
    // UC-03 11.1: searchByDate() -> 11.1.1: searchByDate()
    Route::get('/rooms/search/date', [RuanganController::class, 'searchByDate'])->name('rooms.search.date');

    // RuanganController: detail ruangan, ulasan (screen Thalia), tombol hati
    // UC-04 1.1 / 2.1: showDetail() -> 2.1.1: showDetail()
    Route::get('/rooms/{id}', [RuanganController::class, 'showDetail'])->whereNumber('id')->name('rooms.detail');
    // UC-05 1.1: bukaReviews(idRuangan) -> 1.1.1: reviews(idRuangan)
    Route::get('/rooms/{id}/reviews', [RuanganController::class, 'reviews'])->whereNumber('id')->name('rooms.reviews');
    Route::post('/rooms/{id}/favorite', [RuanganController::class, 'toggleFavorite'])->whereNumber('id')->name('rooms.favorite'); // [tambahan]
});

// ===== Akhir blok Satya =====

// =====================================================================
// ===== Tasia: UC-15 s.d. UC-20 (Chat, Notifikasi, QReport, Laporan). PIC use case UC-15: Satrio
// Semua halaman wajib login. Route literal ditulis SEBELUM route {id}.
// =====================================================================
Route::middleware('auth')->group(function () {
    // Chat ke PIC TU (simulasi, tanpa balasan). Ditulis sebelum /chat/{id}.
    Route::get('/chat/tu/{idTu}', [ChatController::class, 'showTu'])->whereNumber('idTu')->name('chat.tu.show');
    Route::post('/chat/tu/{idTu}', [PesanController::class, 'addMessageTu'])->whereNumber('idTu')->name('chat.tu.send');

    // LaporanController
    // UC-18 1: klik QReport -> Halaman_QReporting (pesan layar; route ditambah untuk membuka halaman)
    Route::get('/qreporting', [LaporanController::class, 'scan'])->name('qreporting');
    // UC-18 2.1: kirim QR -> 2.1.1: ambilDataRuangan(QR)
    Route::get('/qreporting/scan', [RuanganController::class, 'ambilDataRuangan'])->name('qreporting.scan');
    // UC-18 2.1.1.1.1.1.1: load view detail kerusakan
    Route::get('/qreporting/report', [LaporanController::class, 'create'])->name('report.create');
    // UC-19 2.1: kirim data -> 2.1.1: simpanLaporan()
    Route::post('/qreporting/report', [LaporanController::class, 'simpanLaporan'])->name('report.store');
    // UC-19 2.1.1.1.1.1.1: load view report submitted (Post/Redirect/Get)
    Route::get('/qreporting/submitted/{id}', [LaporanController::class, 'submitted'])->whereNumber('id')->name('report.submitted');
    // UC-20 2.1: buka halaman Report history -> 2.1.1: ambilHistoriLaporan()
    Route::get('/qreporting/history', [LaporanController::class, 'ambilHistoriLaporan'])->name('report.history');
    // UC-20 1.1 / 3.1: buka halaman Report Summary -> 1.1.1 / 3.1.1: ambilRingkasanLaporan(id)
    Route::get('/qreporting/summary/{id}', [LaporanController::class, 'ambilRingkasanLaporan'])->whereNumber('id')->name('report.summary');

    // ChatController + PesanController
    // UC-16 1.1: buka halaman daftar percakapan -> 1.1.1: ambilDaftarPercakapan()
    Route::get('/chat', [ChatController::class, 'ambilDaftarPercakapan'])->name('chat');
    // UC-15 halaman mengirim_pesan dibuka lewat GET (lihat catatan di ChatController::show)
    Route::get('/chat/{id}', [ChatController::class, 'show'])->whereNumber('id')->name('chat.show');
    // UC-15 1.1: Buka halaman Mengirim pesan dengan peminjam -> 1.1.1: addMessage()
    Route::post('/chat/{id}', [PesanController::class, 'addMessage'])->whereNumber('id')->name('chat.send');

    // NotifikasiController
    // UC-17 1.1: buka halaman notifikasi -> 1.1.1: ambilNotifikasi()
    Route::get('/notifikasi', [NotifikasiController::class, 'ambilNotifikasi'])->name('notifikasi');
});

// =====================================================================
// ===== Profil (fitur tambahan): menu Profile, Account Info, Edit Profile, ganti password, ganti akun
// Semua halaman wajib login. Semua method [tambahan] (tidak ada di sequence diagram).
// Route literal ditulis SEBELUM route {id}. Method yang mengubah data dibatasi throttle:profil
// (10 permintaan per menit per akun, lihat AppServiceProvider).
// =====================================================================
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfilController::class, 'showProfil'])->name('profile');
    Route::get('/profile/akun', [ProfilController::class, 'showInfoAkun'])->name('profile.akun');
    Route::get('/profile/edit', [ProfilController::class, 'showEditProfil'])->name('profile.edit');

    Route::put('/profile', [ProfilController::class, 'simpanProfil'])->middleware('throttle:profil')->name('profile.update');
    Route::put('/profile/password', [ProfilController::class, 'gantiPassword'])->middleware('throttle:profil')->name('profile.password');
    Route::post('/profile/ganti-akun', [ProfilController::class, 'gantiAkun'])->middleware('throttle:profil')->name('profile.ganti');
});
// ===== Akhir blok Tasia =====




// =====================================================================
// ===== Kerangka route UC-06 s.d. UC-14 (Peminjaman, Check-In/Out, Ulasan)
// Dibuat oleh: Muhammad Satrio Adjie (5026241065)
// Pengerjaan isi (PIC kode): Thalia (UC-06, 07, 11, 13, 14) dan Thoriq (UC-08, 09, 10, 12).
// PIC use case UC-12, 13, 14: Satrio
// Nama method mengikuti Katalog Penamaan (bagian 4). [tambahan] = tidak ada di sequence diagram.
// Route literal ditulis SEBELUM route {id}.
// =====================================================================
Route::middleware('auth')->group(function () {

    // UC-07 (Thalia): daftar dan filter pengajuan
    // UC-07 1.1: mintaDaftarPengajuan() -> 1.1.1: daftarPengajuan()
    Route::get('/bookings', [PeminjamanController::class, 'daftarPengajuan'])->name('bookings');
    // UC-07 2.1: mintaPengajuan(kategori) -> 2.1.1: filterPengajuan(kategori)
    Route::get('/bookings/{kategori}', [PeminjamanController::class, 'filterPengajuan'])
        ->whereIn('kategori', ['approved', 'pending', 'active'])->name('bookings.filter');
    Route::redirect('/bookings/history', '/bookings');   // tab lama
    // UC-06 (Thalia): booking summary dan riwayat aktivitas
    // UC-06 1.1: mintaRiwayat(idPeminjaman) -> 1.1.1: riwayat(idPeminjaman) | UC-11 5.1: mintaDetailPeminjaman(id)
    Route::get('/bookings/{id}', [PeminjamanController::class, 'riwayat'])->whereNumber('id')->name('bookings.summary');
    Route::delete('/bookings/{id}/draft', [PeminjamanController::class, 'hapusDraftPeminjaman'])->whereNumber('id')->name('bookings.draft.destroy'); // [tambahan]

    // UC-08 (Thoriq): form, kalender, ketersediaan. {id} = id ruangan
    Route::get('/booking/{id}', [PeminjamanController::class, 'isiFormulir'])->whereNumber('id')->name('booking.form');        // [tambahan]
    // UC-08 4.1: Cek ketersediaan -> 4.1.1: cekKetersediaan()
    Route::get('/booking/{id}/tanggal', [PeminjamanController::class, 'cekKetersediaan'])->whereNumber('id')->name('booking.tanggal');
    Route::post('/booking/{id}', [PeminjamanController::class, 'simpanDraft'])->whereNumber('id')->name('booking.store');   // [tambahan] simpan draft
    Route::post('/booking/{id}/keluar', [PeminjamanController::class, 'simpanDraftKeluar'])->whereNumber('id')->name('booking.keluar'); // [tambahan] Back/X: Save as Draft
    Route::post('/booking/{id}/timpa', [PeminjamanController::class, 'timpaDraft'])->whereNumber('id')->name('booking.timpa'); // [tambahan] buang draft lama, mulai baru

    // UC-09 dan UC-10 (Thoriq): dokumen pendukung
    Route::get('/booking/{id}/dokumen', [PeminjamanController::class, 'halamanDokumen'])->whereNumber('id')->name('booking.dokumen');            // [tambahan]
    // UC-09 1.1 / 2.1: Kirim berkas KTM/KTP / Surat Kegiatan -> 1.1.1 / 2.1.1: uploadDokumen()
    Route::post('/booking/{id}/dokumen', [PeminjamanController::class, 'uploadDokumen'])->whereNumber('id')->name('booking.dokumen.store');
    // UC-10 1.1.1.3: ambilDokumen() (dibuka lewat redirect setelah hapusDokumen)
    Route::get('/booking/{id}/dokumen/terunggah', [PeminjamanController::class, 'ambilDokumen'])->whereNumber('id')->name('booking.dokumen.terunggah'); // [tambahan]
    // UC-10 1.1: Hapus berkas -> 1.1.1: hapusDokumen()
    Route::delete('/booking/{id}/dokumen', [PeminjamanController::class, 'hapusDokumen'])->whereNumber('id')->name('booking.dokumen.destroy');

    // UC-11 (Thalia): ringkasan dan kirim pengajuan
    // UC-11 1.1: Buka halaman Confirmation (antar-boundary; route ditambah agar data draft dimuat)
    Route::get('/booking/{id}/ringkasan', [PeminjamanController::class, 'ambilDataPeminjaman'])->whereNumber('id')->name('booking.ringkasan');
    // UC-11 3.1: kirimPengajuan() -> 3.1.1: simpanPengajuan()
    Route::post('/booking/{id}/ajukan', [PeminjamanController::class, 'simpanPengajuan'])->whereNumber('id')->name('booking.submit');
    // UC-11 3.3: Buka halaman Request Submitted -> 3.4: Halaman Request Submitted ditampilkan
    Route::get('/booking/{id}/berhasil', [PeminjamanController::class, 'berhasil'])->whereNumber('id')->name('booking.berhasil');           // [tambahan]

    // UC-12 Check-In (kode: Thoriq) dan UC-13 Check-Out (kode: Thalia); PIC use case: Satrio. satu method sesuai Katalog,
    // parameter aksi membedakan. {id} = id peminjaman
    // UC-12 1.1: halaman proses_check_in (pesan layar; route ditambah untuk membuka halaman)
    Route::get('/checkin/{id}', [PeminjamanController::class, 'halamanRoomState'])->defaults('aksi', 'checkin')->whereNumber('id')->name('checkin');            // [tambahan]
    // UC-12 2.1: Buka halaman Check-Out - Berhasil Check-In -> 2.1.1: updateRoomState()
    Route::post('/checkin/{id}', [PeminjamanController::class, 'updateRoomState'])->defaults('aksi', 'checkin')->whereNumber('id')->name('checkin.store');
    // UC-13 1.1: halaman proses_check_out (pesan layar; route ditambah untuk membuka halaman)
    Route::get('/checkout/{id}', [PeminjamanController::class, 'halamanRoomState'])->defaults('aksi', 'checkout')->whereNumber('id')->name('checkout');         // [tambahan]
    // UC-13 2.1: Buka halaman Check-Out - Berhasil Check-Out -> 2.1.1: updateRoomState()
    Route::post('/checkout/{id}', [PeminjamanController::class, 'updateRoomState'])->defaults('aksi', 'checkout')->whereNumber('id')->name('checkout.store');

    // UC-12 2.1.1.1.1.1: Load view berhasil_check_in
    Route::get('/checkin/{id}/berhasil', [PeminjamanController::class, 'berhasilRoomState'])->defaults('aksi', 'checkin')->whereNumber('id')->name('checkin.success');     // [tambahan]
    // UC-13 2.1.1.1.1.1: Load view berhasil_check_out
    Route::get('/checkout/{id}/berhasil', [PeminjamanController::class, 'berhasilRoomState'])->defaults('aksi', 'checkout')->whereNumber('id')->name('checkout.success');  // [tambahan]

    // UC-14 (kode: Thalia; PIC use case: Satrio): ulasan, hanya setelah booking selesai
    // UC-14 2.1: Buka halaman Menampilkan menu utama -> 2.1.1: addReview()
    Route::post('/bookings/{id}/ulasan', [UlasanController::class, 'addReview'])->whereNumber('id')->name('ulasan.store');
});
// ===== Akhir kerangka UC-06 s.d. UC-14 =====

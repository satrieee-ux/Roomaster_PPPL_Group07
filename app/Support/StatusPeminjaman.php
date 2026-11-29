<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

// Aturan waktu check-in dan perapian status peminjaman.
class StatusPeminjaman
{
    public const BUKA_CHECKIN_MENIT = 60;    // check-in dibuka sebelum jam mulai
    public const BATAS_CHECKIN_MENIT = 15;   // check-in ditutup setelah jam mulai

    private const KETERANGAN_BATAL = 'Dibatalkan otomatis: tidak check-in dalam 15 menit.';

    // true bila sekarang berada di jendela check-in. $b = baris peminjaman / v_peminjaman_tampil.
    public static function bisaCheckin(object $b): bool
    {
        if ($b->status !== 'disetujui') {
            return false;
        }

        $mulai = Carbon::parse($b->tanggal_pakai.' '.$b->waktu_mulai);
        $selesai = Carbon::parse($b->tanggal_pakai.' '.$b->waktu_selesai);
        $sekarang = Carbon::now();

        return $sekarang->gte($mulai->copy()->subMinutes(self::BUKA_CHECKIN_MENIT))
            && $sekarang->lte($mulai->copy()->addMinutes(self::BATAS_CHECKIN_MENIT))
            && $sekarang->lt($selesai);
    }

    // Booking 'disetujui' yang melewati batas check-in menjadi 'dibatalkan'.
    // Aturan yang sama dengan event ev_batalkan_tidak_hadir.
    public static function batalkanTidakHadir(): void
    {
        $batas = Carbon::now()->subMinutes(self::BATAS_CHECKIN_MENIT)->format('Y-m-d H:i:s');
        $sekarang = Carbon::now()->format('Y-m-d H:i:s');

        $ids = DB::table('peminjaman')
            ->where('status', 'disetujui')
            ->where(function ($q) use ($batas, $sekarang) {
                $q->whereRaw('TIMESTAMP(tanggal_pakai, waktu_mulai) < ?', [$batas])
                    ->orWhereRaw('TIMESTAMP(tanggal_pakai, waktu_selesai) <= ?', [$sekarang]);
            })
            ->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($ids) {
            foreach ($ids as $id) {
                // Dipakai trigger trg_peminjaman_au sebagai keterangan riwayat.
                DB::statement('SET @riwayat_keterangan = ?', [self::KETERANGAN_BATAL]);
                DB::table('peminjaman')->where('id', $id)->where('status', 'disetujui')
                    ->update(['status' => 'dibatalkan']);
            }
            DB::statement('SET @riwayat_keterangan = NULL');
        });
    }

    // Simulator TU/Sarpras tetap aktif walau event scheduler MySQL mati (mis. setelah restart).
    // Hanya jalan bila event-nya berstatus ENABLED, jadi "ALTER EVENT ... DISABLE" tetap berlaku.
    public static function jalankanSimulatorBilaSchedulerMati(): void
    {
        if (! Cache::add('simulator-tu', true, 30)) {
            return;
        }

        try {
            $event = DB::selectOne(
                "SELECT STATUS AS status, @@global.event_scheduler AS scheduler
                   FROM information_schema.EVENTS
                  WHERE EVENT_SCHEMA = DATABASE() AND EVENT_NAME = 'ev_demo_simulasi_tu_sarpras'"
            );

            if ($event && $event->status === 'ENABLED' && strtoupper((string) $event->scheduler) !== 'ON') {
                DB::unprepared('CALL sp_demo_simulasi_tu_sarpras(1)');
            }
        } catch (Throwable $e) {
            report($e);   // mis. user DB tidak punya hak; halaman tetap jalan
        }
    }
}

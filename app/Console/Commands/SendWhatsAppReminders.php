<?php

namespace App\Console\Commands;

use App\Models\Reminder;
use App\Models\ReminderLog;
use App\Services\WhatsAppGatewayService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendWhatsAppReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reminder:send-daily {--respect-time : Hanya kirim pengingat yang jam_kirim-nya sudah tiba}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim notifikasi pesan reminder WhatsApp harian ke pasien UPTD Puskesmas Cilimus';

    /**
     * Execute the console command.
     */
    public function handle(WhatsAppGatewayService $gateway): int
    {
        $now = now();
        $todayDay = (int) $now->format('j');
        $daysInMonth = (int) $now->daysInMonth;
        $isLastDayOfMonth = $todayDay === $daysInMonth;
        $todayDate = $now->toDateString();
        $currentTime = $now->format('H:i:s');
        $respectTime = (bool) $this->option('respect-time');

        $this->info('Menjalankan pengiriman pesan WhatsApp pengingat harian: ' . $now->translatedFormat('d F Y'));

        $query = Reminder::where('status', 'aktif')
            ->where(function ($query) use ($todayDay, $daysInMonth, $isLastDayOfMonth, $todayDate) {
                $query->where(function ($q) use ($todayDay, $daysInMonth, $isLastDayOfMonth) {
                    $q->where('tipe_interval', 'bulanan');
                    if ($isLastDayOfMonth) {
                        $q->where('hari_ke', '>=', $daysInMonth);
                    } else {
                        $q->where('hari_ke', $todayDay);
                    }
                })->orWhere(function ($q) use ($todayDate) {
                    $q->where('tipe_interval', 'sekali')
                        ->whereDate('tanggal_spesifik', $todayDate);
                });
            })
            ->whereDoesntHave('logs', function ($q) use ($todayDate) {
                $q->where('status', 'berhasil')
                    ->whereDate('waktu_kirim', $todayDate)
                    ->where(function ($logQuery) {
                        $logQuery->whereNull('keterangan')
                            ->orWhere('keterangan', 'not like', ReminderLog::MANUAL_TEST_PREFIX . '%');
                    });
            });

        if ($respectTime) {
            $query->where(function ($q) use ($currentTime) {
                $q->whereNull('jam_kirim')
                    ->orWhere('jam_kirim', '<=', $currentTime);
            });
        }

        $reminders = $query->get();

        if ($reminders->isEmpty()) {
            $this->info('Tidak ada jadwal pengingat pasien yang perlu dikirim saat ini.');

            return Command::SUCCESS;
        }

        $sentCount = 0;
        $failedCount = 0;

        foreach ($reminders as $reminder) {
            $pesan = str_replace(
                ['{nama_pasien}', '{tanggal}', '{nama_puskesmas}'],
                [$reminder->nama_pasien, $now->translatedFormat('d F Y'), 'UPTD Puskesmas Cilimus'],
                $reminder->template_pesan ?? 'Yth. Pasien Puskesmas Cilimus, ini adalah pesan pengingat jadwal pemeriksaan Anda.'
            );

            $result = $gateway->sendMessage($reminder->nomor_wa, $pesan);

            $isSuccess = (bool) ($result['success'] ?? false);
            $keterangan = is_array($result['response'] ?? null)
                ? json_encode($result['response'])
                : ($result['response'] ?? 'Respon gateway tidak diketahui');

            ReminderLog::create([
                'reminder_id'    => $reminder->id,
                'waktu_kirim'    => now(),
                'pesan_terkirim' => $pesan,
                'status'         => $isSuccess ? 'berhasil' : 'gagal',
                'keterangan'     => mb_strimwidth((string) $keterangan, 0, 250, '...'),
            ]);

            if ($isSuccess) {
                $sentCount++;
                $this->advanceReminderSchedule($reminder, $now);
                $this->line(" [BERHASIL] {$reminder->nama_pasien} ({$reminder->nomor_wa})");
            } else {
                $failedCount++;
                $this->warn(" [GAGAL] {$reminder->nama_pasien} ({$reminder->nomor_wa})");
            }
        }

        $this->info("Proses selesai: {$sentCount} berhasil dikirim, {$failedCount} gagal.");

        return Command::SUCCESS;
    }

    /**
     * Perbarui next_run_at atau nonaktifkan jadwal sekali jalan setelah pengiriman berhasil.
     */
    private function advanceReminderSchedule(Reminder $reminder, Carbon $now): void
    {
        if ($reminder->tipe_interval === 'sekali') {
            $reminder->update([
                'status'      => 'nonaktif',
                'next_run_at' => null,
            ]);

            return;
        }

        $nextMonth = $now->copy()->addMonthNoOverflow();
        $targetDay = min((int) ($reminder->hari_ke ?? $now->day), $nextMonth->daysInMonth);
        $time = $reminder->jam_kirim ?: '08:00:00';

        $reminder->update([
            'next_run_at' => Carbon::parse($nextMonth->format('Y-m-') . str_pad((string) $targetDay, 2, '0', STR_PAD_LEFT) . ' ' . $time),
        ]);
    }
}

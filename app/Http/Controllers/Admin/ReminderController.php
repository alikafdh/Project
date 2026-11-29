<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KlasterILP;
use App\Models\Reminder;
use App\Models\ReminderLog;
use App\Services\WhatsAppGatewayService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReminderController extends Controller
{
    /**
     * Format nomor telepon ke standar E.164 (+628...).
     */
    private function formatPhoneNumber(string $phone): string
    {
        $clean = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if (str_starts_with($clean, '0')) {
            return '+62' . substr($clean, 1);
        }

        if (str_starts_with($clean, '62')) {
            return '+' . $clean;
        }

        return '+62' . $clean;
    }

    /**
     * Validasi payload reminder pasien & jadwal.
     *
     * @return array<string, mixed>
     */
    private function validateReminder(Request $request): array
    {
        return $request->validate([
            'nama_pasien'      => ['required', 'string', 'max:100'],
            'nomor_wa'         => ['required', 'string', 'max:30'],
            'klaster_id'       => ['required', 'exists:klaster_ilp,id'],
            'tipe_interval'    => ['nullable', 'in:sekali,bulanan'],
            'hari_ke'          => ['nullable', 'integer', 'min:1', 'max:31'],
            'tanggal_spesifik' => ['nullable', 'date'],
            'jam_kirim'        => ['nullable', 'string'],
            'jadwal'           => ['nullable', 'string', 'max:100'],
            'template_pesan'   => ['required', 'string'],
            'status'           => ['required', 'in:aktif,nonaktif'],
        ]);
    }

    /**
     * Normalisasi atribut reminder termasuk label jadwal dan next_run_at.
     *
     * @param array<string, mixed> $validated
     * @return array<string, mixed>
     */
    private function prepareReminderAttributes(array $validated): array
    {
        if (isset($validated['nomor_wa'])) {
            $validated['nomor_wa'] = $this->formatPhoneNumber((string) $validated['nomor_wa']);
        }

        $validated['tipe_interval'] = $validated['tipe_interval'] ?? 'bulanan';

        $jam = (string) ($validated['jam_kirim'] ?? '08:00:00');
        if (strlen($jam) === 5) {
            $jam .= ':00';
        }
        $validated['jam_kirim'] = $jam;

        if ($validated['tipe_interval'] === 'bulanan') {
            $validated['tanggal_spesifik'] = null;
            $validated['hari_ke'] = (int) ($validated['hari_ke'] ?? now()->day);
            if (empty($validated['jadwal'])) {
                $validated['jadwal'] = 'Setiap Tgl ' . $validated['hari_ke'];
            }
        } else {
            $validated['hari_ke'] = null;
            if (empty($validated['jadwal']) && ! empty($validated['tanggal_spesifik'])) {
                $validated['jadwal'] = 'Sekali Jalan (' . $validated['tanggal_spesifik'] . ')';
            }
        }

        $validated['next_run_at'] = $this->computeNextRunAt(
            $validated['status'],
            $validated['tipe_interval'],
            $validated['hari_ke'],
            $validated['tanggal_spesifik'] ?? null,
            $validated['jam_kirim']
        );

        return $validated;
    }

    /**
     * Hitung timestamp eksekusi berikutnya untuk cron scheduler.
     */
    private function computeNextRunAt(
        string $status,
        string $tipeInterval,
        ?int $hariKe,
        ?string $tanggalSpesifik,
        string $jamKirim
    ): ?Carbon {
        if ($status !== 'aktif') {
            return null;
        }

        if ($tipeInterval === 'sekali') {
            if (empty($tanggalSpesifik)) {
                return null;
            }

            return Carbon::parse($tanggalSpesifik . ' ' . $jamKirim);
        }

        $now = now();
        $targetDay = min($hariKe ?? $now->day, $now->daysInMonth);
        $candidate = Carbon::parse($now->format('Y-m-') . str_pad((string) $targetDay, 2, '0', STR_PAD_LEFT) . ' ' . $jamKirim);

        if ($candidate->lt($now)) {
            $nextMonth = $now->copy()->addMonthNoOverflow();
            $nextDay = min($hariKe ?? $now->day, $nextMonth->daysInMonth);
            $candidate = Carbon::parse($nextMonth->format('Y-m-') . str_pad((string) $nextDay, 2, '0', STR_PAD_LEFT) . ' ' . $jamKirim);
        }

        return $candidate;
    }

    /**
     * Ganti placeholder token template pesan.
     */
    private function renderTemplateMessage(Reminder $reminder): string
    {
        return str_replace(
            ['{nama_pasien}', '{tanggal}', '{nama_puskesmas}'],
            [$reminder->nama_pasien, now()->translatedFormat('d F Y'), 'UPTD Puskesmas Cilimus'],
            $reminder->template_pesan ?? 'Yth. Pasien Puskesmas Cilimus, ini adalah pesan pengingat jadwal pemeriksaan Anda.'
        );
    }

    /**
     * Format respon gateway agar aman disimpan ke kolom keterangan (max 255).
     */
    private function formatGatewayResponse(mixed $response, string $fallback): string
    {
        $text = is_array($response) ? json_encode($response) : (string) ($response ?? $fallback);

        return mb_strimwidth((string) $text, 0, 220, '...');
    }

    /**
     * TAB 1: Daftar & Pengelolaan Pasien Reminder.
     */
    public function patients(Request $request): View
    {
        $query = Reminder::with('klaster')->latest();

        if ($request->filled('klaster_id')) {
            $query->where('klaster_id', $request->klaster_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('tipe_interval')) {
            $query->where('tipe_interval', $request->tipe_interval);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_pasien', 'like', "%{$search}%")
                    ->orWhere('nomor_wa', 'like', "%{$search}%")
                    ->orWhere('jadwal', 'like', "%{$search}%");
            });
        }

        $patients = $query->paginate(10)->withQueryString();
        $klasters = KlasterILP::orderBy('id')->get();

        $now = now();
        $todayDay = (int) $now->format('j');
        $todayDate = $now->toDateString();

        $totalPatients = Reminder::count();
        $activePatients = Reminder::where('status', 'aktif')->count();
        $inactivePatients = Reminder::where('status', 'nonaktif')->count();
        $scheduledThisWeek = Reminder::where('status', 'aktif')
            ->where(function ($q) use ($todayDay, $todayDate) {
                $q->where(function ($sub) use ($todayDay) {
                    $sub->where('tipe_interval', 'bulanan')->where('hari_ke', $todayDay);
                })->orWhere(function ($sub) use ($todayDate) {
                    $sub->where('tipe_interval', 'sekali')->whereDate('tanggal_spesifik', $todayDate);
                });
            })
            ->count();

        return view('admin.reminders.patients', compact(
            'patients',
            'klasters',
            'totalPatients',
            'activePatients',
            'inactivePatients',
            'scheduledThisWeek'
        ));
    }

    /**
     * Simpan pendaftaran pasien & jadwal baru.
     */
    public function storePatient(Request $request): RedirectResponse
    {
        $attributes = $this->prepareReminderAttributes($this->validateReminder($request));
        Reminder::create($attributes);

        return redirect()->route('admin.reminders.patients')
            ->with('success', 'Pasien baru dan jadwal reminder WhatsApp berhasil disimpan.');
    }

    /**
     * Perbarui data pasien, jadwal, dan template pesan.
     */
    public function update(Request $request, Reminder $reminder): RedirectResponse
    {
        $attributes = $this->prepareReminderAttributes($this->validateReminder($request));
        $reminder->update($attributes);

        return back()->with('success', "Data reminder untuk {$reminder->nama_pasien} berhasil diperbarui.");
    }

    /**
     * Ubah status aktif/nonaktif reminder secara cepat.
     */
    public function toggleStatus(Reminder $reminder): RedirectResponse
    {
        $newStatus = $reminder->status === 'aktif' ? 'nonaktif' : 'aktif';
        $nextRunAt = $this->computeNextRunAt(
            $newStatus,
            $reminder->tipe_interval,
            $reminder->hari_ke,
            $reminder->tanggal_spesifik?->toDateString(),
            $reminder->jam_kirim ?? '08:00:00'
        );

        $reminder->update([
            'status'      => $newStatus,
            'next_run_at' => $nextRunAt,
        ]);

        $label = $newStatus === 'aktif' ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Reminder untuk {$reminder->nama_pasien} berhasil {$label}.");
    }

    /**
     * Hapus data reminder pasien beserta riwayat lognya (cascade).
     */
    public function destroy(Reminder $reminder): RedirectResponse
    {
        $nama = $reminder->nama_pasien;
        $reminder->delete();

        return redirect()->route('admin.reminders.patients')
            ->with('success', "Data reminder {$nama} berhasil dihapus.");
    }

    /**
     * TAB 2: Pengaturan Jadwal, Template Pesan & Uji Gateway Fonnte.
     */
    public function schedules(): View
    {
        $allPatients = Reminder::with('klaster')
            ->orderBy('nama_pasien')
            ->get();

        $upcomingReminders = Reminder::with('klaster')
            ->where('status', 'aktif')
            ->orderByRaw('COALESCE(next_run_at, created_at) asc')
            ->take(6)
            ->get();

        $klasters = KlasterILP::withCount([
            'reminders' => fn ($q) => $q->where('status', 'aktif'),
        ])->orderBy('id')->get();

        $totalSchedules = Reminder::where('status', 'aktif')->count();
        $totalPatients = Reminder::count();
        $totalSentThisMonth = ReminderLog::where('status', 'berhasil')
            ->whereMonth('waktu_kirim', now()->month)
            ->whereYear('waktu_kirim', now()->year)
            ->count();
        $allLogsCount = ReminderLog::count();
        $successRate = $allLogsCount > 0
            ? round((ReminderLog::where('status', 'berhasil')->count() / $allLogsCount) * 100, 1)
            : 100;

        $apiKey = (string) config('services.whatsapp.api_key', '');
        $apiUrl = (string) config('services.whatsapp.api_url', 'https://api.fonnte.com/send');
        $isFonnteConfigured = trim($apiKey) !== '' && $apiKey !== 'demo-fonnte-token-cilimus';

        return view('admin.reminders.schedules', compact(
            'allPatients',
            'upcomingReminders',
            'klasters',
            'totalSchedules',
            'totalPatients',
            'totalSentThisMonth',
            'successRate',
            'isFonnteConfigured',
            'apiUrl'
        ));
    }

    /**
     * Terapkan jadwal/template pada pasien terdaftar atau simpan entri jadwal baru.
     */
    public function storeSchedule(Request $request): RedirectResponse
    {
        if ($request->filled('reminder_id')) {
            $validated = $request->validate([
                'reminder_id'      => ['required', 'exists:reminders,id'],
                'tipe_interval'    => ['required', 'in:sekali,bulanan'],
                'hari_ke'          => ['nullable', 'integer', 'min:1', 'max:31'],
                'tanggal_spesifik' => ['nullable', 'date'],
                'jam_kirim'        => ['required', 'string'],
                'jadwal'           => ['nullable', 'string', 'max:100'],
                'template_pesan'   => ['required', 'string'],
                'status'           => ['required', 'in:aktif,nonaktif'],
            ]);

            $reminder = Reminder::findOrFail($validated['reminder_id']);
            unset($validated['reminder_id']);

            $attributes = $this->prepareReminderAttributes($validated);
            $reminder->update($attributes);

            return redirect()->route('admin.reminders.schedules')
                ->with('success', "Jadwal dan template pesan untuk {$reminder->nama_pasien} berhasil diperbarui.");
        }

        $attributes = $this->prepareReminderAttributes($this->validateReminder($request));
        Reminder::create($attributes);

        return redirect()->route('admin.reminders.schedules')
            ->with('success', 'Jadwal dan konfigurasi template reminder berhasil disimpan.');
    }

    /**
     * Uji coba pengiriman pesan WhatsApp Gateway (Fonnte).
     */
    public function sendTest(Request $request, WhatsAppGatewayService $gateway): RedirectResponse
    {
        $validated = $request->validate([
            'reminder_id'  => ['nullable', 'exists:reminders,id'],
            'target_phone' => ['nullable', 'string', 'max:30'],
            'message'      => ['nullable', 'string', 'max:2000'],
        ]);

        if (! empty($validated['reminder_id'])) {
            $reminder = Reminder::findOrFail($validated['reminder_id']);
            $targetPhone = ! empty($validated['target_phone'])
                ? $this->formatPhoneNumber($validated['target_phone'])
                : $reminder->nomor_wa;

            $pesan = ! empty($validated['message'])
                ? $validated['message']
                : $this->renderTemplateMessage($reminder);
        } else {
            $targetPhone = $this->formatPhoneNumber($validated['target_phone'] ?? '+6281234567890');
            $pesan = $validated['message'] ?? 'Uji coba transmisi pesan WhatsApp Gateway UPTD Puskesmas Cilimus pada ' . now()->format('d/m/Y H:i:s');
            $reminder = Reminder::first();
        }

        $result = $gateway->sendMessage($targetPhone, $pesan);
        $isSuccess = (bool) ($result['success'] ?? false);
        $keterangan = $this->formatGatewayResponse($result['response'] ?? null, 'Uji coba transmisi selesai');

        if ($reminder) {
            ReminderLog::create([
                'reminder_id'    => $reminder->id,
                'waktu_kirim'    => now(),
                'pesan_terkirim' => $pesan,
                'status'         => $isSuccess ? 'berhasil' : 'gagal',
                'keterangan'     => ReminderLog::MANUAL_TEST_PREFIX . ' ' . $keterangan,
            ]);
        }

        if ($isSuccess) {
            return back()->with('success', "Pesan uji coba WhatsApp berhasil dikirim ke {$targetPhone}.");
        }

        return back()->with('error', "Uji coba pengiriman gagal. Respon gateway: {$keterangan}");
    }

    /**
     * TAB 3: Log Riwayat Transmisi Pengiriman Pesan.
     */
    public function logs(Request $request): View
    {
        $query = ReminderLog::with('reminder.klaster')->latest('waktu_kirim');

        if ($request->filled('reminder_id')) {
            $query->where('reminder_id', $request->reminder_id);
        } elseif ($request->filled('nama_reminder')) {
            $search = $request->nama_reminder;
            $query->whereHas('reminder', function ($q) use ($search) {
                $q->where('nama_pasien', 'like', "%{$search}%")
                    ->orWhere('jadwal', 'like', "%{$search}%");
            });
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('waktu_kirim', $request->tanggal);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $logs = $query->paginate(15)->withQueryString();

        $totalSent = ReminderLog::where('status', 'berhasil')->count();
        $totalFailed = ReminderLog::where('status', 'gagal')->count();
        $pendingLogCount = ReminderLog::where('status', 'pending')->count();
        $queuedScheduleCount = Reminder::where('status', 'aktif')
            ->whereDoesntHave('logs', function ($q) {
                $q->where('status', 'pending');
            })
            ->count();
        $totalPending = $pendingLogCount + $queuedScheduleCount;

        $allReminders = Reminder::select('id', 'nama_pasien', 'jadwal')->orderBy('nama_pasien')->get();

        return view('admin.reminders.logs', compact(
            'logs',
            'totalSent',
            'totalFailed',
            'totalPending',
            'allReminders'
        ));
    }

    /**
     * Kirim ulang pesan yang berstatus gagal.
     */
    public function retry(int $id, WhatsAppGatewayService $gateway): RedirectResponse
    {
        $log = ReminderLog::with('reminder')->findOrFail($id);

        $targetPhone = $log->reminder->nomor_wa ?? null;
        $pesan = $log->pesan_terkirim;

        if (! $targetPhone) {
            return back()->with('error', 'Nomor telepon tujuan tidak ditemukan pada data pasien.');
        }

        $result = $gateway->sendMessage($targetPhone, $pesan);
        $isSuccess = (bool) ($result['success'] ?? false);
        $keterangan = $this->formatGatewayResponse($result['response'] ?? null, 'Pengiriman ulang berhasil');

        $log->update([
            'waktu_kirim' => now(),
            'status'      => $isSuccess ? 'berhasil' : 'gagal',
            'keterangan'  => 'Retry: ' . $keterangan,
        ]);

        if ($isSuccess) {
            return back()->with('success', 'Pesan WhatsApp berhasil dikirim ulang ke ' . $targetPhone . '.');
        }

        return back()->with('error', 'Pengiriman ulang masih gagal: ' . $keterangan);
    }

    /**
     * Ekspor log riwayat transmisi ke CSV (Format Excel).
     */
    public function exportExcel(): Response
    {
        $logs = ReminderLog::with(['reminder.klaster'])->latest('waktu_kirim')->get();

        $csv = "ID,Nama Pasien,Nomor WhatsApp,Klaster ILP,Waktu Kirim,Status,Keterangan,Pesan Terkirim\n";

        foreach ($logs as $log) {
            $pesanClean = str_replace(["\r", "\n", '"'], ['', ' ', '""'], $log->pesan_terkirim ?? '');
            $keteranganClean = str_replace(["\r", "\n", '"'], ['', ' ', '""'], $log->keterangan ?? '');

            $csv .= sprintf(
                "%d,\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",\"%s\"\n",
                $log->id,
                $log->reminder->nama_pasien ?? '-',
                $log->reminder->nomor_wa ?? '-',
                $log->reminder->klaster->nama ?? 'Umum',
                $log->waktu_kirim ? $log->waktu_kirim->format('Y-m-d H:i:s') : '-',
                strtoupper($log->status),
                $keteranganClean,
                $pesanClean
            );
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="log_reminder_wa_' . date('Ymd_His') . '.csv"',
        ]);
    }

    /**
     * Ekspor / Tampilan Cetak PDF Log Transmisi.
     */
    public function exportPdf(): View
    {
        $logs = ReminderLog::with(['reminder.klaster'])->latest('waktu_kirim')->get();

        return view('admin.reminders.pdf', compact('logs'));
    }
}

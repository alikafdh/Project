<?php

namespace Tests\Feature;

use App\Models\KlasterILP;
use App\Models\Reminder;
use App\Models\ReminderLog;
use App\Models\User;
use App\Services\WhatsAppGatewayService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReminderFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected KlasterILP $klaster;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'nama_lengkap' => 'Admin Reminder',
            'username'     => 'admin_reminder',
            'peran'        => 'admin',
            'status'       => 'aktif',
        ]);

        $this->klaster = KlasterILP::create([
            'nama' => 'Klaster 2: Pelayanan Ibu & Anak',
            'slug' => 'klaster-2-ibu-dan-anak',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_fonnte_gateway_detects_api_status_false_even_on_http_200(): void
    {
        config(['services.whatsapp.api_key' => 'fonnte-live-test-key']);

        Http::fake([
            'api.fonnte.com/*' => Http::response([
                'status' => false,
                'reason' => 'invalid token',
            ], 200),
        ]);

        $result = app(WhatsAppGatewayService::class)->sendMessage('+6281234567890', 'Tes gagal');

        $this->assertFalse($result['success']);
        $this->assertEquals('invalid token', $result['response']['reason']);
    }

    public function test_fonnte_gateway_sends_expected_payload_and_succeeds_when_status_true(): void
    {
        config([
            'services.whatsapp.api_key' => 'fonnte-live-test-key',
            'services.whatsapp.api_url' => 'https://api.fonnte.com/send',
        ]);

        Http::fake([
            'api.fonnte.com/*' => Http::response([
                'status' => true,
                'detail' => 'success! message in queue',
            ], 200),
        ]);

        $result = app(WhatsAppGatewayService::class)->sendMessage('+6281234567890', 'Halo pasien');

        $this->assertTrue($result['success']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request->hasHeader('Authorization', 'fonnte-live-test-key')
                && $request['target'] === '+6281234567890'
                && $request['message'] === 'Halo pasien'
                && $request['countryCode'] === '62';
        });
    }

    public function test_reminder_send_daily_prevents_duplicate_send_on_same_day(): void
    {
        $todayDay = (int) now()->format('j');

        $reminder = Reminder::create([
            'nama_pasien'    => 'Ibu Dewi',
            'nomor_wa'       => '+6281234567890',
            'klaster_id'     => $this->klaster->id,
            'tipe_interval'  => 'bulanan',
            'hari_ke'        => $todayDay,
            'jam_kirim'      => '08:00:00',
            'template_pesan' => 'Halo {nama_pasien}',
            'status'         => 'aktif',
        ]);

        $this->artisan('reminder:send-daily')->assertSuccessful();
        $this->artisan('reminder:send-daily')->assertSuccessful();

        $this->assertEquals(1, ReminderLog::where('reminder_id', $reminder->id)->count());
    }

    public function test_reminder_send_daily_respects_time_clamps_end_of_month_and_deactivates_sekali(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 2, 28, 9, 0, 0, 'Asia/Jakarta'));

        $bulananAkhirBulan = Reminder::create([
            'nama_pasien'    => 'Pasien Tanggal 31',
            'nomor_wa'       => '+6281111111111',
            'klaster_id'     => $this->klaster->id,
            'tipe_interval'  => 'bulanan',
            'hari_ke'        => 31,
            'jam_kirim'      => '08:30:00',
            'template_pesan' => 'Halo {nama_pasien}',
            'status'         => 'aktif',
        ]);

        $sekaliJalan = Reminder::create([
            'nama_pasien'      => 'Pasien Sekali',
            'nomor_wa'         => '+6282222222222',
            'klaster_id'       => $this->klaster->id,
            'tipe_interval'    => 'sekali',
            'tanggal_spesifik' => '2026-02-28',
            'jam_kirim'        => '09:00:00',
            'template_pesan'   => 'Halo {nama_pasien}',
            'status'           => 'aktif',
        ]);

        $belumWaktunya = Reminder::create([
            'nama_pasien'    => 'Pasien Siang',
            'nomor_wa'       => '+6283333333333',
            'klaster_id'     => $this->klaster->id,
            'tipe_interval'  => 'bulanan',
            'hari_ke'        => 28,
            'jam_kirim'      => '14:00:00',
            'template_pesan' => 'Halo {nama_pasien}',
            'status'         => 'aktif',
        ]);

        $this->artisan('reminder:send-daily --respect-time')->assertSuccessful();

        $this->assertDatabaseHas('reminder_logs', [
            'reminder_id' => $bulananAkhirBulan->id,
            'status'      => 'berhasil',
        ]);
        $this->assertDatabaseHas('reminder_logs', [
            'reminder_id' => $sekaliJalan->id,
            'status'      => 'berhasil',
        ]);
        $this->assertDatabaseMissing('reminder_logs', [
            'reminder_id' => $belumWaktunya->id,
        ]);

        $sekaliJalan->refresh();
        $this->assertEquals('nonaktif', $sekaliJalan->status);
        $this->assertNull($sekaliJalan->next_run_at);

        $bulananAkhirBulan->refresh();
        $this->assertNotNull($bulananAkhirBulan->next_run_at);
        $this->assertEquals('2026-03-31 08:30:00', $bulananAkhirBulan->next_run_at->format('Y-m-d H:i:s'));
    }

    public function test_admin_can_update_toggle_and_delete_reminder_and_schedules_updates_existing_without_duplication(): void
    {
        $this->actingAs($this->admin)->post(route('admin.reminders.storePatient'), [
            'nama_pasien'      => 'Ny. Siti Aminah',
            'nomor_wa'         => '081234567890',
            'klaster_id'       => $this->klaster->id,
            'tipe_interval'    => 'sekali',
            'tanggal_spesifik' => '2026-12-20',
            'jam_kirim'        => '08:30',
            'template_pesan'   => 'Halo {nama_pasien}',
            'status'           => 'aktif',
        ])->assertRedirect(route('admin.reminders.patients'));

        $reminder = Reminder::firstOrFail();
        $this->assertEquals('+6281234567890', $reminder->nomor_wa);
        $this->assertEquals('sekali', $reminder->tipe_interval);
        $this->assertEquals('2026-12-20 08:30:00', $reminder->next_run_at->format('Y-m-d H:i:s'));

        // Schedules tab updates existing patient when reminder_id is passed (no duplicate row)
        $this->actingAs($this->admin)->post(route('admin.reminders.storeSchedule'), [
            'reminder_id'    => $reminder->id,
            'tipe_interval'  => 'bulanan',
            'hari_ke'        => 12,
            'jam_kirim'      => '09:15',
            'template_pesan' => 'Jadwal baru untuk {nama_pasien} di {nama_puskesmas}',
            'status'         => 'aktif',
        ])->assertRedirect(route('admin.reminders.schedules'));

        $this->assertEquals(1, Reminder::count());
        $reminder->refresh();
        $this->assertEquals('bulanan', $reminder->tipe_interval);
        $this->assertEquals(12, $reminder->hari_ke);
        $this->assertEquals('Setiap Tgl 12', $reminder->jadwal);

        // Update via PUT /admin/reminders/{reminder}
        $this->actingAs($this->admin)->put(route('admin.reminders.update', $reminder), [
            'nama_pasien'    => 'Ny. Siti Aminah Edit',
            'nomor_wa'       => '081999888777',
            'klaster_id'     => $this->klaster->id,
            'tipe_interval'  => 'bulanan',
            'hari_ke'        => 18,
            'jam_kirim'      => '10:00',
            'template_pesan' => 'Template edit {nama_pasien}',
            'status'         => 'aktif',
        ])->assertRedirect();

        $reminder->refresh();
        $this->assertEquals('Ny. Siti Aminah Edit', $reminder->nama_pasien);
        $this->assertEquals('+6281999888777', $reminder->nomor_wa);

        // Toggle status
        $this->actingAs($this->admin)->patch(route('admin.reminders.toggle', $reminder))->assertRedirect();
        $reminder->refresh();
        $this->assertEquals('nonaktif', $reminder->status);

        // Delete
        $this->actingAs($this->admin)->delete(route('admin.reminders.destroy', $reminder))
            ->assertRedirect(route('admin.reminders.patients'));
        $this->assertDatabaseMissing('reminders', ['id' => $reminder->id]);
    }

    public function test_schedules_view_shows_fonnte_status_and_no_duplicate_patient_table(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reminders.schedules'));

        $response->assertStatus(200);
        $response->assertSee('Gateway WhatsApp Fonnte');
        $response->assertSee('Uji Koneksi Fonnte Gateway');
        $response->assertSee('Konfigurasi Jadwal &amp; Template Pesan Pasien', false);
        $response->assertDontSee('Daftar Jadwal Pengiriman Aktif');
    }

    public function test_reminder_send_daily_ignores_manual_test_logs_on_same_day(): void
    {
        config([
            'services.whatsapp.api_key' => 'fonnte-live-test-key',
            'services.whatsapp.api_url' => 'https://api.fonnte.com/send',
        ]);

        Http::fake([
            'api.fonnte.com/*' => Http::response([
                'status' => true,
                'detail' => 'success! message in queue',
            ], 200),
        ]);

        Carbon::setTestNow(Carbon::create(2026, 11, 29, 23, 48, 0, 'Asia/Jakarta'));

        $sekaliReminder = Reminder::create([
            'nama_pasien'      => 'Fadil',
            'nomor_wa'         => '+6285156472095',
            'klaster_id'       => $this->klaster->id,
            'tipe_interval'    => 'sekali',
            'tanggal_spesifik' => '2026-11-29',
            'jam_kirim'        => '23:51:00',
            'next_run_at'      => '2026-11-29 23:51:00',
            'template_pesan'   => 'Halo {nama_pasien}',
            'status'           => 'aktif',
        ]);

        $bulananAlreadySent = Reminder::create([
            'nama_pasien'    => 'Sudah Terkirim Hari Ini',
            'nomor_wa'       => '+6281299998888',
            'klaster_id'     => $this->klaster->id,
            'tipe_interval'  => 'bulanan',
            'hari_ke'        => 29,
            'jam_kirim'      => '08:00:00',
            'template_pesan' => 'Halo {nama_pasien}',
            'status'         => 'aktif',
        ]);

        ReminderLog::create([
            'reminder_id'    => $bulananAlreadySent->id,
            'waktu_kirim'    => now(),
            'pesan_terkirim' => 'Halo Sudah Terkirim Hari Ini',
            'status'         => 'berhasil',
            'keterangan'     => null,
        ]);

        $this->actingAs($this->admin)->post(route('admin.reminders.sendTest'), [
            'reminder_id' => $sekaliReminder->id,
        ])->assertRedirect();

        $this->assertEquals(1, ReminderLog::where('reminder_id', $sekaliReminder->id)->count());

        Carbon::setTestNow(Carbon::create(2026, 11, 29, 23, 51, 5, 'Asia/Jakarta'));

        $this->artisan('reminder:send-daily --respect-time')->assertSuccessful();

        $this->assertEquals(2, ReminderLog::where('reminder_id', $sekaliReminder->id)->count());
        $this->assertEquals(1, ReminderLog::where('reminder_id', $bulananAlreadySent->id)->count());

        $sekaliReminder->refresh();
        $this->assertEquals('nonaktif', $sekaliReminder->status);
        $this->assertNull($sekaliReminder->next_run_at);
    }

    public function test_logs_page_pending_counter_includes_active_schedules_waiting_for_cron(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 30, 0, 5, 0, 'Asia/Jakarta'));

        $activeSchedule = Reminder::create([
            'nama_pasien'      => 'Pasien Antrean',
            'nomor_wa'         => '+6281234567899',
            'klaster_id'       => $this->klaster->id,
            'tipe_interval'    => 'sekali',
            'tanggal_spesifik' => '2026-11-30',
            'jam_kirim'        => '00:10:00',
            'next_run_at'      => '2026-11-30 00:10:00',
            'template_pesan'   => 'Halo {nama_pasien}',
            'status'           => 'aktif',
        ]);

        Reminder::create([
            'nama_pasien'    => 'Pasien Nonaktif',
            'nomor_wa'       => '+6281234567800',
            'klaster_id'     => $this->klaster->id,
            'tipe_interval'  => 'bulanan',
            'hari_ke'        => 10,
            'jam_kirim'      => '08:00:00',
            'template_pesan' => 'Halo {nama_pasien}',
            'status'         => 'nonaktif',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.reminders.logs'))
            ->assertOk()
            ->assertViewHas('totalPending', 1);

        $pendingLog = ReminderLog::create([
            'reminder_id'    => $activeSchedule->id,
            'waktu_kirim'    => now(),
            'pesan_terkirim' => 'Menunggu',
            'status'         => 'pending',
            'keterangan'     => null,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.reminders.logs'))
            ->assertOk()
            ->assertViewHas('totalPending', 1);

        $pendingLog->delete();

        Carbon::setTestNow(Carbon::create(2026, 11, 30, 0, 10, 5, 'Asia/Jakarta'));
        $this->artisan('reminder:send-daily --respect-time')->assertSuccessful();

        $this->actingAs($this->admin)
            ->get(route('admin.reminders.logs'))
            ->assertOk()
            ->assertViewHas('totalPending', 0)
            ->assertViewHas('totalSent', 1);
    }

    public function test_reminder_log_displays_simple_gateway_description_instead_of_raw_json(): void
    {
        $reminder = Reminder::create([
            'nama_pasien'    => 'Pasien Log Rapi',
            'nomor_wa'       => '+6281234567890',
            'klaster_id'     => $this->klaster->id,
            'tipe_interval'  => 'bulanan',
            'hari_ke'        => 15,
            'jam_kirim'      => '08:00:00',
            'template_pesan' => 'Halo {nama_pasien}',
            'status'         => 'aktif',
        ]);

        ReminderLog::create([
            'reminder_id'    => $reminder->id,
            'waktu_kirim'    => now(),
            'pesan_terkirim' => 'Tes 1',
            'status'         => 'berhasil',
            'keterangan'     => '{"detail":"success! message in queue","id":[196464425],"status":true}',
        ]);

        ReminderLog::create([
            'reminder_id'    => $reminder->id,
            'waktu_kirim'    => now()->subMinute(),
            'pesan_terkirim' => 'Tes 2',
            'status'         => 'berhasil',
            'keterangan'     => 'Uji Transmisi Manual: {"detail":"success! message in queue","quota":{"628":{"remaining":999}},"tar...',
        ]);

        ReminderLog::create([
            'reminder_id'    => $reminder->id,
            'waktu_kirim'    => now()->subMinutes(2),
            'pesan_terkirim' => 'Tes 3',
            'status'         => 'gagal',
            'keterangan'     => '{"status":false,"reason":"invalid token"}',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reminders.logs'));

        $response->assertOk();
        $response->assertSee('Terkirim ke antrean WhatsApp');
        $response->assertSee('Uji Manual: Terkirim ke antrean WhatsApp');
        $response->assertSee('Token Fonnte tidak valid');
        $response->assertDontSee('success! message in queue');
        $response->assertDontSee('requestid');
    }

    public function test_quick_test_form_autofills_phone_number_when_patient_is_selected(): void
    {
        Reminder::create([
            'nama_pasien'    => 'Pasien Uji Auto Nomor',
            'nomor_wa'       => '+6285156472095',
            'klaster_id'     => $this->klaster->id,
            'tipe_interval'  => 'bulanan',
            'hari_ke'        => 10,
            'jam_kirim'      => '08:00:00',
            'template_pesan' => 'Halo {nama_pasien}',
            'status'         => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reminders.schedules'));

        $response->assertOk();
        $response->assertSee('x-model="quickTestReminderId"', false);
        $response->assertSee('@change="loadQuickTestPatient()"', false);
        $response->assertSee('x-model="quickTestPhone"', false);
        $response->assertSee('+6285156472095');
    }

    public function test_patients_page_renders_valid_edit_modal_payload_without_uncompiled_at_js(): void
    {
        $patient = Reminder::create([
            'nama_pasien'      => 'Ny. "Siti" O\'Connor',
            'nomor_wa'         => '+6281234567890',
            'klaster_id'       => $this->klaster->id,
            'tipe_interval'    => 'sekali',
            'hari_ke'          => null,
            'tanggal_spesifik' => null,
            'jam_kirim'        => '07:30:00',
            'jadwal'           => null,
            'template_pesan'   => "Baris 1 {nama_pasien}\nBaris 2 'kutip'",
            'status'           => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reminders.patients'));

        $response->assertOk();
        $response->assertDontSee('@js(', false);
        $response->assertSee('openEditModal(JSON.parse(', false);
        $response->assertSee(route('admin.reminders.update', $patient), false);
    }

    public function test_schedules_view_renders_upcoming_reminders_as_table_with_klaster_badges(): void
    {
        Reminder::create([
            'nama_pasien'    => 'Bapak Hendra Tabel',
            'nomor_wa'       => '+6281234567899',
            'klaster_id'     => $this->klaster->id,
            'tipe_interval'  => 'bulanan',
            'hari_ke'        => 15,
            'jam_kirim'      => '09:30:00',
            'jadwal'         => 'Setiap Tgl 15',
            'template_pesan' => 'Halo {nama_pasien}',
            'status'         => 'aktif',
            'next_run_at'    => Carbon::create(2026, 12, 30, 9, 30, 0),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reminders.schedules'));

        $response->assertOk();
        $response->assertSeeInOrder([
            'Jadwal Terdekat &amp; Sebaran Klaster',
            'Klaster 2: Pelayanan Ibu &amp; Anak',
            '<table',
            'Pasien',
            'Klaster',
            'Jadwal &amp; Jam',
            'Kirim Berikutnya',
            'Aksi',
            'Bapak Hendra Tabel',
            '+6281234567899',
            'Klaster 2: Pelayanan Ibu &amp; Anak',
            'Setiap Tgl 15',
            '09:30 WIB',
            '30 Dec 2026 09:30',
            'Atur Jadwal',
            '</table>',
        ], false);

        $html = $response->getContent();
        $tableStart = strpos($html, '<table');
        $tableEnd = strpos($html, '</table>', (int) $tableStart);
        $this->assertNotFalse($tableStart);
        $this->assertNotFalse($tableEnd);
        $tableHtml = substr($html, $tableStart, $tableEnd - $tableStart);
        $this->assertStringNotContainsString('rounded-full text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200', $tableHtml);
    }
}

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
}

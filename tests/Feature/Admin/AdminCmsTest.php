<?php

namespace Tests\Feature\Admin;

use App\Models\Feedback;
use App\Models\JadwalBukaPuskesmas;
use App\Models\KlasterILP;
use App\Models\Layanan;
use App\Models\Post;
use App\Models\ProfilPuskesmas;
use App\Models\Reminder;
use App\Models\ReminderLog;
use App\Models\User;
use App\Services\WhatsAppGatewayService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCmsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superadmin;
    protected User $petugas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superadmin = User::factory()->create([
            'nama_lengkap' => 'dr. Super Admin',
            'username'     => 'superadmin',
            'peran'        => 'superadmin',
            'status'       => 'aktif',
        ]);

        $this->petugas = User::factory()->create([
            'nama_lengkap' => 'Petugas Bidan',
            'username'     => 'petugas',
            'peran'        => 'admin',
            'status'       => 'aktif',
        ]);
    }

    public function test_guests_cannot_access_admin_dashboard(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_admin_can_access_dashboard(): void
    {
        $response = $this->actingAs($this->petugas)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Panel Admin');
        $response->assertDontSee('CMS');
        $response->assertSee('Total Post Terbit');
        $response->assertSee('Pasien Reminder');
        $response->assertSee('WA Berhasil Terkirim');
        $response->assertSee('Saran Belum Dibaca');
        $response->assertSee('Konten Terbaru');
        $response->assertSee('Saran Terkini');
        $response->assertSee('Log Reminder Terakhir');
        $response->assertDontSee('>Rincian<', false);
        $response->assertViewHasAll([
            'totalPost',
            'totalPasienReminder',
            'totalWaBerhasil',
            'totalSaranBelumDibaca',
            'kontenTerbaru',
            'saranTerkini',
            'logReminderTerakhir',
        ]);

        $klaster = KlasterILP::create(['nama' => 'Klaster Test Dashboard', 'slug' => 'klaster-test-dashboard']);
        $reminder = Reminder::create([
            'nama_pasien'    => 'Pasien Log Dashboard',
            'nomor_wa'       => '+6281234567890',
            'klaster_id'     => $klaster->id,
            'tipe_interval'  => 'bulanan',
            'hari_ke'        => 10,
            'jam_kirim'      => '08:00:00',
            'template_pesan' => 'Halo {nama_pasien}',
            'status'         => 'aktif',
        ]);
        ReminderLog::create([
            'reminder_id'    => $reminder->id,
            'waktu_kirim'    => now(),
            'pesan_terkirim' => 'Halo Pasien Log Dashboard',
            'status'         => 'berhasil',
            'keterangan'     => 'Uji Transmisi Manual: {"status":true,"detail":"success! message in queue"}',
        ]);

        $withLogs = $this->actingAs($this->petugas)->get('/admin/dashboard');
        $withLogs->assertOk();
        $withLogs->assertSee('Pasien Log Dashboard');
        $withLogs->assertDontSee('>Rincian<', false);
    }

    public function test_admin_can_create_klaster_ilp(): void
    {
        $response = $this->actingAs($this->petugas)->post('/admin/klaster', [
            'nama'      => 'Klaster 2: Pelayanan Ibu dan Anak',
            'deskripsi' => 'Fokus pelayanan kesehatan ibu hamil dan balita',
        ]);

        $response->assertRedirect(route('admin.klaster.index'));
        $this->assertDatabaseHas('klaster_ilp', [
            'nama' => 'Klaster 2: Pelayanan Ibu dan Anak',
        ]);
    }

    public function test_admin_can_create_layanan_poli(): void
    {
        $klaster = KlasterILP::create([
            'nama' => 'Klaster 3: Dewasa',
            'slug' => 'klaster-3-dewasa',
        ]);

        $response = $this->actingAs($this->petugas)->post('/admin/layanan', [
            'nama_poli'      => 'Poli Gigi & Mulut',
            'klaster_id'     => $klaster->id,
            'jadwal_praktik' => 'Senin–Jumat | 08:00–12:00 WIB',
            'tenaga_medis'   => 'drg. Santi Widyajanti',
            'deskripsi'      => 'Pemeriksaan dan penambalan gigi',
            'status'         => 'aktif',
        ]);

        $response->assertRedirect(route('admin.layanan.index'));
        $this->assertDatabaseHas('layanan', [
            'nama_poli' => 'Poli Gigi & Mulut',
        ]);
    }

    public function test_layanan_poli_uses_unified_alur_and_has_no_per_poli_gambar_alur_upload(): void
    {
        Storage::fake('public');

        $klaster = KlasterILP::create([
            'nama' => 'Klaster 2: Ibu & Anak',
            'slug' => 'klaster-2-ibu-anak',
        ]);

        $this->actingAs($this->petugas)
            ->get(route('admin.layanan.create'))
            ->assertOk()
            ->assertDontSee('name="gambar_alur"', false);

        $layanan = Layanan::create([
            'nama_poli'      => 'Poli KIA & KB',
            'slug'           => 'poli-kia-kb',
            'klaster_id'     => $klaster->id,
            'jadwal_praktik' => 'Senin–Jumat | 07:30–12:00 WIB',
            'tenaga_medis'   => 'Bd. Hj. Titin',
            'deskripsi'      => 'Pemeriksaan ibu dan anak',
            'status'         => 'aktif',
        ]);

        $this->actingAs($this->petugas)
            ->get(route('admin.layanan.edit', $layanan))
            ->assertOk()
            ->assertDontSee('name="gambar_alur"', false);

        $this->actingAs($this->petugas)
            ->put(route('admin.layanan.update', $layanan), [
                'nama_poli'      => 'Poli KIA & Imunisasi',
                'klaster_id'     => $klaster->id,
                'jadwal_praktik' => 'Senin–Sabtu | 07:30–12:00 WIB',
                'tenaga_medis'   => 'Bd. Hj. Titin',
                'deskripsi'      => 'Pemeriksaan ibu dan anak',
                'status'         => 'aktif',
                'gambar_alur'    => UploadedFile::fake()->image('alur.png'),
            ])
            ->assertRedirect(route('admin.layanan.index'));

        $layanan->refresh();
        $this->assertEquals('Poli KIA & Imunisasi', $layanan->nama_poli);
        $this->assertNull($layanan->gambar_alur);
        $this->assertEmpty(Storage::disk('public')->allFiles('uploads/layanan'));

        $this->get(route('public.services.show', $layanan->slug))
            ->assertOk()
            ->assertDontSee('Alur Khusus')
            ->assertSee(route('public.services.alur'));

        $this->get(route('public.services.alur'))
            ->assertOk()
            ->assertSee('diagram-alur-pelayanan-cilimus.jpg');
        $this->assertFileExists(public_path('assets/img/diagram-alur-pelayanan-cilimus.jpg'));
    }

    public function test_jadwal_buka_puskesmas_formats_selected_days_and_hours_consistently(): void
    {
        $seninSabtu = new JadwalBukaPuskesmas([
            'hari'      => ['sabtu', 'senin', 'rabu', 'selasa', 'kamis'],
            'jam_buka'  => '07:30',
            'jam_tutup' => '11:30',
            'is_24_jam' => false,
        ]);
        $this->assertEquals('Senin – Kamis & Sabtu', $seninSabtu->formatHariLabel());
        $this->assertEquals('07:30 – 11:30 WIB', $seninSabtu->formatJamLabel());

        $seninRabuJumat = new JadwalBukaPuskesmas([
            'hari'      => ['jumat', 'senin', 'rabu'],
            'jam_buka'  => '08:00',
            'jam_tutup' => '12:00',
            'is_24_jam' => false,
        ]);
        $this->assertEquals('Senin, Rabu & Jumat', $seninRabuJumat->formatHariLabel());
        $this->assertEquals('08:00 – 12:00 WIB', $seninRabuJumat->formatJamLabel());

        $seninJumat = new JadwalBukaPuskesmas([
            'hari'      => ['senin', 'selasa', 'rabu', 'kamis', 'jumat'],
            'jam_buka'  => '08:00',
            'jam_tutup' => '14:00',
            'is_24_jam' => false,
        ]);
        $this->assertEquals('Senin – Jumat', $seninJumat->formatHariLabel());

        $semuaHari = new JadwalBukaPuskesmas([
            'hari'      => array_keys(JadwalBukaPuskesmas::DAYS),
            'is_24_jam' => true,
        ]);
        $this->assertEquals('Setiap Hari', $semuaHari->formatHariLabel());
        $this->assertEquals('24 Jam Non-Stop', $semuaHari->formatJamLabel());
    }

    public function test_admin_can_create_update_and_delete_jadwal_buka_by_days_and_hours(): void
    {
        $indexResponse = $this->actingAs($this->petugas)->get(route('admin.layanan.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Jadwal Buka Puskesmas');
        $indexResponse->assertSee('Tambah Jadwal Buka');
        $indexResponse->assertSeeInOrder([
            'Jadwal Buka Puskesmas',
            'Daftar Layanan &amp; Poliklinik',
            'Tambah Poliklinik Baru',
        ], false);
        $indexResponse->assertSee('Senin – Kamis', false);
        $indexResponse->assertSee('07:30 – 11:00 WIB');
        $indexResponse->assertSee('Jumat &amp; Sabtu', false);
        $indexResponse->assertSee('07:30 – 10:00 WIB');

        $this->actingAs($this->petugas)
            ->from(route('admin.layanan.index'))
            ->post(route('admin.layanan.jadwal-buka.store'), [
                'kategori'  => 'rawat_jalan',
                'hari'      => [],
                'jam_buka'  => '12:00',
                'jam_tutup' => '10:00',
            ])
            ->assertRedirect(route('admin.layanan.index'))
            ->assertSessionHasErrors(['kategori', 'hari', 'jam_tutup']);

        $this->actingAs($this->petugas)
            ->post(route('admin.layanan.jadwal-buka.store'), [
                'kategori'   => 'loket',
                'hari'       => ['senin', 'rabu', 'jumat'],
                'jam_buka'   => '08:00',
                'jam_tutup'  => '12:30',
                'keterangan' => 'Loket Khusus Sore',
                'urutan'     => 4,
            ])
            ->assertRedirect(route('admin.layanan.index'));

        $created = JadwalBukaPuskesmas::where('keterangan', 'Loket Khusus Sore')->firstOrFail();
        $this->assertEquals(['senin', 'rabu', 'jumat'], $created->hari);

        $this->get(route('public.services.alur'))
            ->assertOk()
            ->assertSee('Jadwal Pendaftaran')
            ->assertSee('UGD &amp; Persalinan (PONED)', false)
            ->assertDontSee('Pelayanan Rawat Jalan &amp; TU', false)
            ->assertSee('Senin, Rabu &amp; Jumat', false)
            ->assertSee('08:00 – 12:30 WIB')
            ->assertSee('Loket Khusus Sore');

        $this->get(route('public.services.index'))
            ->assertOk()
            ->assertSee('Senin, Rabu &amp; Jumat: 08:00 – 12:30 WIB', false);

        $pendaftaran = JadwalBukaPuskesmas::where('kategori', 'loket')->orderBy('urutan')->firstOrFail();
        $this->actingAs($this->petugas)
            ->put(route('admin.layanan.jadwal-buka.update', $pendaftaran), [
                'kategori'   => 'loket',
                'hari'       => ['senin', 'selasa', 'rabu', 'kamis'],
                'jam_buka'   => '07:45',
                'jam_tutup'  => '14:15',
                'keterangan' => 'Pendaftaran Diperbarui',
                'urutan'     => 1,
            ])
            ->assertRedirect(route('admin.layanan.index'));

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Senin – Kamis:')
            ->assertSee('07:45 – 14:15 WIB');

        $this->get(route('public.feedback.index'))
            ->assertOk()
            ->assertSee('Senin – Kamis: 07:45 – 14:15 WIB');

        $this->actingAs($this->petugas)
            ->delete(route('admin.layanan.jadwal-buka.destroy', $created))
            ->assertRedirect(route('admin.layanan.index'));

        $this->assertDatabaseMissing('jadwal_buka_puskesmas', ['id' => $created->id]);
    }

    public function test_admin_can_view_posts_index_with_filters(): void
    {
        $klaster = KlasterILP::create(['nama' => 'Klaster 1: Manajemen', 'slug' => 'klaster-1']);
        Post::create([
            'judul' => 'Berita Kegiatan 1',
            'tipe' => 'berita',
            'status' => 'published',
            'isi' => 'Konten berita 1',
            'klaster_id' => $klaster->id,
            'admin_id' => $this->petugas->id,
        ]);
        Post::create([
            'judul' => 'Laporan Akuntabilitas Tahunan',
            'tipe' => 'laporan',
            'status' => 'draft',
            'isi' => 'Konten laporan tahunan',
            'admin_id' => $this->petugas->id,
        ]);

        $response = $this->actingAs($this->petugas)->get('/admin/posts');
        $response->assertStatus(200);
        $response->assertSee('Kelola Informasi');
        $response->assertSee('Berita Kegiatan 1');
        $response->assertSee('Laporan Akuntabilitas Tahunan');

        // Test filter search
        $searchResponse = $this->actingAs($this->petugas)->get('/admin/posts?search=Akuntabilitas');
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('Laporan Akuntabilitas Tahunan');
        $searchResponse->assertDontSee('Berita Kegiatan 1');

        // Test filter tipe
        $tipeResponse = $this->actingAs($this->petugas)->get('/admin/posts?tipe=berita');
        $tipeResponse->assertStatus(200);
        $tipeResponse->assertSee('Berita Kegiatan 1');
        $tipeResponse->assertDontSee('Laporan Akuntabilitas Tahunan');
    }

    public function test_admin_can_view_post_create_and_edit_page(): void
    {
        $createResponse = $this->actingAs($this->petugas)->get('/admin/posts/create');
        $createResponse->assertStatus(200);
        $createResponse->assertSee('Tambah Konten Baru');
        $createResponse->assertSee('Laporan Program');

        $post = Post::create([
            'judul' => 'Post Untuk Diedit',
            'tipe' => 'berita',
            'status' => 'published',
            'isi' => 'Isi awal postingan',
            'admin_id' => $this->petugas->id,
        ]);

        $editResponse = $this->actingAs($this->petugas)->get('/admin/posts/' . $post->id . '/edit');
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Ubah Data Konten Publikasi');
        $editResponse->assertSee('Post Untuk Diedit');
    }

    public function test_admin_can_create_post(): void
    {
        $response = $this->actingAs($this->petugas)->post('/admin/posts', [
            'judul'  => 'Penyuluhan Kesehatan Balita Posyandu Melati',
            'tipe'   => 'berita',
            'status' => 'published',
            'isi'    => '<p>Uraian kegiatan posyandu dan penyuluhan gizi seimbang.</p>',
        ]);

        $response->assertRedirect(route('admin.posts.index'));
        $this->assertDatabaseHas('posts', [
            'judul' => 'Penyuluhan Kesehatan Balita Posyandu Melati',
        ]);
    }

    public function test_admin_can_create_laporan_with_pdf_and_thumbnail_upload(): void
    {
        Storage::fake('public');

        $thumbnail = UploadedFile::fake()->image('cover.jpg', 600, 400);
        $pdf = UploadedFile::fake()->create('laporan.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->petugas)->post('/admin/posts', [
            'judul'          => 'Laporan Tahunan SPJ BOK 2026',
            'tipe'           => 'laporan',
            'status'         => 'published',
            'isi'            => '<p>Rincian realisasi anggaran dan serapan program.</p>',
            'periode_bulan'  => 'Oktober',
            'periode_tahun'  => 2026,
            'foto_thumbnail' => $thumbnail,
            'file_pdf'       => $pdf,
        ]);

        $response->assertRedirect(route('admin.posts.index'));

        $post = Post::where('judul', 'Laporan Tahunan SPJ BOK 2026')->first();
        $this->assertNotNull($post);
        $this->assertEquals('laporan', $post->tipe);
        $this->assertEquals('Oktober', $post->periode_bulan);
        $this->assertEquals(2026, $post->periode_tahun);
        $this->assertNotNull($post->foto_thumbnail);
        $this->assertNotNull($post->file_pdf);

        Storage::disk('public')->assertExists($post->foto_thumbnail);
        Storage::disk('public')->assertExists($post->file_pdf);
    }

    public function test_admin_can_create_agenda_post(): void
    {
        $response = $this->actingAs($this->petugas)->post('/admin/posts', [
            'judul'           => 'Senam Lansia dan Skrining PTM Ciawigebang',
            'tipe'            => 'agenda',
            'status'          => 'published',
            'isi'             => '<p>Jadwal rutin senam kebugaran lansia.</p>',
            'waktu_kegiatan'  => '2026-10-30 08:00:00',
            'lokasi_kegiatan' => 'Balai Pertemuan Desa Ciawigebang',
            'sasaran_peserta' => 'Warga pra-lansia dan lansia 55+ tahun',
        ]);

        $response->assertRedirect(route('admin.posts.index'));

        $this->assertDatabaseHas('posts', [
            'judul'           => 'Senam Lansia dan Skrining PTM Ciawigebang',
            'tipe'            => 'agenda',
            'lokasi_kegiatan' => 'Balai Pertemuan Desa Ciawigebang',
            'sasaran_peserta' => 'Warga pra-lansia dan lansia 55+ tahun',
        ]);
    }

    public function test_admin_can_update_and_delete_post(): void
    {
        $post = Post::create([
            'judul'    => 'Judul Awal',
            'tipe'     => 'berita',
            'status'   => 'draft',
            'isi'      => 'Konten awal',
            'admin_id' => $this->petugas->id,
        ]);

        // Update post
        $updateResponse = $this->actingAs($this->petugas)->put('/admin/posts/' . $post->id, [
            'judul'  => 'Judul Yang Diperbarui',
            'tipe'   => 'berita',
            'status' => 'published',
            'isi'    => 'Konten yang sudah direvisi',
        ]);

        $updateResponse->assertRedirect(route('admin.posts.index'));
        $this->assertDatabaseHas('posts', [
            'id'     => $post->id,
            'judul'  => 'Judul Yang Diperbarui',
            'status' => 'published',
        ]);

        // Delete post
        $deleteResponse = $this->actingAs($this->petugas)->delete('/admin/posts/' . $post->id);
        $deleteResponse->assertRedirect(route('admin.posts.index'));
        $this->assertDatabaseMissing('posts', [
            'id' => $post->id,
        ]);
    }

    public function test_post_auto_slug_prevents_duplicate_collision(): void
    {
        $this->actingAs($this->petugas)->post('/admin/posts', [
            'judul'  => 'Penyuluhan DBD',
            'tipe'   => 'berita',
            'status' => 'published',
            'isi'    => 'Konten satu',
        ]);

        $this->actingAs($this->petugas)->post('/admin/posts', [
            'judul'  => 'Penyuluhan DBD',
            'tipe'   => 'berita',
            'status' => 'published',
            'isi'    => 'Konten dua',
        ]);

        $posts = Post::where('judul', 'Penyuluhan DBD')->get();
        $this->assertCount(2, $posts);
        $this->assertNotEquals($posts[0]->slug, $posts[1]->slug);
    }

    public function test_admin_can_view_and_update_feedback(): void
    {
        $feedback = Feedback::create([
            'nama_pengirim' => 'Warga Cilimus',
            'kontak'        => '081234567890',
            'subjek'        => 'Pelayanan Ramah',
            'isi_pesan'     => 'Petugas melayani dengan sangat cepat dan ramah.',
            'status'        => 'baru',
        ]);

        $indexResponse = $this->actingAs($this->petugas)->get(route('admin.saran.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Total Masukan');
        $indexResponse->assertSee('Belum Dibaca');
        $indexResponse->assertSee('Sudah Ditindaklanjuti');
        $indexResponse->assertSee('Warga Cilimus');
        $indexResponse->assertSee('Pelayanan Ramah');

        $feedbackResponse = $this->actingAs($this->petugas)->get(route('admin.feedback.index'));
        $feedbackResponse->assertStatus(200);

        $response = $this->actingAs($this->petugas)->get('/admin/saran/' . $feedback->id);
        $response->assertStatus(200);

        // Status automatically marks as dibaca when opened
        $this->assertDatabaseHas('feedbacks', [
            'id'     => $feedback->id,
            'status' => 'dibaca',
        ]);

        // Staf updates to selesai
        $patchResponse = $this->actingAs($this->petugas)->patch('/admin/saran/' . $feedback->id . '/read', [
            'status'           => 'selesai',
            'catatan_internal' => 'Sudah diteruskan ke kepala puskesmas.',
        ]);

        $patchResponse->assertRedirect();
        $this->assertDatabaseHas('feedbacks', [
            'id'               => $feedback->id,
            'status'           => 'selesai',
            'catatan_internal' => 'Sudah diteruskan ke kepala puskesmas.',
        ]);

        // Delete feedback
        $deleteResponse = $this->actingAs($this->petugas)->delete('/admin/saran/' . $feedback->id);
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('feedbacks', [
            'id' => $feedback->id,
        ]);
    }

    public function test_superadmin_can_manage_users(): void
    {
        $response = $this->actingAs($this->superadmin)->get('/admin/users');
        $response->assertStatus(200);
        $response->assertSee('Manajemen Akun Pengelola');
        $response->assertDontSee('CMS');
        $response->assertSee('Superadmin');
        $response->assertSee('Tambah Akun Baru');
        $response->assertDontSee('+ Tambah Akun Baru');

        // Create new user
        $createResponse = $this->actingAs($this->superadmin)->post('/admin/users', [
            'nama_lengkap' => 'Petugas Baru',
            'username'     => 'petugas_baru',
            'email'        => 'petugas_baru@puskesmascilimus.id',
            'password'     => 'password123',
            'peran'        => 'admin',
            'status'       => 'aktif',
        ]);

        $createResponse->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'username' => 'petugas_baru',
        ]);

        $newUser = User::where('username', 'petugas_baru')->first();

        // Update user
        $updateResponse = $this->actingAs($this->superadmin)->put('/admin/users/' . $newUser->id, [
            'nama_lengkap' => 'Petugas Baru Diedit',
            'username'     => 'petugas_baru',
            'email'        => 'petugas_baru@puskesmascilimus.id',
            'peran'        => 'admin',
            'status'       => 'nonaktif',
        ]);

        $updateResponse->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'id'           => $newUser->id,
            'nama_lengkap' => 'Petugas Baru Diedit',
            'status'       => 'nonaktif',
        ]);

        // Prevent superadmin from deleting own account
        $deleteSelfResponse = $this->actingAs($this->superadmin)->delete('/admin/users/' . $this->superadmin->id);
        $deleteSelfResponse->assertSessionHas('error');
        $this->assertDatabaseHas('users', [
            'id' => $this->superadmin->id,
        ]);

        // Delete other user
        $deleteOtherResponse = $this->actingAs($this->superadmin)->delete('/admin/users/' . $newUser->id);
        $deleteOtherResponse->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', [
            'id' => $newUser->id,
        ]);
    }

    public function test_regular_admin_is_forbidden_from_managing_users(): void
    {
        $response = $this->actingAs($this->petugas)->get('/admin/users');

        $response->assertStatus(403);
    }

    public function test_admin_layout_renders_sidebar_and_topbar_components(): void
    {
        Feedback::create([
            'nama_pengirim' => 'Warga Cilimus',
            'kontak'        => '08123456789',
            'subjek'        => 'Pelayanan Ramah',
            'isi_pesan'     => 'Pelayanan di poli umum sangat cepat dan memuaskan.',
            'status'        => 'baru',
        ]);

        $response = $this->actingAs($this->petugas)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Panel Admin');
        $response->assertSee('UPTD Puskesmas Cilimus');
        $response->assertSee(route('admin.dashboard'));
        $response->assertSee(route('admin.posts.index'));
        $response->assertSee(route('admin.clusters.index'));
        $response->assertSee(route('admin.layanan.index'));
        $response->assertSee(route('admin.profil.edit'));
        $response->assertSee(route('admin.reminders.patients'));
        $response->assertSee(route('admin.reminders.schedules'));
        $response->assertSee(route('admin.reminders.logs'));
        $response->assertSee(route('admin.saran.index'));
        $response->assertDontSee('Sistem Normal');
        $response->assertDontSee('Sistem Online');
        $response->assertDontSee('Standar ILP Kemenkes RI');
        $response->assertSee(route('admin.logout'));
        $response->assertSee('toggleSidebar()', false);
        $response->assertSee('data-admin-sidebar', false);
        $response->assertSee('data-admin-main', false);
        $response->assertSee('data-admin-profile', false);

        // Profil admin hanya tampil 1 kali di topbar kanan atas tanpa avatar bulat, tidak duplikat di sidebar
        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'data-admin-profile'));
        $this->assertStringNotContainsString('w-8 h-8 rounded-full bg-[#2E7D32] text-white', $html);
        $asideEnd = strpos($html, '</aside>');
        $this->assertNotFalse($asideEnd);
        $sidebarHtml = substr($html, 0, $asideEnd);
        $this->assertStringNotContainsString('Petugas Bidan', $sidebarHtml);
        $this->assertStringContainsString('Petugas Bidan', substr($html, $asideEnd));

        // Regular admin should not see user management link
        $response->assertDontSee(route('admin.users.index'));
    }

    public function test_superadmin_sees_kelola_akun_in_sidebar(): void
    {
        $response = $this->actingAs($this->superadmin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee(route('admin.users.index'));
        $response->assertSee('Superadmin only');
    }

    public function test_admin_can_logout_via_admin_logout_route(): void
    {
        $this->actingAs($this->petugas);
        $this->assertAuthenticated();

        $response = $this->post(route('admin.logout'));

        $this->assertGuest();
        $response->assertRedirect(route('admin.login'));
    }

    public function test_guest_can_render_admin_login_screen(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertStatus(200);
        $response->assertSee('Portal Pengelola');
        $response->assertSee('UPTD Puskesmas Cilimus — Backoffice');
        $response->assertSee('Melayani dengan Sepenuh Hati');
        $response->assertSee('Masuk ke Dashboard');
        $response->assertDontSee('Integrasi SATUSEHAT');
        $response->assertDontSee('Integrasi Layanan Primer (ILP) Klaster 1 - 5');
        $response->assertDontSee('Rekam Medis Elektronik (RME) Terenkripsi');
        $response->assertDontSee('Sistem Terakreditasi Paripurna Kemenkes RI');
    }

    public function test_authenticated_admin_is_redirected_to_dashboard_from_login_screen(): void
    {
        $response = $this->actingAs($this->petugas)->get(route('admin.login'));

        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_authenticate_via_admin_login_with_valid_credentials(): void
    {
        $response = $this->post(route('admin.login'), [
            'username' => 'petugas',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_cannot_authenticate_with_invalid_credentials(): void
    {
        $response = $this->from(route('admin.login'))->post(route('admin.login'), [
            'username' => 'petugas',
            'password' => 'wrongpassword',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('login_error');
    }

    public function test_admin_login_is_rate_limited_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from(route('admin.login'))->post(route('admin.login'), [
                'username' => 'petugas_limit',
                'password' => 'wrongpassword',
            ]);
        }

        $response = $this->from(route('admin.login'))->post(route('admin.login'), [
            'username' => 'petugas_limit',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('login_error');
        $this->assertTrue(str_contains(session('errors')->first('login_error'), 'Terlalu banyak percobaan login'));
    }

    public function test_whatsapp_gateway_service_sends_message(): void
    {
        $gateway = app(WhatsAppGatewayService::class);
        $result = $gateway->sendMessage('+6281234567890', 'Pesan Uji Coba');

        $this->assertTrue($result['success']);
        $this->assertIsArray($result['response']);
    }

    public function test_reminder_send_daily_command_processes_active_schedules(): void
    {
        $klaster = KlasterILP::create(['nama' => 'Klaster 2: Ibu & Anak', 'slug' => 'klaster-2-kia']);
        $todayDay = (int) now()->format('j');

        $reminder = Reminder::create([
            'nama_pasien'      => 'Ibu Ani',
            'nomor_wa'         => '+6281234567891',
            'klaster_id'       => $klaster->id,
            'tipe_interval'    => 'bulanan',
            'hari_ke'          => $todayDay,
            'jam_kirim'        => '08:00:00',
            'template_pesan'   => 'Halo {nama_pasien}, jadwal kontrol pada {tanggal} di {nama_puskesmas}.',
            'status'           => 'aktif',
        ]);

        $this->artisan('reminder:send-daily')
            ->expectsOutputToContain('Menjalankan pengiriman pesan WhatsApp')
            ->assertSuccessful();

        $this->assertDatabaseHas('reminder_logs', [
            'reminder_id' => $reminder->id,
            'status'      => 'berhasil',
        ]);

        $log = ReminderLog::where('reminder_id', $reminder->id)->first();
        $this->assertStringContainsString('Ibu Ani', $log->pesan_terkirim);
        $this->assertStringContainsString('UPTD Puskesmas Cilimus', $log->pesan_terkirim);
    }

    public function test_admin_can_view_patients_tab_and_register_new_patient(): void
    {
        $klaster = KlasterILP::create(['nama' => 'Klaster 3: Dewasa', 'slug' => 'klaster-3']);

        $response = $this->actingAs($this->petugas)->get(route('admin.reminders.patients'));
        $response->assertStatus(200);
        $response->assertSee('Daftar Pasien Reminder WhatsApp');
        $response->assertSee('Tambah Pasien Baru');
        $response->assertDontSee('+ Daftarkan Pasien Baru');

        $storeResponse = $this->actingAs($this->petugas)->post(route('admin.reminders.storePatient'), [
            'nama_pasien'    => 'Bapak Budi Santoso',
            'nomor_wa'       => '081298765432',
            'klaster_id'     => $klaster->id,
            'tipe_interval'  => 'bulanan',
            'hari_ke'        => 15,
            'jam_kirim'      => '08:00',
            'template_pesan' => 'Mengingatkan kontrol rutin Prolanis Bpk {nama_pasien}.',
            'status'         => 'aktif',
        ]);

        $storeResponse->assertRedirect(route('admin.reminders.patients'));
        $this->assertDatabaseHas('reminders', [
            'nama_pasien' => 'Bapak Budi Santoso',
            'nomor_wa'    => '+6281298765432',
            'status'      => 'aktif',
        ]);
    }

    public function test_admin_can_view_schedules_tab_and_store_schedule(): void
    {
        $klaster = KlasterILP::create(['nama' => 'Klaster 4: P2P', 'slug' => 'klaster-4']);

        $response = $this->actingAs($this->petugas)->get(route('admin.reminders.schedules'));
        $response->assertStatus(200);
        $response->assertSee('Jadwal & Template Reminder WhatsApp');
        $response->assertDontSee('+ Buat Jadwal Baru');

        $storeResponse = $this->actingAs($this->petugas)->post(route('admin.reminders.storeSchedule'), [
            'nama_pasien'      => 'Pasien TB 01',
            'nomor_wa'         => '+628555123456',
            'klaster_id'       => $klaster->id,
            'tipe_interval'    => 'bulanan',
            'hari_ke'          => 10,
            'jam_kirim'        => '09:00',
            'template_pesan'   => 'Pengingat minum obat OAT {nama_pasien}.',
            'status'           => 'aktif',
        ]);

        $storeResponse->assertRedirect(route('admin.reminders.schedules'));
        $this->assertDatabaseHas('reminders', [
            'nama_pasien' => 'Pasien TB 01',
            'nomor_wa'    => '+628555123456',
        ]);
    }

    public function test_admin_can_send_test_whatsapp_message(): void
    {
        $klaster = KlasterILP::create(['nama' => 'Klaster Umum', 'slug' => 'klaster-umum']);
        $reminder = Reminder::create([
            'nama_pasien'    => 'Uji Coba Pasien',
            'nomor_wa'       => '+628999888777',
            'klaster_id'     => $klaster->id,
            'template_pesan' => 'Pesan uji {nama_pasien}',
            'status'         => 'aktif',
        ]);

        $response = $this->actingAs($this->petugas)->post(route('admin.reminders.sendTest'), [
            'reminder_id'  => $reminder->id,
            'target_phone' => '+628999888777',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('reminder_logs', [
            'reminder_id' => $reminder->id,
            'status'      => 'berhasil',
        ]);
    }

    public function test_admin_can_view_logs_tab_and_retry_failed_transmission(): void
    {
        $klaster = KlasterILP::create(['nama' => 'Klaster 2', 'slug' => 'klaster-2-log']);
        $reminder = Reminder::create([
            'nama_pasien'    => 'Pasien Gagal Test',
            'nomor_wa'       => '+628111222333',
            'klaster_id'     => $klaster->id,
            'template_pesan' => 'Pesan pengingat kontrol',
            'status'         => 'aktif',
        ]);

        $log = ReminderLog::create([
            'reminder_id'    => $reminder->id,
            'waktu_kirim'    => now()->subDay(),
            'pesan_terkirim' => 'Pesan pengingat kontrol',
            'status'         => 'gagal',
            'keterangan'     => 'Koneksi timeout',
        ]);

        $response = $this->actingAs($this->petugas)->get(route('admin.reminders.logs'));
        $response->assertStatus(200);
        $response->assertSee('Riwayat Pengiriman Reminder WhatsApp');
        $response->assertSee('Pasien Gagal Test');
        $response->assertSee('Kirim Ulang');

        // Test retry
        $retryResponse = $this->actingAs($this->petugas)->post(route('admin.reminders.retry', $log->id));
        $retryResponse->assertRedirect();

        $log->refresh();
        $this->assertEquals('berhasil', $log->status);
    }

    public function test_admin_can_export_logs_to_excel_and_pdf(): void
    {
        $excelResponse = $this->actingAs($this->petugas)->get(route('admin.reminders.export.excel'));
        $excelResponse->assertStatus(200);
        $this->assertEquals('text/csv; charset=UTF-8', $excelResponse->headers->get('content-type'));

        $pdfResponse = $this->actingAs($this->petugas)->get(route('admin.reminders.export.pdf'));
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertSee('Laporan Rekapitulasi Riwayat Pengiriman Reminder WhatsApp');
    }

    public function test_admin_pages_render_consistent_tambah_edit_and_hapus_buttons(): void
    {
        $klaster = KlasterILP::create(['nama' => 'Klaster Uji', 'slug' => 'klaster-uji']);

        Layanan::create([
            'nama_poli'      => 'Poli Uji',
            'slug'           => 'poli-uji',
            'klaster_id'     => $klaster->id,
            'jadwal_praktik' => 'Senin 08:00',
            'status'         => 'aktif',
        ]);

        Post::create([
            'judul'      => 'Post Uji Konsistensi',
            'tipe'       => 'berita',
            'status'     => 'published',
            'isi'        => 'Konten uji',
            'klaster_id' => $klaster->id,
            'admin_id'   => $this->petugas->id,
        ]);

        Reminder::create([
            'nama_pasien'    => 'Pasien Uji Tombol',
            'nomor_wa'       => '+628123450001',
            'klaster_id'     => $klaster->id,
            'template_pesan' => 'Halo',
            'status'         => 'aktif',
        ]);

        foreach ([
            ['route' => 'admin.klaster.index', 'add' => 'Tambah Klaster Baru'],
            ['route' => 'admin.layanan.index', 'add' => 'Tambah Poliklinik Baru'],
            ['route' => 'admin.posts.index', 'add' => 'Tambah Konten Baru'],
            ['route' => 'admin.reminders.patients', 'add' => 'Tambah Pasien Baru'],
        ] as $page) {
            $res = $this->actingAs($this->petugas)->get(route($page['route']));
            $res->assertOk();
            $res->assertSee($page['add']);
            $res->assertSee('>Edit</span>', false);
            $res->assertSee('>Hapus</span>', false);
            $res->assertDontSee('>Ubah<', false);
        }

        $usersRes = $this->actingAs($this->superadmin)->get(route('admin.users.index'));
        $usersRes->assertOk();
        $usersRes->assertSee('Tambah Akun Baru');
        $usersRes->assertSee('>Edit</span>', false);
        $usersRes->assertSee('>Hapus</span>', false);
    }

    public function test_admin_pages_render_only_single_topbar_breadcrumb(): void
    {
        $routes = [
            'admin.dashboard',
            'admin.posts.index',
            'admin.klaster.index',
            'admin.layanan.index',
            'admin.profil.edit',
            'admin.pegawai.index',
            'admin.carousel.index',
            'admin.saran.index',
            'admin.reminders.patients',
            'admin.reminders.schedules',
            'admin.reminders.logs',
        ];

        foreach ($routes as $routeName) {
            $res = $this->actingAs($this->petugas)->get(route($routeName));
            $res->assertOk();
            $html = $res->getContent();
            $this->assertSame(1, substr_count($html, 'aria-label="Breadcrumb"'), "Duplicate breadcrumb nav on {$routeName}");
            $this->assertSame(1, substr_count($html, 'Admin Portal'), "Duplicate Admin Portal label on {$routeName}");
        }

        $carouselRes = $this->actingAs($this->petugas)->get(route('admin.carousel.index'));
        $carouselRes->assertOk();
        $carouselRes->assertSee('Kelola Carousel Beranda');

        $usersRes = $this->actingAs($this->superadmin)->get(route('admin.users.index'));
        $usersRes->assertOk();
        $this->assertSame(1, substr_count($usersRes->getContent(), 'aria-label="Breadcrumb"'));
        $this->assertSame(1, substr_count($usersRes->getContent(), 'Admin Portal'));
    }

    public function test_public_home_does_not_render_removed_hero_badge(): void
    {
        $response = $this->get(route('public.home'));

        $response->assertOk();
        $response->assertDontSee('currentSlide.badge', false);
        $response->assertDontSee('Portal Layanan Publik Resmi Kabupaten Kuningan');
        $response->assertDontSee('Integrasi Layanan Primer (ILP) Kemenkes RI');
    }

    public function test_public_pages_do_not_render_removed_accreditation_and_wbk_tags(): void
    {
        foreach ([
            'public.home',
            'public.profile.index',
            'public.services.index',
            'public.feedback.index',
        ] as $routeName) {
            $response = $this->get(route($routeName));
            $response->assertOk();
            $response->assertDontSee('Akreditasi Paripurna Kemenkes RI');
            $response->assertDontSee('Wilayah Bebas dari Korupsi (WBK)');
            $response->assertDontSee('Standar Akreditasi Paripurna');
            $response->assertDontSee('Akreditasi Paripurna');
        }
    }

    public function test_public_topbar_renders_official_instagram_and_facebook_links(): void
    {
        $response = $this->get(route('public.home'));

        $response->assertOk();
        $response->assertSee('https://www.instagram.com/_puskesmascilimus/', false);
        $response->assertSee('https://web.facebook.com/puskesmas.cilimus.1', false);
        $response->assertSee('https://www.tiktok.com/@pkmcilimusceria', false);
        $response->assertSee('TikTok Puskesmas Cilimus');
        $response->assertDontSee('YouTube Puskesmas Cilimus');
    }

    public function test_public_pages_do_not_double_escape_html_entities(): void
    {
        foreach ([
            'public.home',
            'public.profile.index',
            'public.profile.visi-misi',
            'public.profile.struktur',
            'public.profile.wilayah',
            'public.profile.fasilitas',
            'public.services.index',
            'public.services.alur',
            'public.posts.index',
            'public.feedback.index',
        ] as $routeName) {
            $response = $this->get(route($routeName));
            $response->assertOk();
            $response->assertDontSee('&amp;amp;', false);
            $response->assertDontSee('&amp;quot;', false);
            $response->assertDontSee('&amp;lt;', false);
            $response->assertDontSee('&amp;gt;', false);
        }

        $this->get(route('public.profile.visi-misi'))
            ->assertOk()
            ->assertSee('Visi, Misi &amp; Tata Nilai', false)
            ->assertDontSee('Visi, Misi &amp;amp; Tata Nilai', false);
    }

    public function test_public_profile_pages_do_not_render_removed_strategic_and_rpjmd_tags(): void
    {
        foreach ([
            'public.profile.visi-misi',
            'public.profile.struktur',
            'public.profile.wilayah',
            'public.profile.fasilitas',
        ] as $routeName) {
            $response = $this->get(route($routeName));
            $response->assertOk();
            $response->assertDontSee('Pedoman Strategis Organisasi');
            $response->assertDontSee('Selaras RPJMD Daerah');
            $response->assertDontSee('Transformasi Kemenkes RI');
        }
    }

    public function test_public_banner_headers_do_not_render_removed_pill_tags(): void
    {
        $this->get(route('public.services.index'))
            ->assertOk()
            ->assertDontSee('Integrasi Pelayanan Primer (ILP)');

        $this->get(route('public.posts.index'))
            ->assertOk()
            ->assertDontSee('Portal Transparansi');

        $this->get(route('public.feedback.index'))
            ->assertOk()
            ->assertDontSee('Layanan Aspirasi')
            ->assertDontSee('Responsif, Transparan');

        $this->get(route('public.services.alur'))
            ->assertOk()
            ->assertDontSee('Standar Pelayanan Publik')
            ->assertDontSee('Ramah, Cepat')
            ->assertDontSee('Tersedia Pembayaran Non-Tunai QRIS Resmi')
            ->assertDontSee('TUNAI / QRIS');
    }

    public function test_public_pages_display_updated_hotline_number(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('(0232) 614403')
            ->assertDontSee('(0232) 8611118');

        $this->get(route('public.feedback.index'))
            ->assertOk()
            ->assertSee('(0232) 614403')
            ->assertDontSee('(0232) 8611118');
    }

    public function test_public_home_displays_layanan_poliklinik_without_unggulan_label_max_4(): void
    {
        $klaster = KlasterILP::create(['nama' => 'Klaster Poli Uji', 'slug' => 'klaster-poli-uji']);

        for ($i = 1; $i <= 5; $i++) {
            Layanan::create([
                'nama_poli'      => "Poli Uji {$i}",
                'slug'           => "poli-uji-{$i}",
                'klaster_id'     => $klaster->id,
                'jadwal_praktik' => 'Senin–Kamis | 07:30–11:00 WIB',
                'status'         => 'aktif',
            ]);
        }

        $response = $this->get(route('public.home'));

        $response->assertOk();
        $response->assertSee('Layanan Poliklinik');
        $response->assertDontSee('Layanan Poliklinik Unggulan');
        $response->assertDontSee('Unggulan');
        $response->assertViewHas('layananList', fn ($items): bool => $items->count() === 4);
    }

    public function test_public_home_uses_dot_indicators_instead_of_text_tags_for_carousel(): void
    {
        $response = $this->get(route('public.home'));

        $response->assertOk();
        $response->assertDontSee('slide.tag', false);
        $response->assertDontSee('01 Gedung Utama');
        $response->assertDontSee('02 Klaster Siklus Hidup');
        $response->assertDontSee('03 UGD & PONED 24 Jam');
        $response->assertSee('aria-label="Indikator slide carousel"', false);
        $response->assertSee('w-2.5 h-2.5 rounded-full', false);
    }

    public function test_public_contact_cards_do_not_render_emojis(): void
    {
        $response = $this->get(route('public.feedback.index'));

        $response->assertOk();
        $response->assertSee('Alamat Lengkap');
        $response->assertSee('Telepon &amp; WhatsApp', false);
        $response->assertSee('Email &amp; Jam Kerja Loket', false);
        $response->assertDontSee('📍');
        $response->assertDontSee('📞');
        $response->assertDontSee('📧');
    }

    public function test_dead_admin_routes_are_disabled_and_saran_show_has_no_nested_forms(): void
    {
        foreach ([
            'admin.posts.show',
            'admin.klaster.show',
            'admin.layanan.show',
            'admin.pegawai.show',
            'admin.carousel.show',
            'admin.users.create',
            'admin.users.edit',
            'admin.users.show',
        ] as $routeName) {
            $this->assertFalse(\Illuminate\Support\Facades\Route::has($routeName), "Route {$routeName} should not be registered.");
        }

        $saran = Feedback::create([
            'nama_pengirim' => 'Warga Uji Form',
            'kontak'        => '081234567899',
            'subjek'        => 'Uji Hapus Saran',
            'isi_pesan'     => 'Memastikan form hapus terpisah.',
            'status'        => 'baru',
        ]);

        $res = $this->actingAs($this->petugas)->get(route('admin.saran.show', $saran));
        $res->assertOk();
        $res->assertSee('id="delete-saran-form"', false);
        $res->assertSee('form="delete-saran-form"', false);

        // Ensure delete form appears after closing the read form (not nested inside it)
        $html = $res->getContent();
        $readPos = strpos($html, route('admin.saran.read', $saran));
        $deleteFormPos = strpos($html, 'id="delete-saran-form"');
        $this->assertNotFalse($readPos);
        $this->assertNotFalse($deleteFormPos);
        $this->assertGreaterThan($readPos, $deleteFormPos);
        $this->assertStringContainsString('</form>', substr($html, $readPos, $deleteFormPos - $readPos));
    }

    public function test_public_home_carousel_uses_more_transparent_green_overlay(): void
    {
        $response = $this->get(route('public.home'));

        $response->assertOk();
        $response->assertSee('from-[#002415]/70 via-[#003822]/45 to-[#054d2f]/20', false);
        $response->assertDontSee('from-[#002415]/95 via-[#003822]/90 to-[#054d2f]/80', false);
        $response->assertDontSee('opacity-35', false);
    }

    public function test_public_pages_display_updated_visi_maklumat_and_tata_nilai_ceria(): void
    {
        $home = $this->get(route('public.home'));
        $home->assertOk();
        $home->assertSee('Berjanji dan sanggup untuk melaksanakan pelayanan sesuai dengan standar pelayanan.');
        $home->assertSee('Memberikan pelayanan sesuai dengan kewajiban dan akan melakukan perbaikan secara terus-menerus.');
        $home->assertSee('Bersedia untuk menerima sanksi, dan/atau memberikan kompensasi apabila pelayanan yang diberikan tidak sesuai standar.');

        $visiMisi = $this->get(route('public.profile.visi-misi'));
        $visiMisi->assertOk();
        $visiMisi->assertSee('KUNINGAN “MELESAT”');
        $visiMisi->assertSee('(Maju, Empowering, LEStari, Agamis, Tangguh)');
        $visiMisi->assertSee('Tata Nilai “CERIA”');
        $visiMisi->assertSeeInOrder(['Cepat', 'Edukatif', 'Rapih', 'Inovatif', 'Aman']);
        $visiMisi->assertDontSee('Tata Nilai “C-I-L-I-M-U-S”');
    }

    public function test_public_pages_display_updated_official_email(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('puskesmascilimusceria@gmail.com')
            ->assertDontSee('puskesmascilimus@kuningankab.go.id');

        $this->get(route('public.feedback.index'))
            ->assertOk()
            ->assertSee('puskesmascilimusceria@gmail.com')
            ->assertDontSee('puskesmascilimus@kuningankab.go.id');
    }

    public function test_public_home_banner_displays_updated_motto(): void
    {
        $response = $this->get(route('public.home'));

        $response->assertOk();
        $response->assertSee('MOTTO Pelayanan Puskesmas Cilimus');
        $response->assertSee('"KESEHATAN ANDA KEBANGGAAN KAMI, KAMI SIAP MELAYANI ANDA"', false);
        $response->assertDontSee('“Melayani dengan Sepenuh Hati”');
    }

    public function test_admin_can_upload_inline_image_for_trix_editor_and_render_in_post(): void
    {
        Storage::fake('public');

        // Guest tidak boleh mengunggah gambar
        $this->postJson(route('admin.posts.upload-attachment'), [
            'file' => UploadedFile::fake()->image('guest.jpg'),
        ])->assertUnauthorized();

        // Tolak berkas non-gambar (mis. PDF)
        $this->actingAs($this->petugas)
            ->postJson(route('admin.posts.upload-attachment'), [
                'file' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        // Terima gambar valid dan simpan di storage/app/public/uploads/posts
        $uploadResponse = $this->actingAs($this->petugas)
            ->postJson(route('admin.posts.upload-attachment'), [
                'file' => UploadedFile::fake()->image('foto-kegiatan.jpg', 800, 600),
            ]);

        $uploadResponse->assertOk();
        $uploadedUrl = $uploadResponse->json('url');
        $this->assertNotEmpty($uploadedUrl);
        $this->assertStringContainsString('/storage/uploads/posts/', $uploadedUrl);

        $storedFiles = Storage::disk('public')->files('uploads/posts');
        $this->assertCount(1, $storedFiles);

        // Create & Edit view harus memuat handler Trix upload
        $this->actingAs($this->petugas)->get(route('admin.posts.create'))
            ->assertOk()
            ->assertSee('trix-attachment-add', false)
            ->assertSee(route('admin.posts.upload-attachment'), false);

        // Simpan artikel yang menyematkan gambar lewat Trix figure + figcaption
        $htmlIsi = '<p>Paragraf pembuka.</p><figure class="attachment attachment--preview"><img src="' . $uploadedUrl . '" alt="Foto Kegiatan"><figcaption class="attachment__caption">Dokumentasi Posyandu</figcaption></figure>';

        $this->actingAs($this->petugas)
            ->post(route('admin.posts.store'), [
                'judul'  => 'Artikel Dengan Foto Sisipan Trix',
                'tipe'   => 'berita',
                'status' => 'published',
                'isi'    => $htmlIsi,
            ])
            ->assertRedirect(route('admin.posts.index'));

        $post = Post::where('judul', 'Artikel Dengan Foto Sisipan Trix')->firstOrFail();
        $this->assertStringContainsString('<figure', $post->isi);
        $this->assertStringContainsString($uploadedUrl, $post->isi);
        $this->assertStringContainsString('Dokumentasi Posyandu', $post->isi);

        $this->get(route('public.posts.show', $post->slug))
            ->assertOk()
            ->assertSee($uploadedUrl, false)
            ->assertSee('Dokumentasi Posyandu');

        // Modal Pratinjau di Admin Index harus mempertahankan HTML gambar (tidak di-strip_tags dan memakai x-html)
        $adminIndex = $this->actingAs($this->petugas)->get(route('admin.posts.index'));
        $adminIndex->assertOk();
        $adminIndex->assertSee('x-html="previewData.isi"', false);
        $adminIndex->assertDontSee('x-text="previewData.isi"', false);
        $adminIndex->assertSee(basename($storedFiles[0]), false);
        $adminIndex->assertSee('\u003Cimg', false);
    }

    public function test_seeded_and_migrated_misi_displays_three_updated_points_on_public_and_admin(): void
    {
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);

        $profil = ProfilPuskesmas::firstOrFail();
        $this->assertSame([
            'Mewujudkan manajemen layanan kesehatan yang adil dan merata.',
            'Mewujudkan manajemen layanan kesehatan yang berkualitas dan berkelanjutan.',
            'Menciptakan sumber daya manusia Kesehatan yang Santana, Basajan, Santika dan Unggul.',
        ], $profil->misi);

        $publicResponse = $this->get(route('public.profile.visi-misi'));
        $publicResponse->assertOk();
        $publicResponse->assertSeeInOrder([
            'Mewujudkan manajemen layanan kesehatan yang adil dan merata.',
            'Misi 01',
            'Mewujudkan manajemen layanan kesehatan yang berkualitas dan berkelanjutan.',
            'Misi 02',
            'Menciptakan sumber daya manusia Kesehatan yang Santana, Basajan, Santika dan Unggul.',
            'Misi 03',
        ]);
        $publicResponse->assertDontSee('Misi 04');
        $publicResponse->assertDontSee('Memberikan pelayanan kesehatan tingkat pertama yang komprehensif');

        $adminResponse = $this->actingAs($this->petugas)->get(route('admin.profil.edit'));
        $adminResponse->assertOk();
        $adminResponse->assertSee('Mewujudkan manajemen layanan kesehatan yang adil dan merata.');
        $adminResponse->assertSee('Mewujudkan manajemen layanan kesehatan yang berkualitas dan berkelanjutan.');
        $adminResponse->assertSee('Menciptakan sumber daya manusia Kesehatan yang Santana, Basajan, Santika dan Unggul.');
    }

    public function test_public_alur_page_displays_general_service_tariffs(): void
    {
        $response = $this->get(route('public.services.alur'));

        $response->assertOk();
        $response->assertSeeInOrder([
            'Rincian Tarif Pelayanan Umum',
            'Pelayanan Umum',
            'Rawat Jalan Luar Wilayah Kabupaten Kuningan',
            'Rp15.000',
            'Pelayanan Umum',
            'Rawat Jalan Kasus Emergensi',
            'Rp15.000',
            'Pelayanan Kesehatan Lainnya',
            'Layanan Pemeriksaan KIR Dokter / Surat Sehat',
            'Rp20.000',
            'Pelayanan Kesehatan Lainnya',
            'Layanan Pemeriksaan Buta Warna',
            'Rp20.000',
        ]);
        $response->assertDontSee('Rp10.000');
        $response->assertDontSee('Kartu Berobat Pasien');
        $response->assertDontSee('Kartu Berobat Puskesmas Cilimus');
        $response->assertSee(route('public.services.alur.panduan', ['print' => 1]), false);
    }

    public function test_public_alur_panduan_renders_tidy_a4_printable_official_document(): void
    {
        $response = $this->get(route('public.services.alur.panduan'));

        $response->assertOk();
        $response->assertDontSee('Pemerintah Kabupaten Kuningan');
        $response->assertDontSee('class="letterhead"', false);
        $response->assertSee('UPTD Puskesmas Cilimus');
        $response->assertSee('Panduan Resmi Alur Pelayanan Pasien');
        $response->assertSee('diagram-alur-pelayanan-cilimus.jpg');
        $response->assertSee('size: A4 portrait;', false);
        $response->assertSee('Rawat Jalan Luar Wilayah Kabupaten Kuningan');
        $response->assertSee('Rp15.000');
        $response->assertSee('Layanan Pemeriksaan KIR Dokter / Surat Sehat');
        $response->assertSee('Rp20.000');
        $response->assertDontSee('Kartu Berobat Pasien');
        $response->assertDontSee('Kartu Berobat Puskesmas Cilimus');
        $response->assertDontSee('Hubungi Admin Puskesmas Cilimus via WhatsApp');
    }
}

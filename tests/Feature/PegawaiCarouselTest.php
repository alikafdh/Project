<?php

namespace Tests\Feature;

use App\Models\Carousel;
use App\Models\KlasterILP;
use App\Models\Pegawai;
use App\Models\ProfilPuskesmas;
use App\Models\Reminder;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PegawaiCarouselTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'nama_lengkap' => 'Petugas Admin',
            'username'     => 'petugas_test',
            'peran'        => 'admin',
            'status'       => 'aktif',
        ]);
    }

    public function test_guests_cannot_access_pegawai_or_carousel_admin_routes(): void
    {
        $this->get(route('admin.pegawai.index'))->assertRedirect('/login');
        $this->get(route('admin.carousel.index'))->assertRedirect('/login');
    }

    public function test_admin_can_crud_pegawai_with_foto_and_filters(): void
    {
        Storage::fake('public');

        $klaster = KlasterILP::create([
            'nama' => 'Klaster 2: Pelayanan Ibu & Anak',
            'slug' => 'klaster-2-ibu-dan-anak',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.pegawai.create'))
            ->assertStatus(200)
            ->assertSee('Tambah Pegawai / Pejabat SOTK')
            ->assertSee('Status Kepegawaian')
            ->assertSee('ASN')
            ->assertSee('Non-ASN')
            ->assertDontSee('>Aktif<', false)
            ->assertDontSee('>Nonaktif<', false);

        $fotoAwal = UploadedFile::fake()->image('dokter1.jpg', 300, 300);

        $this->actingAs($this->admin)
            ->from(route('admin.pegawai.create'))
            ->post(route('admin.pegawai.store'), [
                'nama_lengkap' => 'Invalid Status',
                'jabatan'      => 'Staf',
                'kategori'     => 'klaster',
                'urutan'       => 1,
                'status'       => 'aktif',
            ])
            ->assertRedirect(route('admin.pegawai.create'))
            ->assertSessionHasErrors('status');

        $storeResponse = $this->actingAs($this->admin)->post(route('admin.pegawai.store'), [
            'nama_lengkap' => 'dr. Ratna Wulandari',
            'nip'          => '19860410 201101 2 015',
            'jabatan'      => 'Penanggung Jawab Klaster 2',
            'golongan'     => 'Pembina (IV/a)',
            'kategori'     => 'klaster',
            'tugas'        => 'Koordinasi Poli KIA dan imunisasi.',
            'klaster_id'   => $klaster->id,
            'urutan'       => 1,
            'status'       => 'asn',
            'foto'         => $fotoAwal,
        ]);

        $storeResponse->assertRedirect(route('admin.pegawai.index'));

        $pegawai = Pegawai::where('nip', '19860410 201101 2 015')->firstOrFail();
        $oldFotoPath = $pegawai->foto;
        $this->assertNotNull($oldFotoPath);
        Storage::disk('public')->assertExists($oldFotoPath);

        // Index with filter
        $this->actingAs($this->admin)
            ->get(route('admin.pegawai.index', ['kategori' => 'klaster', 'status' => 'asn', 'search' => 'Ratna']))
            ->assertStatus(200)
            ->assertSee('dr. Ratna Wulandari')
            ->assertSee('Pembina (IV/a)')
            ->assertSee('Pegawai ASN')
            ->assertSee('Pegawai Non-ASN');

        // Edit page & update to Non-ASN with new foto
        $this->actingAs($this->admin)
            ->get(route('admin.pegawai.edit', $pegawai))
            ->assertStatus(200)
            ->assertSee('dr. Ratna Wulandari')
            ->assertSee('Status Kepegawaian');

        $fotoBaru = UploadedFile::fake()->image('dokter1_baru.jpg', 300, 300);

        $updateResponse = $this->actingAs($this->admin)->put(route('admin.pegawai.update', $pegawai), [
            'nama_lengkap' => 'dr. Ratna Wulandari, M.Kes',
            'nip'          => '19860410 201101 2 015',
            'jabatan'      => 'Kepala Puskesmas',
            'golongan'     => 'Pembina Tk. I (IV/b)',
            'kategori'     => 'pimpinan',
            'tugas'        => 'Pimpinan operasional fasilitas.',
            'klaster_id'   => null,
            'urutan'       => 1,
            'status'       => 'non_asn',
            'foto'         => $fotoBaru,
        ]);

        $updateResponse->assertRedirect(route('admin.pegawai.index'));
        $pegawai->refresh();
        $this->assertEquals('dr. Ratna Wulandari, M.Kes', $pegawai->nama_lengkap);
        $this->assertEquals('pimpinan', $pegawai->kategori);
        $this->assertEquals('non_asn', $pegawai->status);
        Storage::disk('public')->assertMissing($oldFotoPath);
        Storage::disk('public')->assertExists($pegawai->foto);

        // Destroy removes record and file
        $newFotoPath = $pegawai->foto;
        $this->actingAs($this->admin)
            ->delete(route('admin.pegawai.destroy', $pegawai))
            ->assertRedirect(route('admin.pegawai.index'));

        $this->assertDatabaseMissing('pegawais', ['id' => $pegawai->id]);
        Storage::disk('public')->assertMissing($newFotoPath);
    }

    public function test_admin_can_crud_carousel_with_image_cleanup(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->get(route('admin.carousel.create'))
            ->assertStatus(200)
            ->assertSee('Tambah Banner Carousel Beranda');

        $banner1 = UploadedFile::fake()->image('banner1.jpg', 1200, 500);

        $this->actingAs($this->admin)->post(route('admin.carousel.store'), [
            'gambar' => $banner1,
            'urutan' => 1,
            'status' => 'aktif',
        ])->assertRedirect(route('admin.carousel.index'));

        $carousel = Carousel::firstOrFail();
        $oldImagePath = $carousel->gambar;
        Storage::disk('public')->assertExists($oldImagePath);

        $this->actingAs($this->admin)
            ->get(route('admin.carousel.index', ['status' => 'aktif']))
            ->assertStatus(200)
            ->assertSee($oldImagePath);

        $banner2 = UploadedFile::fake()->image('banner2.jpg', 1200, 500);

        $this->actingAs($this->admin)->put(route('admin.carousel.update', $carousel), [
            'gambar' => $banner2,
            'urutan' => 2,
            'status' => 'nonaktif',
        ])->assertRedirect(route('admin.carousel.index'));

        $carousel->refresh();
        $this->assertEquals(2, $carousel->urutan);
        $this->assertEquals('nonaktif', $carousel->status);
        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists($carousel->gambar);

        $latestImagePath = $carousel->gambar;
        $this->actingAs($this->admin)
            ->delete(route('admin.carousel.destroy', $carousel))
            ->assertRedirect(route('admin.carousel.index'));

        $this->assertDatabaseMissing('carousels', ['id' => $carousel->id]);
        Storage::disk('public')->assertMissing($latestImagePath);
    }

    public function test_public_struktur_page_displays_pegawai_with_asn_non_asn_status_ordered_by_urutan(): void
    {
        ProfilPuskesmas::create([
            'visi' => 'Visi Puskesmas Cilimus',
            'misi' => ['Misi 1'],
        ]);

        $klaster = KlasterILP::create([
            'nama' => 'Klaster 1: Manajemen',
            'slug' => 'klaster-1',
        ]);

        Pegawai::create([
            'nama_lengkap' => 'Pejabat Kedua',
            'nip'          => '19820101 200501 1 002',
            'jabatan'      => 'PJ Klaster 1',
            'golongan'     => 'Penata (III/c)',
            'kategori'     => 'klaster',
            'tugas'        => 'Tugas Klaster 1',
            'klaster_id'   => $klaster->id,
            'urutan'       => 2,
            'status'       => 'asn',
        ]);

        Pegawai::create([
            'nama_lengkap' => 'Pejabat Pertama',
            'nip'          => '19780101 200501 1 001',
            'jabatan'      => 'Kepala Puskesmas',
            'golongan'     => 'Pembina Tk. I (IV/b)',
            'kategori'     => 'pimpinan',
            'tugas'        => 'Tugas Pimpinan',
            'urutan'       => 1,
            'status'       => 'asn',
        ]);

        Pegawai::create([
            'nama_lengkap' => 'Staf Non ASN',
            'nip'          => null,
            'jabatan'      => 'Staf Administrasi',
            'kategori'     => 'klaster',
            'urutan'       => 3,
            'status'       => 'non_asn',
        ]);

        $response = $this->get(route('public.profile.struktur'));

        $response->assertStatus(200);
        $response->assertSeeInOrder(['Pejabat Pertama', 'Pejabat Kedua', 'Staf Non ASN']);
        $response->assertSee('Pembina Tk. I (IV/b)');
        $response->assertSee('ASN');
        $response->assertSee('Non-ASN');
    }

    public function test_public_home_loads_only_active_carousels_ordered_by_urutan(): void
    {
        ProfilPuskesmas::create([
            'visi' => 'Visi Puskesmas Cilimus',
            'misi' => ['Misi 1'],
        ]);

        Carousel::create([
            'gambar' => 'uploads/carousel/slide-2.jpg',
            'urutan' => 2,
            'status' => 'aktif',
        ]);

        Carousel::create([
            'gambar' => 'uploads/carousel/slide-1.jpg',
            'urutan' => 1,
            'status' => 'aktif',
        ]);

        Carousel::create([
            'gambar' => 'uploads/carousel/slide-nonaktif.jpg',
            'urutan' => 3,
            'status' => 'nonaktif',
        ]);

        $response = $this->get(route('public.home'));

        $response->assertStatus(200);
        $response->assertViewHas('carousels', function ($carousels) {
            return $carousels->count() === 2
                && $carousels->first()->gambar === 'uploads/carousel/slide-1.jpg'
                && $carousels->last()->gambar === 'uploads/carousel/slide-2.jpg';
        });
    }

    public function test_database_seeder_is_idempotent_and_seeds_pegawais_and_carousels(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertEquals(9, Pegawai::count());
        $this->assertEquals(3, Carousel::count());
        $this->assertEquals(5, KlasterILP::count());
        $this->assertDatabaseMissing('reminders', [
            'template_pesan' => 'Halo {nama_pasien}, mengingatkan jadwal Posyandu Balita bulanan pada tanggal {tanggal} di {lokasi_kegiatan}. Salam sehat Puskesmas Cilimus.',
        ]);
    }

    public function test_klaster_with_reminders_cannot_be_deleted(): void
    {
        $klaster = KlasterILP::create([
            'nama' => 'Klaster Terpakai Reminder',
            'slug' => 'klaster-terpakai-reminder',
        ]);

        Reminder::create([
            'nama_pasien'    => 'Pasien Uji',
            'nomor_wa'       => '+628123450000',
            'klaster_id'     => $klaster->id,
            'template_pesan' => 'Pesan uji',
            'status'         => 'aktif',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.klaster.destroy', $klaster))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('klaster_ilp', ['id' => $klaster->id]);
    }

    public function test_bagan_sotk_upload_is_moved_from_profil_to_pegawai(): void
    {
        Storage::fake('public');

        $profilEdit = $this->actingAs($this->admin)->get(route('admin.profil.edit'));
        $profilEdit->assertStatus(200);
        $profilEdit->assertDontSee('name="strukt_organisasi"', false);

        $pegawaiIndex = $this->actingAs($this->admin)->get(route('admin.pegawai.index'));
        $pegawaiIndex->assertStatus(200);
        $pegawaiIndex->assertSee('Bagan Struktur Organisasi');
        $pegawaiIndex->assertSee(route('admin.pegawai.bagan.update'));

        $bagan1 = UploadedFile::fake()->image('sotk_v1.png', 1000, 600);

        $this->actingAs($this->admin)
            ->put(route('admin.pegawai.bagan.update'), [
                'strukt_organisasi' => $bagan1,
            ])
            ->assertRedirect(route('admin.pegawai.index'))
            ->assertSessionHas('success');

        $profil = ProfilPuskesmas::firstOrFail();
        $path1 = $profil->strukt_organisasi;
        $this->assertNotNull($path1);
        Storage::disk('public')->assertExists($path1);

        // Update replaces old bagan image
        $bagan2 = UploadedFile::fake()->image('sotk_v2.png', 1000, 600);

        $this->actingAs($this->admin)
            ->put(route('admin.pegawai.bagan.update'), [
                'strukt_organisasi' => $bagan2,
            ])
            ->assertRedirect(route('admin.pegawai.index'));

        $profil->refresh();
        $path2 = $profil->strukt_organisasi;
        $this->assertNotEquals($path1, $path2);
        Storage::disk('public')->assertMissing($path1);
        Storage::disk('public')->assertExists($path2);

        // Destroy removes uploaded bagan image
        $this->actingAs($this->admin)
            ->delete(route('admin.pegawai.bagan.destroy'))
            ->assertRedirect(route('admin.pegawai.index'));

        $profil->refresh();
        $this->assertNull($profil->strukt_organisasi);
        Storage::disk('public')->assertMissing($path2);
    }

    public function test_google_maps_is_static_and_cannot_be_changed_via_admin_profil(): void
    {
        $profil = ProfilPuskesmas::create([
            'visi'           => 'Visi Awal',
            'misi'           => ['Misi 1'],
            'koordinat_peta' => '-6.874796567264648,108.49436727408839',
        ]);

        $profilEdit = $this->actingAs($this->admin)->get(route('admin.profil.edit'));
        $profilEdit->assertStatus(200);
        $profilEdit->assertDontSee('name="koordinat_peta"', false);

        $this->actingAs($this->admin)->put(route('admin.profil.update'), [
            'visi'           => 'Visi Baru',
            'misi_text'      => "Misi 1\nMisi 2",
            'no_telepon'     => '(0232) 8611118',
            'alamat'         => 'Jl. Raya Cilimus No. 219',
            'email'          => 'puskesmascilimus@kuningankab.go.id',
            'wa_number'      => '6281123456789',
            'koordinat_peta' => '0,0',
        ])->assertRedirect(route('admin.profil.edit'));

        $profil->refresh();
        $this->assertEquals('Visi Baru', $profil->visi);
        $this->assertEquals('-6.874796567264648,108.49436727408839', $profil->koordinat_peta);

        $expectedEmbed = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961.1318937594874!2d108.49436727408839!3d-6.874796567264648!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e6f19c05cc54be1%3A0x5f702be95a698e3f!2sUPTD%20Puskesmas%20Cilimus!5e0!3m2!1sen!2sid!4v1795959249247!5m2!1sen!2sid';

        $this->get(route('public.home'))
            ->assertStatus(200)
            ->assertSee($expectedEmbed, false);

        $this->get(route('public.feedback.index'))
            ->assertStatus(200)
            ->assertSee($expectedEmbed, false);
    }

    public function test_public_struktur_page_hides_download_button(): void
    {
        Storage::fake('public');

        ProfilPuskesmas::create([
            'visi' => 'Visi Puskesmas',
            'misi' => ['Misi 1'],
        ]);

        // Without bagan photo uploaded: no window.print() and download endpoint returns 404
        $emptyView = $this->get(route('public.profile.struktur'));
        $emptyView->assertOk();
        $emptyView->assertDontSee('window.print()', false);
        $emptyView->assertDontSee(route('public.profile.struktur.download'));
        $emptyView->assertDontSee('Unduh Foto Bagan');

        $this->get(route('public.profile.struktur.download'))->assertNotFound();

        // Upload bagan photo through admin endpoint: SOTK page displays bagan without download button
        $baganFile = UploadedFile::fake()->image('bagan-resmi.png', 1200, 800);
        $this->actingAs($this->admin)
            ->put(route('admin.pegawai.bagan.update'), [
                'strukt_organisasi' => $baganFile,
            ])
            ->assertRedirect(route('admin.pegawai.index'));

        $publicView = $this->get(route('public.profile.struktur'));
        $publicView->assertOk();
        $publicView->assertDontSee('window.print()', false);
        $publicView->assertDontSee(route('public.profile.struktur.download'));
        $publicView->assertDontSee('Unduh Foto Bagan');
        $publicView->assertDontSee('Zoom Out');
        $publicView->assertDontSee('Zoom In');
        $publicView->assertDontSee('zoomOut()', false);
        $publicView->assertSee('openPreview()', false);
        $publicView->assertSee('zoomStep(', false);
        $publicView->assertSee('Klik untuk perbesar');
    }

    public function test_database_seeder_copies_active_photo_assets_to_public_disk(): void
    {
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);

        $profil = ProfilPuskesmas::firstOrFail();
        Storage::disk('public')->assertExists($profil->logo);
        Storage::disk('public')->assertExists($profil->foto_fasilitas);
        Storage::disk('public')->assertExists($profil->strukt_organisasi);

        foreach (Carousel::all() as $carousel) {
            Storage::disk('public')->assertExists($carousel->gambar);
        }

        Storage::disk('public')->assertExists('uploads/pegawai/kepala-puskesmas.jpg');
        Storage::disk('public')->assertExists('uploads/pegawai/koordinator-lab.jpg');
    }
}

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
            ->assertSee('Tambah Pegawai / Pejabat SOTK');

        $fotoAwal = UploadedFile::fake()->image('dokter1.jpg', 300, 300);

        $storeResponse = $this->actingAs($this->admin)->post(route('admin.pegawai.store'), [
            'nama_lengkap' => 'dr. Ratna Wulandari',
            'nip'          => '19860410 201101 2 015',
            'jabatan'      => 'Penanggung Jawab Klaster 2',
            'golongan'     => 'Pembina (IV/a)',
            'kategori'     => 'klaster',
            'tugas'        => 'Koordinasi Poli KIA dan imunisasi.',
            'klaster_id'   => $klaster->id,
            'urutan'       => 1,
            'status'       => 'aktif',
            'foto'         => $fotoAwal,
        ]);

        $storeResponse->assertRedirect(route('admin.pegawai.index'));

        $pegawai = Pegawai::where('nip', '19860410 201101 2 015')->firstOrFail();
        $oldFotoPath = $pegawai->foto;
        $this->assertNotNull($oldFotoPath);
        Storage::disk('public')->assertExists($oldFotoPath);

        // Index with filter
        $this->actingAs($this->admin)
            ->get(route('admin.pegawai.index', ['kategori' => 'klaster', 'search' => 'Ratna']))
            ->assertStatus(200)
            ->assertSee('dr. Ratna Wulandari')
            ->assertSee('Pembina (IV/a)');

        // Edit page & update with new foto
        $this->actingAs($this->admin)
            ->get(route('admin.pegawai.edit', $pegawai))
            ->assertStatus(200)
            ->assertSee('dr. Ratna Wulandari');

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
            'status'       => 'aktif',
            'foto'         => $fotoBaru,
        ]);

        $updateResponse->assertRedirect(route('admin.pegawai.index'));
        $pegawai->refresh();
        $this->assertEquals('dr. Ratna Wulandari, M.Kes', $pegawai->nama_lengkap);
        $this->assertEquals('pimpinan', $pegawai->kategori);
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

    public function test_public_struktur_page_displays_active_pegawai_ordered_by_urutan(): void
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
            'status'       => 'aktif',
        ]);

        Pegawai::create([
            'nama_lengkap' => 'Pejabat Pertama',
            'nip'          => '19780101 200501 1 001',
            'jabatan'      => 'Kepala Puskesmas',
            'golongan'     => 'Pembina Tk. I (IV/b)',
            'kategori'     => 'pimpinan',
            'tugas'        => 'Tugas Pimpinan',
            'urutan'       => 1,
            'status'       => 'aktif',
        ]);

        Pegawai::create([
            'nama_lengkap' => 'Pejabat Nonaktif',
            'nip'          => '19990101 202001 1 003',
            'jabatan'      => 'Staf Nonaktif',
            'kategori'     => 'klaster',
            'urutan'       => 3,
            'status'       => 'nonaktif',
        ]);

        $response = $this->get(route('public.profile.struktur'));

        $response->assertStatus(200);
        $response->assertSeeInOrder(['Pejabat Pertama', 'Pejabat Kedua']);
        $response->assertSee('Pembina Tk. I (IV/b)');
        $response->assertDontSee('Pejabat Nonaktif');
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
}

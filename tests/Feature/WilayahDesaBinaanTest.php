<?php

namespace Tests\Feature;

use App\Models\DesaBinaan;
use App\Models\ProfilPuskesmas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WilayahDesaBinaanTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'nama_lengkap' => 'Admin Wilayah',
            'username'     => 'admin_wilayah',
            'peran'        => 'admin',
            'status'       => 'aktif',
        ]);
    }

    public function test_default_12_desa_binaan_are_seeded_and_rendered_on_public_wilayah_page(): void
    {
        $response = $this->get(route('public.profile.wilayah'));

        $response->assertOk();
        $response->assertSee('52.400');
        $response->assertSee('12 Desa');
        $response->assertSee('48 Unit');
        $response->assertSee('24,5 km²');
        $response->assertSee('Kecamatan Cilimus terdiri dari 12 desa binaan dengan cakupan luas wilayah 24,5 km² dan jumlah penduduk sasaran 52.400 jiwa.');
        $response->assertSeeInOrder([
            'Keterangan Cakupan Wilayah Kerja',
            'Penduduk Sasaran',
            'Daftar 12 Desa Binaan Kecamatan Cilimus',
        ]);
        $response->assertSee('Daftar 12 Desa Binaan Kecamatan Cilimus');
        $response->assertSee('Desa Cilimus');
        $response->assertSee('Desa Pakembangan');
    }

    public function test_admin_profil_page_displays_desa_binaan_management_and_updates_luas_wilayah(): void
    {
        ProfilPuskesmas::create([
            'visi'          => 'Visi Awal',
            'misi'          => ['Misi 1'],
            'wilayah_kerja' => 'Teks Manual Lama',
            'luas_wilayah'  => '24,5 km²',
            'no_telepon'    => '(0232) 8611118',
            'alamat'        => 'Jl. Raya Cilimus',
            'email'         => 'puskesmas@cilimus.id',
            'wa_number'     => '6281123456789',
        ]);

        $editPage = $this->actingAs($this->admin)->get(route('admin.profil.edit'));

        $editPage->assertOk();
        $editPage->assertSee('Daftar Desa Binaan Kecamatan Cilimus');
        $editPage->assertSee('Tambah Desa Binaan');
        $editPage->assertDontSee('name="wilayah_kerja"', false);
        $editPage->assertDontSee('Keterangan Cakupan Wilayah Kerja (Otomatis dari Database)');
        $editPage->assertDontSee('Lihat Halaman Wilayah Kerja');
        $editPage->assertSee('name="luas_wilayah"', false);

        $this->actingAs($this->admin)->put(route('admin.profil.update'), [
            'visi'          => 'Visi Baru',
            'misi_text'     => 'Misi Baru',
            'wilayah_kerja' => 'Input Manual Diabaikan',
            'luas_wilayah'  => '26,0 km²',
            'no_telepon'    => '(0232) 8611118',
            'alamat'        => 'Jl. Raya Cilimus',
            'email'         => 'puskesmas@cilimus.id',
            'wa_number'     => '6281123456789',
        ])->assertRedirect(route('admin.profil.edit'));

        $publicPage = $this->get(route('public.profile.wilayah'));
        $publicPage->assertOk();
        $publicPage->assertSee('26,0 km²');
        $publicPage->assertSee('Kecamatan Cilimus terdiri dari 12 desa binaan dengan cakupan luas wilayah 26,0 km² dan jumlah penduduk sasaran 52.400 jiwa.');
        $publicPage->assertDontSee('Input Manual Diabaikan');
    }

    public function test_admin_can_create_update_and_delete_desa_binaan_and_public_totals_update_automatically(): void
    {
        $this->actingAs($this->admin)->post(route('admin.desa-binaan.store'), [
            'nama_desa'         => 'Desa Tambahan',
            'estimasi_penduduk' => 2600,
            'posyandu_aktif'    => 2,
            'posbindu_ptm'      => 1,
            'bidan_pembina'     => 'Bd. Ani Sartika, A.Md.Keb',
            'status'            => 'Siaga',
            'urutan'            => 13,
        ])->assertRedirect(route('admin.profil.edit'));

        $desa = DesaBinaan::where('nama_desa', 'Desa Tambahan')->firstOrFail();

        $publicAfterCreate = $this->get(route('public.profile.wilayah'));
        $publicAfterCreate->assertOk();
        $publicAfterCreate->assertSee('13 Desa');
        $publicAfterCreate->assertSee('55.000');
        $publicAfterCreate->assertSee('50 Unit');
        $publicAfterCreate->assertSee('Kecamatan Cilimus terdiri dari 13 desa binaan dengan cakupan luas wilayah 24,5 km² dan jumlah penduduk sasaran 55.000 jiwa.');
        $publicAfterCreate->assertSee('Daftar 13 Desa Binaan Kecamatan Cilimus');
        $publicAfterCreate->assertSee('Desa Tambahan');
        $publicAfterCreate->assertSee('Bd. Ani Sartika, A.Md.Keb');
        $publicAfterCreate->assertSee('Siaga');

        $this->actingAs($this->admin)->put(route('admin.desa-binaan.update', $desa), [
            'nama_desa'         => 'Desa Editan',
            'estimasi_penduduk' => 1600,
            'posyandu_aktif'    => 4,
            'posbindu_ptm'      => 2,
            'bidan_pembina'     => 'Bd. Ratna Dewi, S.Tr.Keb',
            'status'            => 'Dalam Pembinaan',
            'urutan'            => 13,
        ])->assertRedirect(route('admin.profil.edit'));

        $publicAfterUpdate = $this->get(route('public.profile.wilayah'));
        $publicAfterUpdate->assertOk();
        $publicAfterUpdate->assertSee('13 Desa');
        $publicAfterUpdate->assertSee('54.000');
        $publicAfterUpdate->assertSee('52 Unit');
        $publicAfterUpdate->assertSee('Desa Editan');
        $publicAfterUpdate->assertSee('Bd. Ratna Dewi, S.Tr.Keb');
        $publicAfterUpdate->assertSee('Dalam Pembinaan');

        $this->actingAs($this->admin)->delete(route('admin.desa-binaan.destroy', $desa))
            ->assertRedirect(route('admin.profil.edit'));

        $this->assertDatabaseMissing('desa_binaan', ['id' => $desa->id]);

        $publicAfterDelete = $this->get(route('public.profile.wilayah'));
        $publicAfterDelete->assertOk();
        $publicAfterDelete->assertSee('12 Desa');
        $publicAfterDelete->assertSee('52.400');
        $publicAfterDelete->assertSee('48 Unit');
        $publicAfterDelete->assertDontSee('Desa Editan');
    }

    public function test_desa_binaan_validation_rejects_invalid_payload_and_empty_public_state_renders_safely(): void
    {
        $this->actingAs($this->admin)->from(route('admin.profil.edit'))
            ->post(route('admin.desa-binaan.store'), [
                'nama_desa'         => '',
                'estimasi_penduduk' => -10,
                'posyandu_aktif'    => -1,
                'posbindu_ptm'      => -1,
                'status'            => 'StatusTidakValid',
            ])
            ->assertRedirect(route('admin.profil.edit'))
            ->assertSessionHasErrors(['nama_desa', 'estimasi_penduduk', 'posyandu_aktif', 'posbindu_ptm', 'status']);

        DesaBinaan::query()->delete();

        $response = $this->get(route('public.profile.wilayah'));
        $response->assertOk();
        $response->assertSee('0 Desa');
        $response->assertSee('0 Unit');
        $response->assertSee('Belum ada data desa binaan wilayah kerja yang terdaftar.');
    }
}

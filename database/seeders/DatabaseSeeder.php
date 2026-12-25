<?php

namespace Database\Seeders;

use App\Models\Carousel;
use App\Models\Feedback;
use App\Models\KlasterILP;
use App\Models\Layanan;
use App\Models\Pegawai;
use App\Models\Post;
use App\Models\ProfilPuskesmas;
use App\Models\Reminder;
use App\Models\ReminderLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Salin aset gambar bawaan seeder ke disk publik agar langsung tampil setelah seeding.
     */
    private function seedPublicMediaAssets(): void
    {
        $assetsRoot = database_path('seeders/assets');

        if (! File::isDirectory($assetsRoot)) {
            return;
        }

        foreach (File::allFiles($assetsRoot) as $file) {
            $relativePath = str_replace('\\', '/', $file->getRelativePathname());

            if (! Storage::disk('public')->exists($relativePath)) {
                Storage::disk('public')->put($relativePath, File::get($file->getRealPath()));
            }
        }
    }

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->seedPublicMediaAssets();

        // 1. SEED AKUN ADMIN & PETUGAS (Password default: 'password')
        $superadmin = User::firstOrCreate(
            ['username' => 'superadmin'],
            [
                'nama_lengkap' => 'dr. H. Hendra Wijaya',
                'email'        => 'superadmin@puskesmascilimus.id',
                'password'     => Hash::make('password'),
                'peran'        => 'superadmin',
                'status'       => 'aktif',
            ]
        );

        $petugas = User::firstOrCreate(
            ['username' => 'petugas_kia'],
            [
                'nama_lengkap' => 'Siti Nurhaliza, A.Md.Keb',
                'email'        => 'petugas_kia@puskesmascilimus.id',
                'password'     => Hash::make('password'),
                'peran'        => 'admin',
                'status'       => 'aktif',
            ]
        );

        // 2. SEED PROFIL PUSKESMAS CILIMUS
        if (ProfilPuskesmas::count() === 0) {
            ProfilPuskesmas::create([
                'visi' => "KUNINGAN “MELESAT”\n(Maju, Empowering, LEStari, Agamis, Tangguh)",
                'misi' => [
                    'Memberikan pelayanan kesehatan tingkat pertama yang komprehensif, bermutu, dan berorientasi pada kepuasan pasien.',
                    'Meningkatkan tata kelola manajemen puskesmas yang transparan, akuntabel, dan berbasis teknologi informasi.',
                    'Menggerakkan pembangunan berwawasan kesehatan dan memberdayakan masyarakat di seluruh wilayah kerja binaan.',
                    'Memperkuat pencegahan, penanggulangan penyakit menular, dan pengendalian faktor risiko kesehatan lingkungan.',
                    'Meningkatkan mutu sumber daya manusia kesehatan yang profesional, beretika, dan melayani dengan sepenuh hati.',
                    'Memperkuat integrasi pelayanan kesehatan lintas klaster siklus hidup sesuai standar ILP Kemenkes RI.',
                ],
                'wilayah_kerja'     => 'UPTD Puskesmas Kecamatan Cilimus terdiri dari 7 desa binaan dengan cakupan luas wilayah 14,77 km² dan jumlah penduduk sasaran 39.011 jiwa.',
                'luas_wilayah'      => '14,77 km²',
                'logo'              => 'uploads/profil/logo-puskesmas.jpg',
                'strukt_organisasi' => 'uploads/profil/sotk-cilimus.jpg',
                'foto_fasilitas'    => 'uploads/profil/gedung-puskesmas.jpg',
                'no_telepon'        => '(0232) 614403',
                'alamat'            => 'Jl. Raya Cilimus No. 219, Kec. Cilimus, Kab. Kuningan, Jawa Barat 45556',
                'email'             => 'puskesmascilimusceria@gmail.com',
                'koordinat_peta'    => '-6.874796567264648,108.49436727408839',
                'wa_number'         => '6281123456789',
            ]);
        }

        // 3. SEED 5 KLASTER ILP KEMENKES
        $k1 = KlasterILP::firstOrCreate(
            ['slug' => 'klaster-1-manajemen'],
            [
                'nama'      => 'Klaster 1: Manajemen Puskesmas',
                'deskripsi' => 'Pengelolaan ketatausahaan, perencanaan anggaran, manajemen sumber daya, mutu pelayanan, serta sistem informasi kesehatan.',
            ]
        );

        $k2 = KlasterILP::firstOrCreate(
            ['slug' => 'klaster-2-ibu-dan-anak'],
            [
                'nama'      => 'Klaster 2: Pelayanan Ibu & Anak',
                'deskripsi' => 'Pelayanan kesehatan ibu hamil, bersalin, nifas, bayi baru lahir, balita, anak usia prasekolah, dan remaja (KIA/KB/MTBS).',
            ]
        );

        $k3 = KlasterILP::firstOrCreate(
            ['slug' => 'klaster-3-dewasa-dan-lansia'],
            [
                'nama'      => 'Klaster 3: Usia Dewasa & Lansia',
                'deskripsi' => 'Skrining kesehatan berkala, pengelolaan penyakit tidak menular (hipertensi, diabetes), pelayanan lansia resti, dan Prolanis.',
            ]
        );

        $k4 = KlasterILP::firstOrCreate(
            ['slug' => 'klaster-4-penyakit-menular'],
            [
                'nama'      => 'Klaster 4: Penanggulangan Penyakit Menular',
                'deskripsi' => 'Surveilans epidemiologi, imunisasi, penanggulangan TB-DOTS, kusta, DBD, HIV-AIDS, serta penyehatan kesehatan lingkungan.',
            ]
        );

        $k5 = KlasterILP::firstOrCreate(
            ['slug' => 'lintas-klaster'],
            [
                'nama'      => 'Lintas Klaster: Gawat Darurat & Penunjang',
                'deskripsi' => 'Pelayanan Unit Gawat Darurat (UGD 24 Jam), rawat persalinan PONED, instalasi farmasi, dan laboratorium klinis.',
            ]
        );

        // 4. SEED POLIKLINIK & UNIT LAYANAN
        Layanan::firstOrCreate(
            ['slug' => 'poli-umum'],
            [
                'nama_poli'      => 'Poli Pemeriksaan Umum',
                'deskripsi'      => 'Pelayanan pemeriksaan kesehatan umum, konsultasi medis, diagnosa penyakit, dan rujukan tingkat lanjut untuk masyarakat umum segala usia.',
                'jadwal_praktik' => 'Senin–Jumat | 07:30–12:00 WIB',
                'tenaga_medis'   => 'dr. Hendra Wijaya & Tim Medis',
                'status'         => 'aktif',
                'klaster_id'     => $k3->id,
            ]
        );

        Layanan::firstOrCreate(
            ['slug' => 'poli-gigi'],
            [
                'nama_poli'      => 'Poli Gigi & Mulut',
                'deskripsi'      => 'Pelayanan kesehatan gigi dan mulut komprehensif meliputi penambalan gigi, pencabutan, pembersihan karang gigi (scaling), dan edukasi kebersihan mulut.',
                'jadwal_praktik' => 'Senin–Jumat | 07:30–12:00 WIB',
                'tenaga_medis'   => 'drg. Santi Widyajanti',
                'status'         => 'aktif',
                'klaster_id'     => $k3->id,
            ]
        );

        Layanan::firstOrCreate(
            ['slug' => 'poli-kia-kb'],
            [
                'nama_poli'      => 'Poli KIA, KB & Imunisasi',
                'deskripsi'      => 'Pemeriksaan antenatal care (ANC) ibu hamil, imunisasi dasar lengkap bayi/balita, pelayanan alat kontrasepsi KB, dan pemantauan gizi anak.',
                'jadwal_praktik' => 'Senin–Jumat | 07:30–12:00 WIB',
                'tenaga_medis'   => 'Bd. Hj. Titin Suprihatin, S.Tr.Keb',
                'status'         => 'aktif',
                'klaster_id'     => $k2->id,
            ]
        );

        Layanan::firstOrCreate(
            ['slug' => 'ugd-24-jam'],
            [
                'nama_poli'      => 'UGD & Persalinan 24 Jam',
                'deskripsi'      => 'Penanganan kasus gawat darurat medis cepat 24 jam non-stop serta fasilitas persalinan normal darurat PONED oleh dokter jaga dan bidan siaga.',
                'jadwal_praktik' => 'Setiap Hari | 24 Jam Non-Stop',
                'tenaga_medis'   => 'Tim Dokter Jaga & Bidan Siaga PONED',
                'status'         => 'aktif',
                'klaster_id'     => $k5->id,
            ]
        );

        // 5. SEED ARTIKEL (Laporan, Berita, & Agenda)
        Post::firstOrCreate(
            ['slug' => 'laporan-akuntabilitas-kinerja-triwulan-iii-2026'],
            [
                'judul'          => 'Laporan Akuntabilitas Kinerja Instansi Triwulan III 2026',
                'isi'            => '<p>Laporan pertanggungjawaban capaian target Standar Pelayanan Minimal (SPM) bidang kesehatan di wilayah kerja UPTD Puskesmas Cilimus.</p>',
                'tipe'           => 'laporan',
                'status'         => 'published',
                'foto_thumbnail' => 'uploads/thumbnails/thumb-laporan-1.jpg',
                'file_pdf'       => 'uploads/laporan/Laporan_Kinerja_TW3_2026.pdf',
                'periode_bulan'  => 'Oktober',
                'periode_tahun'  => 2026,
                'grafik_data'    => [
                    'badge'           => 'Grafik Pencapaian Kerja',
                    'judul'           => 'Capaian Standar Pelayanan Minimal (SPM) Triwulan III 2026',
                    'tipe'            => 'bar',
                    'satuan'          => '%',
                    'label_indikator' => 'Indikator Program',
                    'label_target'    => 'Target',
                    'label_realisasi' => 'Realisasi',
                    'items'           => [
                        ['label' => 'ANC Ibu Hamil K4', 'target' => 95, 'realisasi' => 96.4],
                        ['label' => 'Penimbangan Balita', 'target' => 85, 'realisasi' => 88.6],
                        ['label' => 'Imunisasi Dasar', 'target' => 93, 'realisasi' => 91.2],
                        ['label' => 'Skrining PTM', 'target' => 85, 'realisasi' => 84.5],
                        ['label' => 'Hipertensi Terkendali', 'target' => 80, 'realisasi' => 83.1],
                        ['label' => 'TB-DOTS Sembuh', 'target' => 90, 'realisasi' => 92.4],
                    ],
                ],
                'views'          => 142,
                'klaster_id'     => $k1->id,
                'admin_id'       => $superadmin->id,
            ]
        );

        Post::firstOrCreate(
            ['slug' => 'penyuluhan-bahaya-hipertensi-dan-cek-gula-darah-cibeureum'],
            [
                'judul'          => 'Penyuluhan Bahaya Hipertensi dan Cek Gula Darah Rutin Posbindu Cibeureum',
                'isi'            => '<p>Tim Promosi Kesehatan Puskesmas Cilimus menggelar skrining kesehatan terpadu deteksi dini penyakit tidak menular bagi warga usia produktif.</p>',
                'tipe'           => 'berita',
                'status'         => 'published',
                'foto_thumbnail' => 'uploads/thumbnails/thumb-berita-1.jpg',
                'views'          => 289,
                'klaster_id'     => $k3->id,
                'admin_id'       => $petugas->id,
            ]
        );

        Post::firstOrCreate(
            ['slug' => 'pelaksanaan-pekan-imunisasi-nasional-polio-serentak'],
            [
                'judul'           => 'Pelaksanaan Pekan Imunisasi Nasional (PIN) Polio Serentak Posyandu Melati',
                'isi'             => '<p>Pemberian tetes manis imunisasi polio gratis bagi seluruh balita usia 0–7 tahun guna mencegah kelumpuhan anak.</p>',
                'tipe'            => 'agenda',
                'status'          => 'published',
                'foto_thumbnail'  => 'uploads/thumbnails/thumb-agenda-1.jpg',
                'waktu_kegiatan'  => '2026-11-28 08:30:00',
                'lokasi_kegiatan' => 'Balai Desa Ciawigebang, Cilimus',
                'sasaran_peserta' => 'Balita usia 0–59 bulan bersama orang tua',
                'views'           => 315,
                'klaster_id'      => $k2->id,
                'admin_id'        => $petugas->id,
            ]
        );

        // 6. SEED FEEDBACK SARAN MASYARAKAT
        if (Feedback::count() === 0) {
            Feedback::create([
                'nama_pengirim' => 'Ibu Rahmawati',
                'kontak'        => '081298765432',
                'klaster_id'    => $k2->id,
                'subjek'        => 'Pelayanan Ramah di Loket KIA',
                'isi_pesan'     => 'Terima kasih kepada Bidan dan perawat poli KIA yang sangat sabar dan teliti memeriksa tumbuh kembang anak saya.',
                'status'        => 'baru',
            ]);
        }

        // 7. SEED REMINDER PASIEN & JADWAL
        $rem1 = Reminder::firstOrCreate(
            ['nomor_wa' => '+6281234567890', 'nama_pasien' => 'Ibu Dewi Suryaningsih'],
            [
                'klaster_id'     => $k2->id,
                'tipe_interval'  => 'bulanan',
                'hari_ke'        => 24,
                'jam_kirim'      => '08:00:00',
                'next_run_at'    => '2026-11-24 08:00:00',
                'jadwal'         => 'Setiap Tgl 24',
                'template_pesan' => 'Halo {nama_pasien}, mengingatkan jadwal Posyandu Balita bulanan pada tanggal {tanggal} bersama tim {nama_puskesmas}. Salam sehat.',
                'status'         => 'aktif',
            ]
        );

        $rem2 = Reminder::firstOrCreate(
            ['nomor_wa' => '+6281987654321', 'nama_pasien' => 'Bapak Bambang Sutrisno'],
            [
                'klaster_id'     => $k3->id,
                'tipe_interval'  => 'bulanan',
                'hari_ke'        => 15,
                'jam_kirim'      => '07:30:00',
                'next_run_at'    => '2026-12-15 07:30:00',
                'jadwal'         => 'Setiap Tgl 15',
                'template_pesan' => 'Yth. {nama_pasien}, jadwal kontrol rutin Prolanis & pengambilan obat hipertensi di {nama_puskesmas} jatuh pada {tanggal}. Jangan lupa membawa kartu BPJS.',
                'status'         => 'aktif',
            ]
        );

        // 8. SEED RIWAYAT LOG PENGIRIMAN
        if ($rem1->logs()->count() === 0) {
            ReminderLog::create([
                'reminder_id'    => $rem1->id,
                'waktu_kirim'    => '2026-10-24 08:00:14',
                'pesan_terkirim' => 'Halo Ibu Dewi Suryaningsih, mengingatkan jadwal Posyandu Balita bulanan pada tanggal 24 Oktober 2026 bersama tim UPTD Puskesmas Cilimus. Salam sehat.',
                'status'         => 'berhasil',
                'keterangan'     => 'Terkirim via WhatsApp Gateway API (Status: 200 OK)',
            ]);
        }

        if ($rem2->logs()->count() === 0) {
            ReminderLog::create([
                'reminder_id'    => $rem2->id,
                'waktu_kirim'    => '2026-10-15 07:30:22',
                'pesan_terkirim' => 'Yth. Bapak Bambang Sutrisno, jadwal kontrol rutin Prolanis & pengambilan obat hipertensi di UPTD Puskesmas Cilimus jatuh pada 15 Oktober 2026. Jangan lupa membawa kartu BPJS.',
                'status'         => 'berhasil',
                'keterangan'     => 'Terkirim via WhatsApp Gateway API (Status: 200 OK)',
            ]);
        }

        // 9. SEED DATA PEGAWAI / PEJABAT STRUKTUR ORGANISASI
        $pegawais = [
            [
                'nama_lengkap' => 'dr. Hj. Endah Sulistyowati, M.Kes',
                'nip'          => '19780512 200604 2 009',
                'jabatan'      => 'Kepala UPTD Puskesmas Cilimus',
                'golongan'     => 'Pembina Tk. I (IV/b)',
                'kategori'     => 'pimpinan',
                'tugas'        => 'Penanggung jawab umum operasional fasilitas, kendali mutu pelayanan medis komprehensif, dan kebijakan program kesehatan daerah.',
                'foto'         => 'uploads/pegawai/kepala-puskesmas.jpg',
                'klaster_id'   => null,
                'urutan'       => 1,
                'status'       => 'asn',
            ],
            [
                'nama_lengkap' => 'H. Ade Mulyana, S.Kep., Ners',
                'nip'          => '19820315 200801 1 012',
                'jabatan'      => 'Kepala Sub Bagian Tata Usaha',
                'golongan'     => 'Penata Tk. I (III/d)',
                'kategori'     => 'pimpinan',
                'tugas'        => 'Pengendali tata kelola kepegawaian ASN/Non-ASN, akuntabilitas keuangan BLUD, administrasi surat, dan sistem informasi puskesmas.',
                'foto'         => 'uploads/pegawai/kasubbag-tu.jpg',
                'klaster_id'   => $k1->id,
                'urutan'       => 2,
                'status'       => 'asn',
            ],
            [
                'nama_lengkap' => 'Hj. Nining Sartika, S.ST',
                'nip'          => '19800721 200501 2 008',
                'jabatan'      => 'Penanggung Jawab Klaster 1',
                'golongan'     => 'Penata (III/c)',
                'kategori'     => 'klaster',
                'tugas'        => 'Koordinasi perencanaan program puskesmas terpadu (RUK/RPK), lokakarya mini lintas sektor, evaluasi SPM, dan kepatuhan akreditasi.',
                'foto'         => 'uploads/pegawai/pj-klaster-1.jpg',
                'klaster_id'   => $k1->id,
                'urutan'       => 3,
                'status'       => 'asn',
            ],
            [
                'nama_lengkap' => 'dr. Ratna Wulandari',
                'nip'          => '19860410 201101 2 015',
                'jabatan'      => 'Penanggung Jawab Klaster 2',
                'golongan'     => 'Pembina (IV/a)',
                'kategori'     => 'klaster',
                'tugas'        => 'Mengkoordinasikan Poli KIA/KB, Manajemen Terpadu Balita Sakit (MTBS), imunisasi terpadu, ruang laktasi, dan percepatan penurunan stunting.',
                'foto'         => 'uploads/pegawai/pj-klaster-2.jpg',
                'klaster_id'   => $k2->id,
                'urutan'       => 4,
                'status'       => 'asn',
            ],
            [
                'nama_lengkap' => 'dr. Hendra Wijaya',
                'nip'          => '19841103 201001 1 018',
                'jabatan'      => 'Penanggung Jawab Klaster 3',
                'golongan'     => 'Penata Tk. I (III/d)',
                'kategori'     => 'klaster',
                'tugas'        => 'Pelayanan Poli Penyakit Tidak Menular (PTM), hipertensi, diabetes melitus (Prolanis), skrining usia produktif, dan Posbindu Lansia.',
                'foto'         => 'uploads/pegawai/pj-klaster-3.jpg',
                'klaster_id'   => $k3->id,
                'urutan'       => 5,
                'status'       => 'asn',
            ],
            [
                'nama_lengkap' => 'Ns. Asep Saefullah, S.Kep',
                'nip'          => '19890214 201402 1 003',
                'jabatan'      => 'Penanggung Jawab Klaster 4',
                'golongan'     => 'Penata Muda Tk. I (III/b)',
                'kategori'     => 'klaster',
                'tugas'        => 'Penanganan TB-DOTS, DBD, pencegahan zoonosis, kewaspadaan dini surveilans epidemiologi 12 desa binaan, dan kesehatan lingkungan.',
                'foto'         => 'uploads/pegawai/pj-klaster-4.jpg',
                'klaster_id'   => $k4->id,
                'urutan'       => 6,
                'status'       => 'asn',
            ],
            [
                'nama_lengkap' => 'dr. M. Fajar Sidik',
                'nip'          => '19900824 201601 1 007',
                'jabatan'      => 'Penanggung Jawab Lintas Klaster',
                'golongan'     => 'Penata Muda (III/a)',
                'kategori'     => 'lintas',
                'tugas'        => 'Siaga medis triase kegawatdaruratan 24 jam, kesiapsiagaan ambulans, persalinan normal PONED, dan sistem rujukan cepat RSUD.',
                'foto'         => 'uploads/pegawai/pj-lintas-klaster.jpg',
                'klaster_id'   => $k5->id,
                'urutan'       => 7,
                'status'       => 'asn',
            ],
            [
                'nama_lengkap' => 'apt. Siti Rahmawati, S.Farm',
                'nip'          => '19920108 201704 2 006',
                'jabatan'      => 'Koordinator Pelayanan Farmasi',
                'golongan'     => 'Penata Muda (III/a)',
                'kategori'     => 'lintas',
                'tugas'        => 'Tata kelola obat rasional, verifikasi dispensing resep, pengelolaan rantai dingin vaksin, dan ketersediaan stok obat emergensi.',
                'foto'         => 'uploads/pegawai/koordinator-farmasi.jpg',
                'klaster_id'   => $k5->id,
                'urutan'       => 8,
                'status'       => 'asn',
            ],
            [
                'nama_lengkap' => 'Dadan Ramdani, A.Md.AK',
                'nip'          => '19930519 201902 1 004',
                'jabatan'      => 'Koordinator Laboratorium Medik',
                'golongan'     => 'Pengatur Tk. I (II/d)',
                'kategori'     => 'lintas',
                'tugas'        => 'Diagnostik klinis hematologi lengkap, kimia darah, tes cepat molekuler (TCM) Tuberkulosis, skrining triple eliminasi ibu hamil, dan urinalisis.',
                'foto'         => 'uploads/pegawai/koordinator-lab.jpg',
                'klaster_id'   => $k5->id,
                'urutan'       => 9,
                'status'       => 'asn',
            ],
        ];

        foreach ($pegawais as $pegawai) {
            Pegawai::firstOrCreate(
                ['nip' => $pegawai['nip']],
                $pegawai
            );
        }

        // 10. SEED CAROUSEL BANNER BERANDA (Hanya Berisi Gambar)
        if (Carousel::count() === 0) {
            Carousel::create([
                'gambar' => 'uploads/carousel/banner-gedung-puskesmas.jpg',
                'urutan' => 1,
                'status' => 'aktif',
            ]);

            Carousel::create([
                'gambar' => 'uploads/carousel/banner-kegiatan-posyandu.jpg',
                'urutan' => 2,
                'status' => 'aktif',
            ]);

            Carousel::create([
                'gambar' => 'uploads/carousel/banner-ugd-24jam.jpg',
                'urutan' => 3,
                'status' => 'aktif',
            ]);
        }

        // 11. SEED 12 DESA BINAAN WILAYAH KERJA CILIMUS
        $this->call(DesaBinaanSeeder::class);

        // 12. SEED JADWAL BUKA PUSKESMAS & LOKET PENDAFTARAN
        $this->call(JadwalBukaSeeder::class);
    }
}

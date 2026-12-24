# Portal Informasi Resmi & CMS UPTD Puskesmas Cilimus

Sistem informasi berbasis web untuk **UPTD Puskesmas Cilimus, Dinas Kesehatan Kabupaten Kuningan**. Aplikasi ini memadukan portal layanan informasi publik berbasis **Integrasi Layanan Primer (ILP)** dan panel administrasi terpadu (Backoffice CMS) lengkap dengan fitur **otomasi pengingat WhatsApp pasien** melalui gateway **Fonnte**.

---

## Teknologi yang Digunakan

- **Backend**: PHP `^8.3`, Laravel Framework `^13.17`, Laravel Breeze `^2.4`
- **Frontend**: Blade Templates, Tailwind CSS `^3.1`, Alpine.js `^3.4`, Vite `^8.0`
- **Database**: SQLite (default lokal) / MySQL-kompatibel melalui Eloquent ORM & Migrations
- **Gateway WhatsApp**: API Fonnte (`WHATSAPP_API_URL=https://api.fonnte.com/send`) + Laravel Scheduler
- **Pengujian**: PHPUnit `^12.5`

---

## Fitur Utama

### 1. Portal Publik
- **Beranda (`/`)**: Banner carousel dinamis, ringkasan jam operasional pendaftaran & UGD 24 jam, kontak gawat darurat (`(0232) 614403` / `119`), daftar **Layanan Poliklinik**, sorotan Laporan Program Kerja, Berita Kesehatan, Agenda Kegiatan, peta lokasi Google Maps, dan Maklumat Pelayanan.
- **Profil Puskesmas (`/profil/*`)**:
  - **Visi, Misi & Tata Nilai** (`/profil/visi-misi`)
  - **Struktur Organisasi (SOTK)** (`/profil/struktur`): Tampilan bagan zoomable, tombol **Unduh Foto Bagan** (`/profil/struktur/unduh-bagan`), serta daftar pimpinan dan penanggung jawab klaster dengan status **ASN / Non-ASN**.
  - **Wilayah Kerja** (`/profil/wilayah`): Ringkasan luas wilayah, penduduk sasaran, dan daftar desa binaan yang dihitung otomatis dari database.
  - **Fasilitas & Sarana** (`/profil/fasilitas`): Galeri ruangan dan sarana prasarana pelayanan kesehatan.
- **Layanan Kesehatan (`/layanan`, `/layanan/{slug}`, `/layanan/alur`)**: Katalog poliklinik per klaster ILP, detail jadwal/tenaga medis tiap poli, serta panduan **Alur Pelayanan Pasien** dan jadwal buka dinamis (Pendaftaran & UGD/PONED).
- **Informasi & Publikasi (`/informasi`, `/informasi/{slug}`)**: Publikasi laporan kinerja (dengan dukungan grafik & tabel capaian program), berita kesehatan, agenda kegiatan, serta unduh lampiran PDF resmi (`/informasi/{slug}/unduh-pdf`).
- **Kontak & Saran (`/kontak`)**: Informasi alamat, hotline UGD, WhatsApp Humas, email kedinasan, tautan media sosial resmi (Facebook & Instagram), serta formulir kritik dan saran masyarakat.

### 2. Backoffice Admin CMS (`/admin/*`)
- **Dashboard Utama CMS (`/admin/dashboard`)**: Statistik total publikasi, layanan aktif per klaster ILP, kritik/saran baru, serta riwayat ringkas pengiriman reminder WhatsApp.
- **Kelola Informasi (`/admin/posts`)**: Tambah, edit, filter, dan hapus konten Laporan Program Kerja (termasuk editor grafik & tabel), Berita, atau Agenda beserta thumbnail dan dokumen PDF.
- **Kelola Klaster ILP & Layanan (`/admin/klaster`, `/admin/layanan`)**: Manajemen klaster ILP, data poliklinik, serta pengaturan dinamis **Jadwal Buka Puskesmas** (`loket` dan `ugd`) berdasarkan hari dan rentang jam.
- **Kelola Profil Puskesmas (`/admin/profil`)**: Pengaturan visi, misi, foto fasilitas, kontak kantor/WhatsApp, luas wilayah, serta manajemen data **Desa Binaan**.
- **Kelola Pegawai & SOTK (`/admin/pegawai`)**: Manajemen data pejabat/staf (kategori pimpinan/klaster/lintas, golongan, status **ASN / Non-ASN**) serta unggah/hapus gambar bagan SOTK.
- **Kelola Carousel Beranda (`/admin/carousel`)**: Pengelolaan slide banner beranda beserta urutan dan status aktif.
- **Kotak Saran Warga (`/admin/saran`)**: Daftar kritik & saran masyarakat, penandaan status sudah dibaca, dan tindak lanjut ke WhatsApp pengirim.
- **Otomasi Reminder WhatsApp (`/admin/reminders/*`)**:
  - Tab **Pasien Terdaftar**: Pendaftaran dan pengelolaan data nomor WhatsApp pasien serta klaster layanan.
  - Tab **Jadwal & Template**: Pengaturan frekuensi (`harian`, `mingguan`, `bulanan`, `sekali`), jam kirim, template pesan dinamis (`{nama}`, `{klinik}`, `{tanggal}`, `{jam}`), serta pengujian koneksi gateway Fonnte.
  - Tab **Log Pengiriman**: Pemantauan status pengiriman (`sent` / `failed`), fitur kirim ulang (*retry*), serta ekspor rekapitulasi ke Excel (CSV) dan PDF.
- **Manajemen Akun Admin (`/admin/users`)** *(khusus `superadmin`)*: Pengelolaan akun pengelola (`superadmin` / `admin`) dan status akun (`aktif` / `nonaktif`).

---

## Struktur Utama Proyek

```text
app/
├── Console/Commands/SendWhatsAppReminders.php   # Command cron pengirim reminder WA
├── Http/Controllers/
│   ├── Admin/                                   # Controller CMS & otomasi reminder
│   └── Public/                                  # Controller halaman portal publik
├── Models/                                      # Model Eloquent (Layanan, KlasterILP, Post, dll.)
└── Services/WhatsAppGatewayService.php          # Integrasi pengiriman pesan Fonnte
database/
├── migrations/                                  # Skema & migrasi data Puskesmas
└── seeders/                                     # Seeder awal (Admin, Klaster, Desa Binaan, Jadwal Buka)
resources/views/
├── admin/                                       # Tampilan Backoffice CMS
├── public/                                      # Tampilan Portal Publik
├── components/                                  # Komponen UI (navbar, topbar, footer, tombol admin)
└── layouts/                                     # Layout utama publik & admin
routes/
├── web.php                                      # Definisi route publik & /admin
└── console.php                                  # Penjadwalan reminder:send-daily tiap menit
```

---

## Instalasi & Menjalankan Secara Lokal

1. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

2. **Konfigurasi file environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database serta token WhatsApp Fonnte pada `.env`:
   ```env
   WHATSAPP_API_URL=https://api.fonnte.com/send
   WHATSAPP_API_KEY=token_fonnte_anda
   ```

3. **Jalankan migrasi, seeder, dan storage link**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

4. **Build aset frontend & jalankan aplikasi**
   ```bash
   npm run build
   php artisan serve
   ```

5. **Aktifkan Scheduler untuk Pengiriman Reminder Otomatis**
   ```bash
   php artisan schedule:work
   ```
   Atau jalankan secara manual untuk pengujian langsung:
   ```bash
   php artisan reminder:send-daily
   ```

---

## Akun Bawaan Seeder (`DatabaseSeeder`)

Untuk masuk ke panel admin (`/admin/login`) setelah menjalankan `php artisan db:seed`:

| Peran | Username | Email | Password Default |
| :--- | :--- | :--- | :--- |
| Superadmin | `superadmin` | `superadmin@puskesmascilimus.id` | `password` |
| Admin / Petugas | `petugas_kia` | `petugas_kia@puskesmascilimus.id` | `password` |

*(Harap segera ubah kata sandi bawaan sebelum digunakan di lingkungan produksi.)*

---

## Pengujian Otomatis

Untuk menjalankan seluruh feature dan unit test:

```bash
php artisan test --no-ansi
```

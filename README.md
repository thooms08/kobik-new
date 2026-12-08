# Sistem Informasi Diskominfo

Aplikasi web internal milik **Dinas Komunikasi dan Informatika** untuk membantu pengelolaan dokumen komunikasi, lampiran pemberitaan, dan rekapitulasi pengaduan masyarakat.

---

## Deskripsi Proyek

Sistem ini mempermudah proses penerbitan dan pengarsipan tiga jenis dokumen utama:

- **Surat Rekomendasi Komunikasi** - penerbitan surat rekomendasi resmi beserta daftar isu, penerima surat, dan isi komunikasi.
- **Lampiran Media Sosial** - pencatatan pemberitaan dari akun media sosial instansi beserta foto pendukung.
- **Lampiran Koran** - pencatatan berita dari media cetak beserta foto kliping.

Selain itu, sistem menyediakan fitur **Rekapitulasi Pengaduan Masyarakat** yang membaca data dari file Excel (LAPOR! dan Tangkar), menganalisisnya, lalu menghasilkan laporan dalam format Word (.docx) maupun PDF.

Akses sistem dibagi menjadi dua peran: **Admin** (pengelola akun dan pemantau aktivitas) dan **Staff** (operator dokumen).

---

## Teknologi yang Digunakan

### Backend
| Komponen | Versi | Keterangan |
|---|---|---|
| PHP | ^8.3 | Bahasa pemrograman utama |
| Laravel | ^13 | Framework backend |
| Laravel Tinker | ^3.0 | REPL interaktif untuk debugging |
| Laravel Sail | ^1.68 | Lingkungan Docker (opsional, untuk development) |

### Pemrosesan Dokumen
| Library | Versi | Keterangan |
|---|---|---|
| `mpdf/mpdf` | ^8.3 | Generate PDF (surat rekomendasi, lampiran) |
| `barryvdh/laravel-dompdf` | ^3.1 | Generate PDF alternatif |
| `phpoffice/phpword` | ^1.4 | Generate file Word (.docx) rekapitulasi |
| `phpoffice/phpspreadsheet` | ^5.10 | Membaca file Excel (.xlsx) pengaduan |

### Frontend
| Komponen | Versi | Keterangan |
|---|---|---|
| Vite | ^8.0 | Build tool & asset bundler |
| Tailwind CSS | ^4.0 | Utility-first CSS framework |
| Laravel Vite Plugin | ^3.1 | Integrasi Vite dengan Laravel |
| Instrument Sans (Bunny Fonts) | - | Font utama UI |

### Database & Storage
| Komponen | Keterangan |
|---|---|
| MySQL | Database utama (production) |
| SQLite | Database default untuk development lokal |
| Local Storage (disk `public`) | Penyimpanan file gambar upload |

---

## Struktur Direktori

```
project-diskominfo/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php              # Login & logout
│   │   │   ├── DocumentController.php          # Halaman utama dokumen & download semua
│   │   │   ├── DRecomendationController.php    # Surat rekomendasi (CRUD + PDF)
│   │   │   ├── DSocmedController.php           # Lampiran media sosial (CRUD + PDF)
│   │   │   ├── DNewspaperController.php        # Lampiran koran (CRUD + PDF)
│   │   │   ├── CompRecapController.php         # Rekapitulasi pengaduan (index, CRUD)
│   │   │   ├── CompRecapWordController.php     # Generate Word/PDF rekapitulasi
│   │   │   ├── StaffAccountController.php      # Manajemen akun staff (admin only)
│   │   │   ├── TrackController.php             # Riwayat aktivitas (admin only)
│   │   │   ├── ProfileController.php           # Profil pengguna
│   │   │   └── AdminProfileController.php      # Profil admin
│   │   └── Middleware/
│   │       ├── AdminOnly.php                   # Pembatasan akses khusus admin
│   │       └── SecurityHeaders.php             # HTTP security headers
│   ├── Models/
│   │   ├── User.php                            # Pengguna (admin/staff)
│   │   ├── Recomendation.php                   # Surat rekomendasi
│   │   ├── Issue.php                           # Isu dalam rekomendasi
│   │   ├── Dear.php                            # Penerima surat
│   │   ├── RComunication.php                   # Isi komunikasi
│   │   ├── RInstation.php                      # Instansi terkait isu
│   │   ├── RTittle.php                         # Judul berita per isu
│   │   ├── RSource.php                         # Sumber berita
│   │   ├── Socmed.php                          # Data media sosial
│   │   ├── Simage.php                          # Foto lampiran medsos
│   │   ├── SInstation.php                      # Instansi terkait medsos
│   │   ├── Newspaper.php                       # Data koran
│   │   ├── Nimage.php                          # Foto lampiran koran
│   │   ├── DocumentBundle.php                  # Bundel dokumen (rekomendasi+medsos+koran)
│   │   ├── Report.php                          # Laporan rekapitulasi pengaduan
│   │   ├── DropExcel.php                       # File Excel yang di-upload untuk rekap
│   │   ├── InstansiAlias.php                   # Pemetaan nama instansi (LAPOR! ↔ Tangkar)
│   │   └── ActivityLog.php                     # Log aktivitas pengguna
│   ├── Services/
│   │   └── CompRecap/
│   │       ├── ComplaintAggregator.php         # Agregasi data pengaduan dari Excel
│   │       ├── DocxReportBuilder.php           # Pembangun dokumen Word
│   │       ├── ReportAssembler.php             # Perakit laporan akhir
│   │       ├── TextHelper.php                  # Helper teks (terbilang, format, dll)
│   │       └── XlsxStreamReader.php            # Pembaca streaming file Excel besar
│   └── Providers/
│       └── AppServiceProvider.php
├── database/
│   ├── migrations/                             # Semua migrasi database
│   └── seeders/
├── resources/
│   ├── css/
│   │   ├── app.css                             # CSS utama dashboard
│   │   ├── index.css                           # CSS halaman beranda
│   │   └── auth/login.css                      # CSS halaman login
│   ├── js/
│   │   ├── app.js                              # JS utama dashboard
│   │   ├── index.js                            # JS halaman beranda
│   │   └── auth/login.js                       # JS halaman login
│   └── views/
│       ├── index.blade.php                     # Halaman beranda publik
│       ├── auth/                               # View login
│       └── dashboard/
│           ├── index.blade.php                 # Dashboard utama
│           ├── layouts/                        # Layout utama (sidebar, navbar)
│           ├── document/
│           │   ├── index.blade.php             # Daftar dokumen
│           │   ├── action/                     # Form buat/edit dokumen
│           │   │   ├── rekomendasi.blade.php
│           │   │   ├── medsos.blade.php
│           │   │   └── koran.blade.php
│           │   ├── generate/                   # Template PDF
│           │   │   ├── pdf-rekomendasi.blade.php
│           │   │   ├── pdf-medsos.blade.php
│           │   │   └── pdf-koran.blade.php
│           │   └── partials/                   # Komponen tampilan parsial
│           ├── com-recap/                      # View rekapitulasi pengaduan
│           ├── staff/                          # View manajemen akun staff
│           └── track/                          # View riwayat aktivitas
├── routes/
│   └── web.php                                 # Semua definisi route
├── public/
│   ├── build/                                  # Asset hasil vite build
│   └── storage -> storage/app/public           # Symlink (dibuat via storage:link)
├── storage/
│   └── app/public/
│       └── assets/
│           ├── newspaper-images/               # Foto upload lampiran koran
│           └── socmed-images/                  # Foto upload lampiran medsos
├── .env                                        # Konfigurasi environment
├── .env.example                                # Template konfigurasi
├── composer.json
├── package.json
└── vite.config.js
```

---

## Struktur Database

### Tabel Pengguna

| Tabel | Kolom Utama | Keterangan |
|---|---|---|
| `users` | `id`, `name`, `username`, `email`, `password`, `role` (`admin`/`staff`), `status`, `deleted_at` | Akun pengguna dengan soft delete |
| `sessions` | `id`, `user_id`, `ip_address`, `user_agent`, `last_activity` | Sesi login (driver: database) |
| `activity_logs` | `id`, `user_id`, `action`, `document_type`, `document_label` | Riwayat aktivitas pengguna |

### Tabel Dokumen

| Tabel | Kolom Utama | Keterangan |
|---|---|---|
| `recomendations` | `id`, `uuid`, `reference_number`, `domination`, `conclusion`, `letter_date` | Surat rekomendasi |
| `issues` | `id`, `recomendation_id`, `category` | Isu dalam surat rekomendasi |
| `dears` | `id`, `recomendation_id`, `name` | Penerima surat rekomendasi |
| `r_comunications` | `id`, `recomendation_id`, `issue_id`, `content` | Isi komunikasi |
| `r_instations` | `id`, `issue_id`, `name` | Instansi terkait isu |
| `r_tittle` | `id`, `issue_id`, `tanggal`, `long_tittle`, `source` | Judul berita per isu |
| `r_sources` | `id`, `r_tittle_id`, `other_name`, `update`, `qty` | Sumber berita |
| `socmeds` | `id`, `uuid`, `group_uuid`, `socmed_account`, `news` | Data lampiran media sosial |
| `s_images` | `id`, `socmed_id`, `image` | Foto lampiran media sosial (nama file) |
| `s_instations` | `id`, `socmed_id`, `name` | Instansi terkait medsos |
| `newspapers` | `id`, `uuid`, `group_uuid`, `media_name`, `news` | Data lampiran koran |
| `n_images` | `id`, `newspaper_id`, `image` | Foto lampiran koran (nama file) |
| `document_bundles` | `id`, `uuid`, `recomendation_id`, `socmed_id`, `newspaper_id` | Pengelompokan dokumen |

> `group_uuid` pada `socmeds` dan `newspapers` mengelompokkan beberapa baris menjadi satu dokumen lampiran.

### Tabel Rekapitulasi Pengaduan

| Tabel | Kolom Utama | Keterangan |
|---|---|---|
| `reports` | `id`, `uuid`, `name`, `user_id`, `bulan`, `tahun`, `nama_ttd`, `nip_ttd`, `pangkat`, `bulan_ttd`, `mapping` | Laporan rekapitulasi |
| `drop_excel` | `id`, `report_id`, `file_tangkar`, `file_rekap_tangkar`, `file_lapor`, `file_rekap_lapor`, `files_meta` | File Excel sumber data |
| `instansi_aliases` | `id`, `lapor_key`, `lapor_name`, `tangkar_key`, `tangkar_name` | Pemetaan nama instansi lintas sistem |

---

## Cara Penggunaan

### Prasyarat

Pastikan tersedia:
- PHP >= 8.3
- Composer
- Node.js >= 18 & npm
- MySQL (atau SQLite untuk development)

### Instalasi

**1. Clone dan masuk ke direktori proyek**
```bash
git clone <url-repo> project-diskominfo
cd project-diskominfo
```

**2. Install dependensi PHP**
```bash
composer install
```

**3. Salin file konfigurasi dan generate key**
```bash
cp .env.example .env
php artisan key:generate
```

**4. Konfigurasi database di `.env`**

Untuk MySQL lokal:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=diskominfo_db
DB_USERNAME=root
DB_PASSWORD=
```

Untuk SQLite (development cepat):
```env
DB_CONNECTION=sqlite
```
Lalu buat file database-nya:
```bash
touch database/database.sqlite
```

**5. Jalankan migrasi database**
```bash
php artisan migrate
```

**6. Buat symlink storage**
```bash
php artisan storage:link
```

**7. Install dependensi frontend dan build asset**
```bash
npm install
npm run build
```

**8. Jalankan server**
```bash
php artisan serve
```

Aplikasi dapat diakses di `http://localhost:8000`.

---

### Troubleshooting Umum

**`vite: Permission denied` saat `npm run build`**

Binary vite tidak memiliki execute permission, biasanya terjadi setelah `node_modules` di-copy atau di-clone tanpa mempertahankan permission:
```bash
rm -rf node_modules package-lock.json
npm install
```

**Foto upload tidak muncul di halaman edit**

Symlink `public/storage` belum dibuat. Jalankan:
```bash
php artisan storage:link
```

**Error 500 - `getaddrinfo for mysql failed`**

Terjadi jika project dikonfigurasi untuk Docker Sail (`DB_HOST=mysql`) tapi dijalankan dengan `php artisan serve` di luar Docker. Ubah di `.env`:
```env
DB_HOST=127.0.0.1
```

---

### Penggunaan dengan ngrok (akses publik)

Setelah server berjalan di port 8000, jalankan ngrok:
```bash
ngrok http 8000
```

Salin URL ngrok yang diberikan (misal `https://xxxx.ngrok-free.app`), lalu update `.env`:
```env
APP_URL=https://xxxx.ngrok-free.app
```

Kemudian clear config:
```bash
php artisan config:clear
```

---

### Penggunaan Fitur

#### Login
Buka `http://localhost:8000/login`, masukkan username dan password. Sistem membatasi 5 percobaan login per menit per IP.

#### Penerbitan Dokumen
1. Masuk ke menu **Dokumen** dari sidebar.
2. Pilih jenis dokumen: **Surat Rekomendasi**, **Lampiran Medsos**, atau **Lampiran Koran**.
3. Isi form, tambah baris jika diperlukan, unggah foto (JPG/PNG/WEBP, maks. 2 MB per file).
4. Klik **Simpan** untuk menyimpan, atau **Simpan & Cetak** untuk langsung mengunduh PDF.
5. Dokumen yang sudah disimpan dapat diedit, dicetak ulang, atau dihapus dari halaman detail.

#### Rekapitulasi Pengaduan
1. Masuk ke menu **Rekapitulasi** dari sidebar.
2. Klik **Buat Laporan Baru**.
3. Upload file Excel dari sistem **LAPOR!** dan **Tangkar**.
4. Sistem menganalisis data secara otomatis dan menampilkan pratinjau rekapitulasi.
5. Unduh hasilnya sebagai file **Word (.docx)** atau **PDF**.

#### Manajemen Akun Staff *(Admin only)*
1. Masuk ke menu **Staff** dari sidebar.
2. Tambah akun staff baru dengan mengisi nama, username, email, dan password.
3. Akun dapat dinonaktifkan atau dihapus (soft delete) tanpa menghilangkan riwayat aktivitas.

#### Riwayat Aktivitas *(Admin only)*
Tersedia di menu **Track** - menampilkan seluruh log aksi (buat/edit/hapus dokumen) beserta waktu dan pelaku.

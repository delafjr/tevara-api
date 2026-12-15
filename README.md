# 🚀 Tevara API (Laravel 11)

**Tevara API** adalah layanan *backend* untuk proyek **Project Based Learning (PBL)** berupa **Sistem Manajemen Teaching Factory (TeFa)** yang mengelola alur pengajuan proposal proyek, kontrak SPK, penugasan tim dan task, pengujian UAT, serah terima (BAST), pembayaran, hingga layanan garansi & *maintenance*.

---

## 📋 Daftar Isi
1. [Anggota Tim Pengembang](#1-anggota-tim-pengembang)
2. [Prasyarat Sistem](#2-prasyarat-sistem)
3. [Panduan Instalasi & Menjalankan API](#3-panduan-instalasi--menjalankan-api)
4. [Dokumentasi Endpoint (Swagger)](#4-dokumentasi-endpoint-swagger)
5. [Daftar Tabel Database](#5-daftar-tabel-database)
6. [Daftar Role Pengguna](#6-daftar-role-pengguna)

---

## 1. Anggota Tim Pengembang

| No | Nama Lengkap | NIM |
| :-: | :--- | :--- |
| 1 | Alvian Reza Mahardika | `4.33.25.2.02` |
| 2 | Amanda Christina Situmorang | `4.33.25.2.03` |
| 3 | Bagas Idden Listiyanto | `4.33.25.2.05` |
| 4 | Dela Fajar Mulia | `4.33.25.2.07` |
| 5 | Evan Octavian Ramadhan | `4.33.25.2.08` |
| 6 | Hadziq Vinu Mufidany | `4.33.25.2.09` |
| 7 | Irgi Akbar Fahlevi | `4.33.25.2.10` |

---

## 2. Prasyarat Sistem
Pastikan komputer kamu sudah terinstall:
* **PHP** versi 8.2 atau lebih baru (`php -v`)
* **Composer** versi terbaru (`composer -v`)
* **MySQL / MariaDB**
* **Git**

---

## 3. Panduan Instalasi & Menjalankan API

### Langkah 1: Clone Repository
```bash
git clone <URL_REPOSITORY_KAMU>
cd tevara-api
```

### Langkah 2: Install Dependensi PHP
```bash
composer install
```

### Langkah 3: Siapkan File Environment (`.env`)
Salin file template `.env.example` menjadi `.env`, lalu sesuaikan konfigurasi database (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`):
```bash
# Untuk Windows (PowerShell/CMD):
copy .env.example .env

# Atau untuk Git Bash / Linux / macOS:
cp .env.example .env
```

### Langkah 4: Generate Application Key
```bash
php artisan key:generate
```

### Langkah 5: Migrasi & Seeding Database
```bash
php artisan migrate:fresh --seed
```

### Langkah 6: Jalankan Server Lokal
```bash
php artisan serve
```
API dapat diakses melalui: `http://127.0.0.1:8000`

---

## 4. Dokumentasi Endpoint (Swagger)

Seluruh daftar endpoint API tersedia dan dapat diuji langsung melalui Swagger UI di:

```text
http://127.0.0.1:8000/api/documentation
```

---

## 5. Daftar Tabel Database

Berikut daftar tabel utama pada database `tevara_db` (selain tabel bawaan Laravel seperti `cache`, `jobs`, `sessions`, `migrations`, dan `personal_access_tokens`):

| Kategori | Nama Tabel | Keterangan |
| :--- | :--- | :--- |
| **Autentikasi & Role** | `users` | Data akun pengguna (Pengurus TeFa, Jurusan, Dosen, Mahasiswa, Klien) |
| | `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | Manajemen role dan hak akses (Spatie Laravel Permission) |
| **Profil Pengguna** | `lecturer_profiles` | Profil dosen (NIDN, departemen) |
| | `student_profiles` | Profil mahasiswa (NIM, program studi) |
| | `client_profiles` | Profil instansi/perusahaan klien (`EXTERNAL` / `INTERNAL`, alamat, tanda tangan) |
| | `client_pics` | Data PIC (Person in Charge) dari masing-masing klien |
| **Master Data** | `proposal_categories` | Kategori proyek (`Web`, `Mobile`, `Desktop`, `IoT`, `Other`) |
| | `proposal_statuses` | Status alur proposal & proyek (`Draft` hingga `Completed`) |
| | `project_roles` | Role teknis mahasiswa dalam tim (`UI/UX`, `Frontend`, `Backend`, `Fullstack`, `QA Tester`) |
| | `task_categories` | Kategori master task (`Frontend`, `Backend`, `UI/UX`, `Testing`, `Documentation`, `Research`) |
| **Proposal & Proyek** | `proposals` | Data proposal, review kelayakan, kontrak SPK, progres proyek, BAST, dan garansi |
| | `proposal_status_histories` | Riwayat perubahan status proposal beserta catatan dan aktor pengubah |
| | `modules` | Daftar modul/fitur tambahan proyek beserta estimasi biaya dan status persetujuan |
| | `project_teams` | Penugasan mahasiswa ke dalam tim proyek beserta rolenya |
| | `tasks` | Daftar task pengerjaan proyek, progres harian, dan review PM |
| **UAT & Serah Terima** | `uat_results` | Hasil sesi User Acceptance Testing (UAT) proyek |
| | `uat_items` | Detail poin fitur yang diuji pada setiap sesi UAT |
| **Maintenance & Pembayaran** | `project_maintenances` | Periode garansi (`warranty`) dan layanan pemeliharaan (`maintenance`) proyek |
| | `maintenance_tickets` | Tiket laporan bug/kendala selama masa garansi atau maintenance |
| | `warranty_extension_requests` | Pengajuan perpanjangan masa garansi atau maintenance oleh klien |
| | `payments` | Data termin pembayaran proyek maupun perpanjangan maintenance beserta bukti & invoice |
| **Notifikasi** | `notifications` | Notifikasi in-app untuk seluruh role terkait aktivitas proposal, task, UAT, BAST, dan pembayaran |

---

## 6. Daftar Role Pengguna

Sistem menggunakan 5 role utama (`guard_name: web`):

| Role | Deskripsi Singkat |
| :--- | :--- |
| `pengurus_tefa` | Mengelola review kelayakan proposal, kontrak SPK, penunjukan PM, verifikasi pembayaran, UAT/BAST, serta tiket & perpanjangan maintenance |
| `jurusan` | Memantau rekapitulasi proyek, klien, dan performa Teaching Factory di tingkat jurusan |
| `dosen` | Bertindak sebagai Project Manager (PM) yang memimpin tim mahasiswa dan mereview progres task |
| `mahasiswa` | Anggota tim pengembang proyek yang mengerjakan dan melaporkan progres task |
| `klien` | Mengajukan proposal, mengunggah bukti pembayaran, melakukan pengujian & sign-off UAT/BAST, serta melaporkan tiket maintenance |

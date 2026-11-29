# LAPOR-IN — Backend REST API (v0.3.0)

Backend REST API untuk sistem pelaporan dan pemantauan infrastruktur kampus berbasis **Laravel 13** dan **Laravel Sanctum** (Kelompok 8 — Sistem Web dan Seluler Lanjut).

---

## Cara Menjalankan Proyek (Lokal)

1. **Clone repositori dan masuk ke direktori proyek:**
   ```bash
   git clone https://github.com/diazgilmour/laporin.git
   cd laporin
   ```

2. **Install dependensi PHP melalui Composer:**
   ```bash
   composer install
   ```

3. **Konfigurasi environment dan buat application key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan pengaturan koneksi basis data pada berkas `.env` (mendukung SQLite maupun MySQL dengan konfigurasi `DB_CONNECTION=mysql`, `DB_DATABASE=lapor_in`, `DB_USERNAME=root`, `DB_PASSWORD=`).

4. **Jalankan migrasi basis data, seeder data awal, dan tautan penyimpanan berkas:**
   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```

5. **Jalankan server pengembangan lokal:**
   ```bash
   php artisan serve
   ```
   Layanan API dapat diakses melalui base URL `http://127.0.0.1:8000/api/v1`.

---

## Akun Uji Default (Database Seeder)

Perintah `php artisan migrate:fresh --seed` secara otomatis membuat tiga akun bawaan untuk setiap peran pengguna beserta katalog lokasi fasilitas awal:

| Peran (Role) | NIM / NIP | Kata Sandi | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Pelapor** (Mahasiswa/Dosen) | `2320506024` | `password123` | Membuat pengaduan baru beserta unggah foto, melihat riwayat pengaduan sendiri |
| **Petugas Sarpras** | `SRP001` | `password123` | Melihat seluruh pengaduan masuk, memperbarui status penanganan & catatan tindak lanjut |
| **Kepala Bagian Sarpras** | `KBG001` | `password123` | Melihat seluruh pengaduan masuk, mengakses laporan rekapitulasi kinerja bulanan |

---

## Pengujian Otomatis & Kontrak API

* **Menjalankan Feature & Unit Test (PHPUnit):**
  ```bash
  php artisan test
  ```
* **Koleksi Pengujian Endpoint (Restfox / Postman):**
  Berkas `LAPOR-IN_Restfox_Collection_Ready.json` tersedia di direktori utama repositori dan dapat langsung diimpor ke Restfox atau Postman untuk menguji skenario sukses (`200`, `201`, `204`) serta skenario galat (`401`, `403`, `404`, `409`, `422`).

---

## Tim Pengembang (Kelompok 8)

| NIM | Nama Lengkap | Peran & Fokus Implementasi |
| :--- | :--- | :--- |
| `2320506024` | Ridho Diaz Pranantyo | Arsitektur Laravel, integrasi basis data (migration, model, relasi, seeder), konfigurasi CI, dan rilis tag |
| `2330506054` | Khoirunisa Fitri Handayani | Service layer (`ComplaintService` auto-priority & transaksi), validasi `FormRequest`, dan `API Resource` |
| `2320506049` | Muhammad Ridwan Ashari | Autentikasi Sanctum (`AuthController`), endpoint fasilitas (`FacilityController`), dan koleksi uji API |
| `2440506071` | Nadine Rachma Wijaya | Otorisasi RBAC (`ComplaintPolicy`), penanganan galat terpusat (`401`–`429`), dan pengujian otomatis |

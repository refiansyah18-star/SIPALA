<div align="center">

# SIPALA — Sistem Pengaduan dan Layanan Akademik

**Portal Helpdesk & Ticketing Layanan Akademik Terpadu Berbasis Web**  
*Unit Pelaksana Teknis Teknologi Informasi dan Komunikasi (UPT TIK UINSSC)*

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![Database](https://img.shields.io/badge/Database-MySQL%20%7C%20MariaDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Auth](https://img.shields.io/badge/Auth-Bridge%20SSO%20API%20v2%20%2B%20Local-0A5E3D?style=for-the-badge)](#41-autentikasi-hibrida--keamanan-akses)
[![UAT Score](https://img.shields.io/badge/UAT%20Score-93.57%25%20(Layak)-BB8F32?style=for-the-badge)](#2-tujuan-produk--indikator-keberhasilan)

</div>

---

## Daftar Isi

1. [Ringkasan Eksekutif](#1-ringkasan-eksekutif)
2. [Tujuan Produk & Indikator Keberhasilan](#2-tujuan-produk--indikator-keberhasilan)
3. [Akun Demo (Demo Credentials)](#3-akun-demo-demo-credentials)
4. [Product Requirements Document (PRD)](#4-product-requirements-document-prd)
   - [4.1 Latar Belakang & Rumusan Masalah Bisnis](#41-latar-belakang--rumusan-masalah-bisnis)
   - [4.2 Peran Pengguna & Matriks Hak Akses (RBAC)](#42-peran-pengguna--matriks-hak-akses-rbac)
   - [4.3 Spesifikasi Kebutuhan Fungsional](#43-spesifikasi-kebutuhan-fungsional)
   - [4.4 Alur Kerja Tiket & Siklus Status](#44-alur-kerja-tiket--siklus-status)
   - [4.5 Katalog Kategori & Layanan Akademik](#45-katalog-kategori--layanan-akademik)
   - [4.6 Kebutuhan Non-Fungsional & Keamanan](#46-kebutuhan-non-fungsional--keamanan)
5. [Tech Stack & Arsitektur Basis Data](#5-tech-stack--arsitektur-basis-data)
6. [Panduan Instalasi & Menjalankan Lokal](#6-panduan-instalasi--menjalankan-lokal)
7. [Pengujian Otomatis (Automated Testing)](#7-pengujian-otomatis-automated-testing)

---

## 1. Ringkasan Eksekutif

**SIPALA (Sistem Pengaduan dan Layanan Akademik)** adalah aplikasi *helpdesk* dan manajemen tiket berbasis web yang dirancang untuk mendigitalisasi, mengintegrasikan, dan memantau seluruh proses pengajuan keluhan maupun permohonan layanan akademik di lingkungan **UPT TIK UIN Siber Syekh Nurjati Cirebon (UINSSC)**.

Dikembangkan dengan metode rekayasa perangkat lunak **Waterfall** dan **Framework Laravel 12**, SIPALA menyatukan tiga kelompok pemohon utama (**Mahasiswa Aktif**, **Dosen/Pegawai**, dan **Alumni**) dengan tim pengelola layanan (**Staff**, **Admin/Manajer Layanan**, dan **Super Admin**) dalam satu alur kerja terukur berbasis *Service Level Agreement* (SLA), penugasan staf sesuai spesialisasi keahlian, autentikasi tunggal (*Single Sign-On* via Bridge API kampus), verifikasi mandiri akun alumni, panduan aplikasi interaktif (*Interactive App Tour*), hingga pelaporan analitik multi-format (`PDF`, `CSV`, dan `Excel .xlsx`).

---

## 2. Tujuan Produk & Indikator Keberhasilan

| Aspek Sasaran | Kondisi Sebelumnya | Target Solusi SIPALA |
| :--- | :--- | :--- |
| **Saluran Pengaduan** | Terpisah melalui tatap muka & pesan singkat pribadi | Portal *ticketing* satu pintu dengan nomor tiket unik (`SIPALA-...`) |
| **Pelacakan Status** | Pemohon harus menanyakan ulang secara manual | Pelacakan *real-time* via *stepper* status, pelacak publik tanpa login, & notifikasi email |
| **Kelengkapan Syarat** | Berkas sering kurang karena syarat tiap layanan berbeda | Formulir dinamis (*custom fields*) & validasi unggah berkas wajib per layanan |
| **Distribusi Tugas Staf** | Pembagian tugas belum berbasis keahlian & tanpa tenggat jelas | Rekomendasi penugasan multi-staf berlabel **SPESIALIS** + pemantauan deadline **SLA** |
| **Akses Layanan Alumni** | Alumni kehilangan akses karena akun SSO kampus tidak aktif | Jalur registrasi mandiri dengan verifikasi bukti kelulusan & *auto-upgrade* riwayat tiket |
| **Evaluasi & Pelaporan** | Rekapitulasi manual tanpa indeks kepuasan terukur | Grafik analitik SVG, indeks kepuasan bintang 1–5 (CSAT), & ekspor `PDF`/`CSV`/`XLSX` |

> **Hasil Evaluasi Kelayakan (User Acceptance Testing / UAT):**  
> Berdasarkan pengujian UAT bersama perwakilan Mahasiswa, Dosen, Staf, dan Admin lintas lima fakultas (**FITK, FASYA, FUA, FDKI, dan FEBI**), SIPALA memperoleh skor kelayakan **93,57%** (rata-rata **4,68 / 5,00**).

---

## 3. Akun Demo (Demo Credentials)

Setelah menjalankan migrasi dan *seeder* (`php artisan migrate --seed`), Anda dapat masuk melalui halaman `/login` menggunakan akun demo berikut (bisa menggunakan **Email** maupun **Nomor Identitas / NIM / ID**):

### A. Akun Pengelola & Pengguna Lokal (Siap Login Langsung)

| Peran (Role) | Nama Akun | Email Login | ID / NIM Login | Password | Cakupan Hak Akses & Spesialisasi |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | Super Admin Pustikom | `pustikom@sipala.ac.id` | `SA001` | `password` | Akses penuh seluruh modul Admin + **Maintenance Mode (503)**, **Bypass Link**, **Clear Cache**, & **Kelola Akun Admin** |
| **Admin (Manajer)** | Administrator SIPALA | `admin@sipala.ac.id` | `ADM001` | `password` | Verifikasi/tolak tiket, penugasan multi-staf, master kategori & layanan SLA, kelola staf, verifikasi alumni, CSAT, Activity Log, & ekspor laporan |
| **Staff 1** | Staff Akademik 1 | `staff1@sipala.ac.id` | `STF001` | `password` | Spesialis: *KRS / KPRS, KHS, Nilai belum masuk, Kesalahan nilai, Jadwal kuliah* |
| **Staff 2** | Staff Akademik 2 | `staff2@sipala.ac.id` | `STF002` | `password` | Spesialis: *Jadwal ujian, Presensi/perkuliahan, Tugas akhir / skripsi, Kerja Praktik (KP), Yudisium, Wisuda* |
| **Staff 3** | Staff Data & PDDIKTI | `staff3@sipala.ac.id` | `STF003` | `password` | Spesialis: *Perbaikan data pada PDDIKTI, Kesalahan nama/data identitas, Data akademik mahasiswa, Kendala sistem akademik* |
| **Alumni** | Budi Alumni | `alumni@sipala.ac.id` | `20200001` | `password` | Mengajukan 13 layanan khusus alumni, lacak tiket, diskusi tiket, rating layanan, serta kelola profil & ubah kata sandi |

### B. Akun Sivitas Akademika SSO (Bridge API Portal Kampus)

| Peran (Role) | Metode Autentikasi | Keterangan |
| :--- | :--- | :--- |
| **Mahasiswa Aktif** | **SSO Bridge API v2** | Login menggunakan **NIM & kata sandi Portal Akademik UINSSC**. Profil & Program Studi (48 Prodi aktif) disinkronkan otomatis saat login pertama. *(Seeder juga menyertakan data sampel pemilik tiket: `mahasiswa@sipala.ac.id` / NIM `20260001`).* |
| **Dosen / Pegawai** | **SSO Bridge API v2** | Login menggunakan **NIP/NIK & kata sandi Portal Kampus UINSSC**. *(Data sampel pemilik tiket di seeder: `dosen@sipala.ac.id` / NIP `198501012010011001`).* |

> **Catatan Keamanan SSO:** Demi mencegah *bypass* kata sandi lama di basis data lokal, akun bertipe `MAHASISWA` dan `DOSEN_PEGAWAI` (`auth_source = BRIDGE`) secara ketat divalidasi langsung ke endpoint Bridge API kampus, serta menolak akun portal bertipe `orangtua/wali`.

---

## 4. Product Requirements Document (PRD)

### 4.1 Latar Belakang & Rumusan Masalah Bisnis
1. **Fragmentasi Saluran Layanan:** Permohonan surat keterangan, perbaikan nilai, kendala KRS/KHS, hingga perbaikan data PDDIKTI disampaikan secara terpisah tanpa pencatatan terpusat.
2. **Ketidakpastian Status & Waktu Penyelesaian:** Pemohon tidak memiliki nomor tiket untuk melacak progres dan tidak mengetahui estimasi batas waktu penyelesaian (*Service Level Agreement*).
3. **Ketidaksesuaian Dokumen Persyaratan:** Setiap layanan menuntut berkas bukti berbeda (misal KTP, Ijazah, Transkrip, atau KRS), sehingga pengajuan manual memicu bolak-balik konfirmasi.
4. **Kendala Akses Lulusan/Alumni:** Alumni yang sudah lulus tidak lagi memiliki akses SSO aktif, padahal membutuhkan layanan perbaikan data kelulusan dan pelaporan PDDIKTI.
5. **Ketiadaan Analitik & Evaluasi Mutu:** Unit pengelola membutuhkan dasbor pemantauan tiket *Overdue / Near Deadline*, audit trail aktivitas, pengingat penilaian kepuasan (CSAT), dan laporan siap cetak.

---

### 4.2 Peran Pengguna & Matriks Hak Akses (RBAC)

| Fitur / Kapabilitas | Publik (Guest) | Mahasiswa / Dosen | Alumni | Staff | Admin | Super Admin |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| Lacak Status Tiket Publik (`/?track=`) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Pendaftaran Mandiri & Cek Status Verifikasi Alumni | ✅ | — | — | — | — | — |
| Buat Tiket Layanan Sesuai Target Peran & Unggah Berkas | — | ✅ | ✅ | — | — | — |
| Kelola Profil Kontak & Ganti/Reset Password Lokal | — | *(via SSO)* | ✅ | — | — | — |
| Diskusi Singkat pada Tiket Aktif (`DIPROSES`, maks. 50 karakter) | — | ✅ | ✅ | ✅ | ✅ | ✅ |
| Beri Penilaian Bintang 1–5 & Ulasan Kepuasan (CSAT) | — | ✅ | ✅ | — | — | — |
| Kerjakan Tiket Tugas & Unggah Bukti Penyelesaian (`SELESAI`) | — | — | — | ✅ | — | — |
| Verifikasi / Tolak Tiket & Penugasan Multi-Staf Spesialis | — | — | — | — | ✅ | ✅ |
| Kelola Master Kategori, Katalog Layanan, SLA & Syarat Berkas | — | — | — | — | ✅ | ✅ |
| Kelola Akun Staf, Spesialisasi Layanan, & Verifikasi Alumni | — | — | — | — | ✅ | ✅ |
| Ekspor Laporan (`PDF`, `CSV`, `Excel .xlsx`) & Kirim Reminder Rating | — | — | — | *(PDF/CSV)* | ✅ | ✅ |
| Monitoring Audit Trail (`Activity Log`) | — | — | — | — | ✅ | ✅ |
| Mode Pemeliharaan Sistem (`503`), Bypass Token, Clear Cache & Kelola Admin | — | — | — | — | — | ✅ |

---

### 4.3 Spesifikasi Kebutuhan Fungsional

#### FR-01 — Autentikasi Hibrida & Keamanan Akses
- Integrasi langsung ke **Bridge API v2** kampus untuk login dan pengambilan profil otomatis Mahasiswa serta Dosen/Pegawai.
- Pencocokan cerdas 48 Program Studi lintas jenjang (`S1`, `PJJ`, `PPG`, `S2`, `S3`).
- Proteksi *Rate Limiting* anti *brute-force*: penguncian sementara 15 menit setelah 5 kali percobaan gagal per kombinasi akun & IP.
- Sinkronisasi token CSRF otomatis antar-tab (`/csrf-token`) untuk mencegah error `419 Page Expired`.

#### FR-02 — Registrasi Mandiri & Verifikasi Akun Alumni
- Formulir pendaftaran mandiri alumni (`/alumni/register`) dengan unggah dokumen bukti kelulusan privat (`Ijazah / SKL / Transkrip`).
- Halaman cek status pengajuan (`/alumni/status`) dan pemulihan kata sandi via email (`/alumni/forgot-password`).
- Fitur **Auto-Upgrade Akun Mahasiswa ke Alumni**: jika NIM pendaftar alumni sebelumnya sudah pernah terdaftar sebagai akun Mahasiswa di SIPALA, persetujuan Admin otomatis meng-upgrade akun tersebut menjadi `ALUMNI` tanpa menghilangkan riwayat tiket lamanya.

#### FR-03 — Formulir Pengajuan & Persyaratan Dinamis
- Pemilihan berjenjang (*cascading select*) Kategori -> Jenis Layanan yang otomatis menampilkan estimasi **SLA**, kolom formulir tambahan (`service_fields`), dan daftar dokumen persyaratan wajib/opsional (`service_requirements`).
- Validasi keamanan berkas berlapis (ukuran berkas, ekstensi yang diizinkan `PDF/JPG/JPEG/PNG`, serta inspeksi *real MIME type* untuk menolak pemalsuan ekstensi file berbahaya).

#### FR-04 — Penanganan Berjenjang, Penugasan Multi-Staf & Pemantauan SLA
- Admin memverifikasi kelengkapan pengajuan (`DIVERIFIKASI`) atau menolak disertai alasan jelas (`DITOLAK`).
- Mendukung penugasan tiket ke **satu atau beberapa staf sekaligus** (*multi-staff assignment*). Staf yang memiliki keahlian sesuai layanan tiket ditandai otomatis dengan lencana **SPESIALIS** beserta informasi beban tiket aktifnya.
- Perhitungan tenggat waktu **SLA** mendukung satuan `jam`, `hari`, dan `hari_kerja` (melewati akhir pekan), dengan indikator otomatis:
  - `NORMAL` (Tepat Waktu)
  - `NEAR_DEADLINE` (Sisa waktu `< 24 jam`)
  - `OVERDUE` (Melewati tenggat waktu)
  - `COMPLETED` (Telah diselesaikan)

#### FR-05 — Ruang Diskusi Terkendali & Bukti Penyelesaian
- Ruang tanggapan/chat antara pemohon, staf, dan admin hanya terbuka saat tiket berstatus `DIPROSES` dengan batas ringkas **maksimal 50 karakter per pesan** agar komunikasi tetap fokus dan efisien.
- Saat menyelesaikan tiket (`SELESAI`), staf wajib mengisi catatan penyelesaian dan dapat melampirkan foto/PDF bukti penyelesaian yang dapat dipratinjau maupun diunduh oleh pemohon.

#### FR-06 — Panduan Aplikasi Interaktif Lintas Halaman (*Interactive App Tour*)
- Panduan *spotlight* otomatis muncul saat pengguna pertama kali masuk ke Dashboard maupun saat pertama kali membuka halaman fitur baru (mencakup 22 halaman terautentikasi sesuai peran).
- Area *spotlight* mengizinkan klik langsung pada tombol yang disorot untuk berpindah halaman sekaligus melanjutkan panduan lengkap di halaman tujuan, disertai tombol **`Panduan`** di bilah atas untuk memutar ulang petunjuk kapan saja.

#### FR-07 — Notifikasi, Evaluasi Kepuasan (CSAT), & Pelaporan
- Lonceng notifikasi *in-app* dengan pelacakan status baca serta pengiriman notifikasi email otomatis untuk perubahan status tiket dan pengingat penilaian mingguan (`php artisan sipala:send-rating-reminders --days=7`).
- Grafik visualisasi interaktif berbasis SVG murni (diagram donat distribusi status & grafik batang kategori teratas) tanpa ketergantungan *library* berat.
- Ekspor laporan tiket terfilter ke format **PDF**, **CSV**, dan **Excel (`.xlsx`)**.

---

### 4.4 Alur Kerja Tiket & Siklus Status

```mermaid
flowchart LR
    A["Pemohon Ajukan Tiket"] --> B["DIAJUKAN"]
    B -->|Berkas Belum Sesuai| R["DITOLAK (Terminal)"]
    B -->|Validasi Admin| C["DIVERIFIKASI"]
    C -->|Admin Tugaskan Staf Spesialis| D["DIPROSES"]
    B -->|Admin Langsung Tugaskan Staf| C
    D <-->|Diskusi Chat Maks. 50 Karakter| D
    D -->|Staf Isi Catatan & Bukti Selesai| E["SELESAI (Terminal)"]
    E -->|Pemohon Beri Bintang 1-5| F["Penilaian Layanan (CSAT)"]
```

---

### 4.5 Katalog Kategori & Layanan Akademik

Secara bawaan (*default seeder*), SIPALA menyediakan **6 Kategori Layanan**, **17 Unit Pengolah**, **48 Program Studi**, dan **43 Layanan Awal** yang terbagi berdasarkan target pengguna:

- **Mahasiswa Aktif (18 Layanan):** KRS / KPRS, KHS, Nilai belum masuk, Kesalahan nilai, Jadwal kuliah, Jadwal ujian, Presensi/perkuliahan, Dosen pengampu, Kartu mahasiswa, Transkrip akademik, Surat/keterangan akademik, Pendaftaran mata kuliah, Tugas akhir / skripsi, Kerja Praktik (KP), Yudisium, Wisuda, Data akademik mahasiswa, Kendala sistem akademik.
- **Dosen / Pegawai (12 Layanan):** Data dosen pada sistem akademik, Kesalahan data dosen, Input/perubahan nilai mahasiswa, KRS/KHS mahasiswa, Jadwal mengajar, Presensi perkuliahan, Data mata kuliah, Pengelolaan kelas, Kendala sistem akademik dosen, Beban mengajar / pembagian mata kuliah, Validasi data akademik, Kendala pengisian laporan akademik.
- **Alumni (13 Layanan):** Perbaikan data alumni, Perbaikan data pada PDDIKTI, Kesalahan nama/data identitas, Perbaikan riwayat pendidikan, Data kelulusan, Data ijazah, Data transkrip, Verifikasi data akademik alumni, Surat/keterangan akademik alumni, Permintaan dokumen akademik, Kendala pencatatan status kelulusan, Data wisuda, Data program studi/fakultas.

---

### 4.6 Kebutuhan Non-Fungsional & Keamanan

- **Penyimpanan Privat & Proteksi Anti-IDOR:** Seluruh lampiran tiket dan berkas bukti kelulusan alumni disimpan di luar *webroot* publik dan hanya disajikan melalui *controller* terotorisasi yang memverifikasi kepemilikan tiket/peran (`X-Content-Type-Options: nosniff` & `Content-Security-Policy` ketat).
- **Security Headers Middleware:** Perlindungan aktif terhadap *Clickjacking* (`X-Frame-Options: SAMEORIGIN`), *MIME sniffing*, dan kebocoran token pada *referrer* (`Referrer-Policy: no-referrer` pada rute pemulihan kata sandi).
- **Responsif Penuh (Desktop & Mobile):** Tata letak adaptif dilengkapi *Mobile Bottom Navigation Bar* dan *Floating Action Button (FAB)* untuk layar ponsel `< 768px`.
- **Auditability:** Middleware `LogActivity` mencatat jejak aktivitas penting (`LOGIN`, `CREATE`, `UPDATE`, `DELETE`, `VERIFY`, `REJECT`, `ASSIGN`, `COMPLETE`) beserta alamat IP ke tabel `activity_logs`.

---

## 5. Tech Stack & Arsitektur Basis Data

### Tech Stack
- **Backend:** PHP `^8.2`, Laravel Framework `^12.0`
- **Frontend:** Laravel Blade Templates, Custom Responsive Design System CSS, Vanilla JavaScript (ES6+), Font Awesome Icons, Interactive SVG Charts
- **Database:** MySQL / MariaDB (Production) & SQLite In-Memory (Automated Testing)
- **Integrasi Eksternal:** RESTful Bridge API v2 (SSO Portal Kampus UINSSC) & SMTP Mailer
- **Testing:** PHPUnit `^11.5` (Feature & Security Audit Test Suites)

### Struktur Tabel Utama Basis Data
1. `user_types` — Master 6 peran pengguna (`MAHASISWA`, `ALUMNI`, `DOSEN_PEGAWAI`, `STAFF`, `ADMIN`, `SUPER_ADMIN`)
2. `program_studies` — Master 48 program studi aktif lintas jenjang
3. `service_units` — Master 17 unit kerja/fakultas pengolah layanan
4. `users` — Data pengguna lokal & SSO beserta sumber autentikasi (`BRIDGE` / `LOCAL`)
5. `alumni_registrations` — Antrean pengajuan & verifikasi bukti kelulusan alumni
6. `categories` — Master kategori layanan beserta urutan dan ikon
7. `services` — Master layanan akademik & konfigurasi durasi/satuan SLA
8. `service_targets` — Pemetaan hak akses pengajuan layanan per tipe pengguna
9. `service_requirements` — Konfigurasi syarat unggah dokumen per layanan
10. `service_fields` — Konfigurasi kolom isian formulir dinamis per layanan
11. `staff_specialties` — Tabel pivot pemetaan spesialisasi layanan staf
12. `statuses` — Master 5 status tiket (`DIAJUKAN`, `DIVERIFIKASI`, `DIPROSES`, `SELESAI`, `DITOLAK`)
13. `tickets` — Data utama tiket pengaduan, batas waktu SLA, dan catatan penyelesaian/penolakan
14. `ticket_field_values` — Nilai isian formulir dinamis per tiket
15. `ticket_attachments` — Metadata berkas persyaratan pemohon & bukti penyelesaian staf
16. `ticket_assignments` — Riwayat & tim penugasan multi-staf beserta instruksi admin
17. `ticket_status_histories` — Kronologi perubahan status tiket (*stepper* & timeline)
18. `ticket_messages` — Pesan diskusi singkat antara pemohon dan petugas
19. `ticket_ratings` — Skor bintang (1–5) dan ulasan kepuasan pemohon (CSAT)
20. `email_notifications` — Log status pengiriman email notifikasi & pengingat rating
21. `activity_logs` — Rekam jejak audit seluruh aktivitas pengguna & sistem
22. `settings` — Konfigurasi dinamis aplikasi & progres panduan pengguna

---

## 6. Panduan Instalasi & Menjalankan Lokal

### Prasyarat
- **PHP** >= 8.2 (dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd`)
- **Composer** >= 2.x
- **MySQL / MariaDB** (misalnya melalui XAMPP / Laragon / aaPanel)

### Langkah Instalasi

1. **Clone repositori ini:**
   ```bash
   git clone https://github.com/refiansyah18-star/SIPALA.git
   cd SIPALA
   ```

2. **Pasang dependensi PHP:**
   ```bash
   composer install
   ```

3. **Salin konfigurasi environment & buat App Key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Sesuaikan konfigurasi database (dan Bridge API / SMTP) di file `.env`:**
   ```env
   APP_NAME=SIPALA
   APP_URL=http://localhost:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sipala
   DB_USERNAME=root
   DB_PASSWORD=

   BRIDGE_API_URL=https://bridge.uinssc.ac.id
   BRIDGE_API_TIMEOUT=15
   ```

5. **Jalankan migrasi tabel beserta seluruh data master & akun demo:**
   ```bash
   php artisan migrate --seed
   ```

6. **Jalankan server pengembangan lokal:**
   ```bash
   php artisan serve
   ```
   Buka `http://localhost:8000` di peramban Anda.

---

## 7. Pengujian Otomatis (Automated Testing)

SIPALA dilengkapi rangkaian pengujian otomatis komprehensif menggunakan **PHPUnit** (mencakup alur verifikasi alumni & SSO Bridge API v2, panduan aplikasi interaktif 22 halaman, validasi anti-spoofing MIME, proteksi IDOR berkas, *security headers*, hingga ekspor laporan):

```bash
php artisan test
```

---

## Pengembang

Dikembangkan oleh **Ahmad Refiansyah Nazmi Mubarok** — Program Studi Informatika, Fakultas Ilmu Tarbiyah dan Keguruan, dalam rangka Kerja Praktik di **UPT TIK UIN Siber Syekh Nurjati Cirebon (UINSSC)**.

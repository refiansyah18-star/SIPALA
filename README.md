<div align="center">

# SIPALA — Sistem Pengaduan dan Layanan Akademik

**Portal Helpdesk, Ticketing & Manajemen Layanan Akademik Terpadu Berbasis Web**  
*Unit Pelaksana Teknis Teknologi Informasi dan Komunikasi (UPT TIK UINSSC)*

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![Database](https://img.shields.io/badge/Database-MySQL%20%7C%20MariaDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Auth](https://img.shields.io/badge/Auth-Hybrid%20SSO%20%2B%20Local-0A5E3D?style=for-the-badge)](#fr-02--arsitektur-autentikasi-hibrida-sso-portal-kampus--autentikasi-lokal)
[![Tests](https://img.shields.io/badge/Tests-35%20Passed%20(516%20Assertions)-16A34A?style=for-the-badge)](#122-pengujian-otomatis--evaluasi-kelayakan-qa--uat)
[![UAT Score](https://img.shields.io/badge/UAT%20Score-93.57%25%20(Sangat%20Layak)-BB8F32?style=for-the-badge)](#122-pengujian-otomatis--evaluasi-kelayakan-qa--uat)

</div>

---

## Daftar Isi

1. [Informasi Dokumen & Ringkasan Eksekutif Produk](#1-informasi-dokumen--ringkasan-eksekutif-produk)
2. [Akun Demo Lokal (Demo Credentials)](#2-akun-demo-lokal-demo-credentials)
3. [Latar Belakang Masalah, Tujuan & Indikator Keberhasilan](#3-latar-belakang-masalah-tujuan--indikator-keberhasilan)
4. [Persona Pengguna & User Stories](#4-persona-pengguna--user-stories)
5. [Matriks Hak Akses Berbasis Peran (RBAC Matrix)](#5-matriks-hak-akses-berbasis-peran-rbac-matrix)
6. [Spesifikasi Kebutuhan Fungsional & Aturan Bisnis (FR-01 – FR-12)](#6-spesifikasi-kebutuhan-fungsional--aturan-bisnis-fr-01--fr-12)
7. [Diagram Arsitektur, Alur Kerja & Basis Data](#7-diagram-arsitektur-alur-kerja--basis-data)
8. [Katalog Kategori, Layanan Akademik & Unit Kerja](#8-katalog-kategori-layanan-akademik--unit-kerja)
9. [Peta Rute & Modul Aplikasi](#9-peta-rute--modul-aplikasi)
10. [Kebutuhan Non-Fungsional & Arsitektur Keamanan](#10-kebutuhan-non-fungsional--arsitektur-keamanan)
11. [Tech Stack, Skema 22 Tabel & Struktur Direktori](#11-tech-stack-skema-22-tabel--struktur-direktori)
12. [Panduan Instalasi Aman & Pengujian Sistem](#12-panduan-instalasi-aman--pengujian-sistem)

---

## 1. Informasi Dokumen & Ringkasan Eksekutif Produk

### 1.1 Identitas Product Requirements Document (PRD)

| Atribut Dokumen | Keterangan |
| :--- | :--- |
| **Nama Produk** | **SIPALA** (*Sistem Pengaduan dan Layanan Akademik*) |
| **Versi Rilis** | `v1.0.0` (Production-Ready) |
| **Unit Pengelola** | Unit Pelaksana Teknis Teknologi Informasi dan Komunikasi (**UPT TIK UINSSC**) |
| **Metode Pengembangan** | *Software Development Life Cycle* (**SDLC**) Model **Waterfall** (*Analisis, Desain, Implementasi, Pengujian, Pemeliharaan*) |
| **Arsitektur Sistem** | *Monolithic Web Application* (MVC) berbasis **Laravel 12** & **PHP 8.2+** |
| **Cakupan Pengguna** | 6 Peran Terautentikasi (`Mahasiswa`, `Dosen/Pegawai`, `Alumni`, `Staff`, `Admin`, `Super Admin`) + Pengunjung Publik |
| **Skor Kelayakan UAT** | **93,57%** — Rata-rata **4,68 / 5,00** (*Sangat Layak*, diuji lintas 5 Fakultas) |

### 1.2 Visi & Ringkasan Produk

**SIPALA** adalah platform *helpdesk* dan manajemen tiket akademik terpusat berbasis web yang dirancang untuk mendigitalisasi, menstandarkan, dan memantau seluruh siklus permohonan layanan serta pengaduan akademik di lingkungan **UIN Siber Syekh Nurjati Cirebon (UINSSC)**.

Sistem ini mengintegrasikan autentikasi tunggal (*Single Sign-On* / SSO Portal Kampus) bagi sivitas akademika aktif dengan mekanisme registrasi mandiri terverifikasi bagi lulusan (**Alumni**). Setiap tiket yang masuk dikelola melalui alur verifikasi berjenjang, rekomendasi penugasan multi-staf berbasis spesialisasi layanan, perhitungan tenggat waktu otomatis berdasarkan *Service Level Agreement* (**SLA**), ruang diskusi terarah, panduan interaktif lintas halaman (*Interactive App Tour*), pengukuran kepuasan pengguna (**CSAT**), hingga ekspor laporan resmi multi-format (`PDF`, `CSV`, dan `Excel .xlsx`).

---

## 2. Akun Demo Lokal (Demo Credentials)

Setelah menjalankan migrasi dan *seeder* (`php artisan migrate --seed`) pada lingkungan pengembangan lokal, seluruh akun demo berikut dapat langsung digunakan pada halaman `/login` menggunakan **Alamat Email** maupun **Nomor Identitas / ID / NIM**:

### 2.1 Akun Pengelola & Pengguna Lokal (`auth_source = LOCAL`)

| Peran (Role) | Nama Akun | Email Login | ID / NIM Login | Kata Sandi | Cakupan Kewenangan & Spesialisasi Layanan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | Super Admin Pustikom | `pustikom@sipala.ac.id` | `SA001` | `password` | Akses penuh seluruh fitur Admin + **Mode Pemeliharaan (`503`)**, **Tautan Bypass Admin**, **Pembersihan Cache Sistem**, & **Manajemen Akun Admin** |
| **Admin (Manajer)** | Administrator SIPALA | `admin@sipala.ac.id` | `ADM001` | `password` | Verifikasi/penolakan tiket, penugasan multi-staf spesialis, master kategori & layanan SLA, kelola staf, verifikasi berkas alumni, CSAT, *Activity Log*, & ekspor laporan (`PDF`/`CSV`/`XLSX`) |
| **Staff 1** | Staff Akademik 1 | `staff1@sipala.ac.id` | `STF001` | `password` | Spesialis: *KRS / KPRS, KHS, Nilai belum masuk, Kesalahan nilai, Jadwal kuliah* |
| **Staff 2** | Staff Akademik 2 | `staff2@sipala.ac.id` | `STF002` | `password` | Spesialis: *Jadwal ujian, Presensi/perkuliahan, Tugas akhir / skripsi, Kerja Praktik (KP), Yudisium, Wisuda* |
| **Staff 3** | Staff Data & PDDIKTI | `staff3@sipala.ac.id` | `STF003` | `password` | Spesialis: *Perbaikan data pada PDDIKTI, Kesalahan nama/data identitas, Data akademik mahasiswa, Kendala sistem akademik* |
| **Alumni** | Budi Alumni | `alumni@sipala.ac.id` | `20200001` | `password` | Mengajukan 13 layanan khusus alumni, mengunggah berkas syarat, melacak tiket, berdiskusi pada tiket aktif, memberi rating bintang, & mengelola profil/password |

> **Catatan Lingkungan Produksi:** Kredensial di atas hanya ditujukan untuk pengujian lokal hasil *database seeding*. Pada server produksi, wajib mengganti seluruh kata sandi akun pengelola segera setelah *deployment* awal.

### 2.2 Akun Sivitas Akademika SSO (`auth_source = BRIDGE`)

| Peran (Role) | Metode Login | Mekanisme Autentikasi & Sinkronisasi Profil |
| :--- | :--- | :--- |
| **Mahasiswa Aktif** | **NIM & Kata Sandi Portal** | Divalidasi secara *real-time* melalui integrasi API SSO Portal Kampus. Saat login berhasil, sistem otomatis membuat atau memperbarui data profil serta memetakan mahasiswa ke salah satu dari **48 Program Studi aktif**. *(Data sampel pemilik tiket pada seeder: `mahasiswa@sipala.ac.id` / NIM `20260001`).* |
| **Dosen / Pegawai** | **NIP/NIK & Kata Sandi Portal** | Divalidasi langsung melalui API SSO Portal Kampus lengkap dengan sinkronisasi gelar akademik, email institusi, nomor telepon, dan unit/program studi. *(Data sampel pemilik tiket pada seeder: `dosen@sipala.ac.id` / NIP `198501012010011001`).* |

---

## 3. Latar Belakang Masalah, Tujuan & Indikator Keberhasilan

### 3.1 Pemetaan Masalah Operasional & Solusi Sistem

| No | Permasalahan Sebelum SIPALA (*Pain Points*) | Solusi Terintegrasi pada SIPALA | Indikator Keberhasilan (*Success Metrics*) |
| :---: | :--- | :--- | :--- |
| **1** | Saluran pengaduan tersebar melalui tatap muka loket dan pesan instan pribadi tanpa pencatatan terpusat. | Portal *ticketing* satu pintu dengan penomoran otomatis unik (`SIPALA-...`) dan pencatatan basis data relasional. | **100%** permohonan terekam dengan nomor tiket, waktu masuk, dan riwayat status yang dapat diaudit. |
| **2** | Pemohon kesulitan memantau tindak lanjut permohonan dan tidak mengetahui estimasi waktu penyelesaian. | *Stepper* kronologi tiket *real-time*, pencari tiket publik tanpa login (`/?track=`), indikator SLA, & notifikasi email. | Pemohon dapat memeriksa progres kapan saja tanpa perlu menanyakan ulang secara manual ke loket. |
| **3** | Pengajuan sering tertunda akibat berkas persyaratan tidak lengkap atau format informasi berbeda-beda. | Mesin **Formulir Dinamis (`service_fields`)** dan **Syarat Dokumen Wajib/Opsional (`service_requirements`)** per layanan. | Tiket yang masuk telah memenuhi kolom data spesifik dan lampiran berkas tervalidasi sejak awal pengajuan. |
| **4** | Distribusi tiket ke petugas belum mempertimbangkan bidang keahlian dan beban antrean kerja aktif. | Fitur **Multi-Staff Assignment** dengan penanda otomatis lencana **`SPESIALIS`** dan penghitung beban tiket aktif per staf. | Penugasan tiket tepat sasaran sesuai kompetensi staf dan meminimalkan keterlambatan (*Overdue*). |
| **5** | Lulusan (**Alumni**) tidak lagi memiliki akses SSO aktif, padahal membutuhkan perbaikan data kelulusan & PDDIKTI. | Jalur **Pendaftaran Mandiri Alumni** dengan verifikasi bukti kelulusan privat oleh Admin dan *auto-upgrade* akun lama. | Alumni memperoleh akses resmi yang terverifikasi tanpa mencampuradukkan kredensial SSO mahasiswa aktif. |
| **6** | Belum tersedia instrumen evaluasi kepuasan layanan maupun laporan analitik periodik yang siap cetak. | Modul **Penilaian Kepuasan Bintang 1–5 (CSAT)**, grafik analitik SVG interaktif, serta ekspor `PDF`, `CSV`, dan `Excel (.xlsx)`. | Pengelola memiliki dasbor pemantauan SLA dan laporan kinerja objektif setiap periode. |

---

## 4. Persona Pengguna & User Stories

Tabel berikut merangkum kebutuhan fungsional dari sudut pandang setiap aktor pengguna (**User Stories**):

| Kode | Aktor / Persona | Pernyataan Kebutuhan (*User Story*) | Kriteria Penerimaan Utama (*Acceptance Criteria*) |
| :--- | :--- | :--- | :--- |
| `US-01` | **Pengunjung Publik** | Sebagai pengunjung, saya ingin melacak status tiket menggunakan nomor tiket di halaman utama tanpa perlu login. | Menampilkan status terkini, persentase progres, dan tahapan tiket tanpa membuka data pribadi/lampiran sensitif. |
| `US-02` | **Mahasiswa Aktif** | Sebagai mahasiswa, saya ingin masuk memakai NIM & kata sandi portal akademik tanpa membuat akun baru. | Login SSO berhasil, data nama, email, kontak, dan program studi tersinkronisasi otomatis ke profil SIPALA. |
| `US-03` | **Mahasiswa Aktif** | Sebagai mahasiswa, saya ingin mengajukan keluhan akademik (seperti KRS, KHS, atau kesalahan nilai) sesuai syarat berkasnya. | Hanya menampilkan 18 layanan khusus mahasiswa, memvalidasi kolom dinamis & unggahan wajib, lalu menerbitkan nomor tiket. |
| `US-04` | **Dosen / Pegawai** | Sebagai dosen/pegawai, saya ingin melaporkan kendala jadwal mengajar, input nilai, atau validasi data akademik. | Login SSO NIP berhasil dan katalog otomatis menyaring 12 layanan khusus dosen/pegawai beserta estimasi SLA-nya. |
| `US-05` | **Calon Alumni** | Sebagai lulusan, saya ingin mendaftarkan akun alumni dengan mengunggah bukti kelulusan (Ijazah/SKL/Transkrip) dan mengecek statusnya. | Berkas tersimpan di *private storage*, status `PENDING` dapat dicek di `/alumni/status`, dan email konfirmasi terkirim. |
| `US-06` | **Alumni Terverifikasi** | Sebagai alumni yang pernah berkuliah dan memakai SIPALA saat masih mahasiswa, saya ingin riwayat tiket lama saya tetap tersimpan. | Saat Admin menyetujui pendaftaran dengan NIM yang sama, akun lama otomatis di-*upgrade* menjadi `ALUMNI` beserta histori tiketnya. |
| `US-07` | **Pemohon Layanan** | Sebagai pemohon, saya ingin berdiskusi singkat dengan petugas saat tiket sedang dikerjakan serta mengunduh bukti penyelesaian. | Kolom pesan terbuka khusus pada status `DIPROSES` (maks. 50 karakter/pesan) dan lampiran bukti penyelesaian staf dapat dilihat/diunduh. |
| `US-08` | **Pemohon Layanan** | Sebagai pemohon, saya ingin memberikan rating bintang 1–5 dan ulasan setelah tiket saya diselesaikan. | Formulir rating muncul pada tiket berstatus `SELESAI` dan skor kepuasan tercatat pada analitik CSAT. |
| `US-09` | **Pengguna Baru** | Sebagai pengguna awam, saya ingin dipandu secara bertahap mengenali menu dan tombol penting ketika pertama kali memakai aplikasi. | *Interactive App Tour* menyorot elemen halaman secara kontekstual, mendukung klik langsung antar-halaman, dan bisa diputar ulang via tombol `Panduan`. |
| `US-10` | **Staff Pelaksana** | Sebagai staf, saya ingin melihat daftar tiket yang ditugaskan kepada saya lengkap dengan tenggat SLA dan instruksi Admin. | Dasbor & daftar tugas staf menampilkan indikator SLA (`Normal`, `Near Deadline`, `Overdue`), berkas pemohon, dan catatan Admin. |
| `US-11` | **Staff Pelaksana** | Sebagai staf, saya ingin menandai tiket selesai disertai catatan penyelesaian dan lampiran bukti hasil kerja. | Transisi ke status `SELESAI` mewajibkan pengisian `resolution_note`, mendukung unggah foto/PDF bukti, dan memberi tahu pemohon via email. |
| `US-12` | **Admin (Manajer)** | Sebagai Admin, saya ingin memverifikasi kelayakan tiket baru, menolak pengajuan tidak valid, atau menugaskan beberapa staf spesialis. | Tersedia aksi `Verifikasi`, `Tolak` (wajib alasan), dan modal `Assign Staff` berlabel `SPESIALIS` beserta jumlah beban tiket aktif tiap staf. |
| `US-13` | **Admin (Manajer)** | Sebagai Admin, saya ingin mengatur kategori, layanan, durasi SLA, kolom formulir dinamis, dan syarat berkas tanpa mengubah kode program. | Modul Master Kategori & Layanan mendukung CRUD penuh termasuk *Dynamic Fields* dan *Document Requirements*. |
| `US-14` | **Admin (Manajer)** | Sebagai Admin, saya ingin memverifikasi pendaftaran alumni, memantau indeks kepuasan (CSAT), melihat *Activity Log*, dan mengekspor laporan. | Tersedia pratinjau aman berkas alumni, tombol pengingat rating massal, log audit berfilter, dan ekspor `PDF`/`CSV`/`XLSX`. |
| `US-15` | **Super Admin** | Sebagai Super Admin UPT TIK, saya ingin mengelola akun Admin, membersihkan cache aplikasi, dan mengaktifkan mode pemeliharaan (`503`). | Modul Pemeliharaan menyediakan sakelar `Maintenance Mode` yang tidak mengunci Super Admin, URL *bypass* rahasia, tombol *Clear Cache*, dan CRUD Admin. |

---

## 5. Matriks Hak Akses Berbasis Peran (RBAC Matrix)

| Modul / Kapabilitas Sistem | Publik (*Guest*) | Mahasiswa / Dosen | Alumni | Staff | Admin | Super Admin |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| Halaman Utama, Statistik Publik & Lacak Tiket (`/?track=`) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Pendaftaran Mandiri Alumni & Cek Status Verifikasi | ✅ | — | — | — | — | — |
| Pemulihan Kata Sandi Mandiri via Email (*Forgot Password*) | ✅ *(Alumni)* | *(Portal SSO)* | ✅ | — | — | — |
| Panduan Aplikasi Interaktif Lintas Halaman (*App Tour*) | — | ✅ | ✅ | ✅ | ✅ | ✅ |
| Pengajuan Tiket Baru Sesuai Target Peran & Unggah Syarat | — | ✅ | ✅ | — | — | — |
| Pratinjau & Unduh Berkas Lampiran Tiket Terotorisasi | — | ✅ *(Miliknya)* | ✅ *(Miliknya)* | ✅ *(Tugasnya)* | ✅ *(Semua)* | ✅ *(Semua)* |
| Ruang Diskusi Tiket Aktif (`DIPROSES`, maks. 50 karakter) | — | ✅ *(Miliknya)* | ✅ *(Miliknya)* | ✅ *(Tugasnya)* | ✅ *(Semua)* | ✅ *(Semua)* |
| Penilaian Bintang 1–5 & Ulasan Kepuasan Layanan (CSAT) | — | ✅ | ✅ | — | *(Monitoring)* | *(Monitoring)* |
| Ubah Profil Kontak & Ganti Kata Sandi Lokal | — | *(Portal SSO)* | ✅ | — | — | — |
| Pembaruan Status Penyelesaian Tiket & Unggah Bukti Selesai | — | — | — | ✅ | — | — |
| Verifikasi Tiket (`DIVERIFIKASI`) & Penolakan (`DITOLAK`) | — | — | — | — | ✅ | ✅ |
| Penugasan Satu / Multi-Staf Spesialis (`Assign Staff`) | — | — | — | — | ✅ | ✅ |
| CRUD Master Kategori, Layanan, SLA, Field & Syarat Berkas | — | — | — | — | ✅ | ✅ |
| CRUD Akun Staf & Pemetaan Spesialisasi Layanan | — | — | — | — | ✅ | ✅ |
| Verifikasi Pendaftaran Alumni & Kelola Akun Alumni | — | — | — | — | ✅ | ✅ |
| Kirim Pengingat Penilaian (Per Tiket & Massal) | — | — | — | — | ✅ | ✅ |
| Ekspor Laporan Tiket Terfilter (`PDF`, `CSV`, `Excel .xlsx`) | — | — | — | ✅ *(`PDF`/`CSV`)* | ✅ *(`PDF`/`CSV`/`XLSX`)* | ✅ *(`PDF`/`CSV`/`XLSX`)* |
| Pemantauan Jejak Audit Sistem (`Activity Logs`) | — | — | — | — | ✅ | ✅ |
| Mode Pemeliharaan (`503`), Bypass Link, Clear Cache & CRUD Admin | — | — | — | — | — | ✅ |

---

## 6. Spesifikasi Kebutuhan Fungsional & Aturan Bisnis (`FR-01` – `FR-12`)

### FR-01 — Portal Publik, Statistik Layanan & Pelacak Tiket Tanpa Login
- Menampilkan ringkasan kinerja transparan pada halaman depan (`/`): total tiket terselesaikan, indeks rata-rata kepuasan pengguna, waktu respons, dan daftar kategori layanan akademik.
- Menyediakan fitur **Lacak Tiket Publik (`/?track=NOMOR_TIKET`)** dengan prinsip *Privacy-by-Design*: pengunjung cukup memasukkan nomor tiket untuk melihat status terkini, persentase progres, unit layanan, dan garis waktu tahapan (*stepper*), tanpa mengekspos nama lengkap pemohon, isi percakapan internal, maupun dokumen lampiran privat.

### FR-02 — Arsitektur Autentikasi Hibrida (SSO Portal Kampus + Autentikasi Lokal)
- **Satu Pintu Login (`/login`):** Menerima input berupa NIM, NIP/NIK, ID Petugas, atau Email.
- **Pemisahan Ketat Sumber Autentikasi (`auth_source`):**
  - Akun `LOCAL` (`SUPER_ADMIN`, `ADMIN`, `STAFF`, dan `ALUMNI` terverifikasi) diautentikasi terhadap hash kata sandi lokal (`bcrypt`).
  - Akun `BRIDGE` (`MAHASISWA` dan `DOSEN_PEGAWAI`) **wajib** divalidasi langsung ke server SSO Portal Kampus setiap kali login (mencegah penggunaan kredensial lokal usang) dan secara eksplisit menolak role portal `orangtua/wali`.
- **Sinkronisasi Cerdas 48 Program Studi:** Mencocokkan kode atau nama program studi dari payload SSO lintas jenjang (`S1`, `PJJ`, `PPG`, `S2`, `S3`) ke master `program_studies` lokal secara otomatis.
- **Proteksi Anti-Brute-Force & Anti-419 Multi-Tab:** Membatasi percobaan login gagal maksimal **5 kali** dengan masa penguncian sementara **15 menit** per kombinasi identitas & alamat IP, serta menyertakan endpoint `/csrf-token` untuk menyegarkan token CSRF otomatis saat berpindah tab atau kembali dari *browser back-forward cache (BFCache)*.

### FR-03 — Registrasi Mandiri Alumni, Verifikasi Privat & *Smart Auto-Upgrade*
- **Pendaftaran Mandiri (`/alumni/register`):** Lulusan mengisi identitas (Nama, NIM, Program Studi dari 48 pilihan resmi, Tahun Lulus, Email aktif, Nomor HP, Kata Sandi) dan mengunggah berkas bukti kelulusan (`Ijazah / SKL / Transkrip` berformat `PDF/JPG/JPEG/PNG`, maks. `4 MB`).
- **Penyimpanan Privat & Cek Status (`/alumni/status`):** Bukti kelulusan disimpan pada disk privat (`storage/app/private/alumni-proofs`) dan tidak dapat diakses lewat URL publik. Pendaftar dapat memeriksa status verifikasi (`PENDING`, `APPROVED`, `REJECTED` beserta alasan penolakan) kapan saja.
- **Smart Student-to-Alumni Account Upgrade:** Apabila NIM pendaftar alumni sebelumnya sudah tercatat sebagai akun `MAHASISWA` di SIPALA, persetujuan Admin otomatis meningkatkan (*upgrade*) tipe akun tersebut menjadi `ALUMNI` (`auth_source = LOCAL`) **tanpa menghapus keterkaitan riwayat tiket pengaduan semasa kuliah**.
- **Mandiri Pasca-Aktivasi:** Alumni terverifikasi memiliki fitur lupa kata sandi berbasis token email (`/alumni/forgot-password`, kedaluwarsa 60 menit) serta menu pengaturan profil kontak & ubah kata sandi lokal (`/user/alumni-profile`).

### FR-04 — Manajemen Katalog Layanan, Formulir Dinamis & Persyaratan Dokumen
- Setiap layanan akademik dipetakan ke kategori induk, target peran pemohon (`service_targets`), serta aturan durasi dan satuan **SLA**.
- **Dynamic Form Builder (`service_fields`):** Admin dapat menambahkan kolom isian khusus per layanan dengan tipe input `text`, `textarea`, `number`, `select` (pilihan dropdown JSON), maupun `date`, baik bersifat wajib (`is_required = true`) maupun opsional.
- **Dynamic Document Requirement Engine (`service_requirements`):** Admin dapat menentukan daftar berkas persyaratan spesifik per layanan (contoh: layanan *Perbaikan Data PDDIKTI* mewajibkan 5 dokumen terpisah: *KTP, Ijazah, KK/Akta Kelahiran, Transkrip, dan Surat Pernyataan*), lengkap dengan batas ukuran berkas (`KB`) dan daftar ekstensi yang diizinkan.

### FR-05 — Pengajuan Tiket, Penomoran Unik & Mesin Kalkulasi SLA
- **Validasi Berlapis Saat Submit:** Memastikan layanan aktif dan diizinkan bagi peran pemohon, memvalidasi seluruh field dinamis & berkas wajib, serta memeriksa kecocokan ekstensi dengan **Real MIME Type** isi file untuk menangkal *file upload spoofing*.
- **Kalkulasi Tenggat SLA Otomatis (`sla_deadline`):** Dihitung sejak tiket dibuat berdasarkan konfigurasi layanan:
  - `jam`: penambahan jam kalender presisi.
  - `hari`: penambahan hari kalender.
  - `hari_kerja`: penambahan hari kerja efektif dengan melewati hari Sabtu dan Minggu secara otomatis.
- **Klasifikasi Kesehatan SLA (*SLA Health Indicator*):**
  - `NORMAL` — Masih dalam batas waktu aman (`>= 24 jam` tersisa).
  - `NEAR_DEADLINE` — Mendekati tenggat waktu (`< 24 jam` tersisa dan belum lewat).
  - `OVERDUE` — Melewati batas waktu SLA dan tiket belum berstatus terminal.
  - `COMPLETED` — Tiket telah diselesaikan atau ditutup pada status terminal (`SELESAI` / `DITOLAK`).

### FR-06 — Verifikasi Admin, Penolakan Terstruktur & Penugasan Multi-Staf Spesialis
- **Gerbang Verifikasi Admin:** Tiket baru berstatus `DIAJUKAN` diperiksa kelengkapannya oleh Admin untuk disetujui menjadi `DIVERIFIKASI` atau ditolak menjadi `DITOLAK` (wajib mencantumkan alasan penolakan yang transparan bagi pemohon).
- **Penugasan Multi-Staf Berbasis Spesialisasi:** Admin dapat menugaskan **satu atau beberapa staf sekaligus** pada sebuah tiket disertai catatan instruksi kerja (`notes`). Daftar pemilihan staf secara otomatis mengurutkan dan menandai petugas yang memiliki keahlian sesuai layanan tiket dengan lencana **`SPESIALIS`** serta menampilkan jumlah beban tiket aktif yang sedang ditangani masing-masing staf.
- Jika Admin langsung menugaskan staf pada tiket yang masih `DIAJUKAN`, sistem secara cerdas mencatat riwayat verifikasi otomatis terlebih dahulu sebelum memindahkan status tiket ke `DIPROSES` agar jejak kronologi *stepper* tetap utuh.

### FR-07 — Eksekusi Penanganan Staf & Bukti Penyelesaian Layanan
- Staf pelaksana memproses tiket berstatus `DIPROSES` sesuai instruksi Admin dan kelengkapan berkas pemohon.
- Saat menyelesaikan pekerjaan (`SELESAI`), staf **wajib** menuliskan catatan penyelesaian resmi (`resolution_note`) minimal 5 karakter dan dapat mengunggah satu atau beberapa berkas **Bukti Penyelesaian (`COMPLETION_PROOF`)** berupa foto hasil perbaikan maupun dokumen surat/transkrip (`PDF/JPG/JPEG/PNG`).
- Pemohon dapat langsung melihat pratinjau gambar bukti penyelesaian di dalam modal antarmuka maupun mengunduh dokumen hasilnya secara aman.

### FR-08 — Ruang Diskusi Tiket Terkendali (*Controlled Ticket Discussion*)
- Menyediakan ruang komunikasi terpusat pada halaman detail tiket antara Pemohon, Staf yang ditugaskan, dan Admin.
- **Aturan Ketat Ruang Diskusi:**
  1. Kolom pengiriman pesan **hanya aktif ketika tiket berstatus `DIPROSES`**.
  2. Setiap pesan dibatasi maksimal **50 karakter** dilengkapi penghitung karakter *real-time* agar percakapan tetap padat, jelas, dan fokus pada klarifikasi teknis.
  3. Begitu tiket mencapai status terminal (`SELESAI` atau `DITOLAK`), ruang diskusi otomatis dikunci (*read-only*) sebagai arsip resmi.

### FR-09 — Notifikasi *In-App*, Email Otomatis & Penilaian Kepuasan (CSAT)
- **Lonceng Notifikasi *In-App*:** Menampilkan daftar pembaruan tiket terbaru beserta lencana penghitung belum dibaca (*unread counter*) yang tersinkronisasi di penyimpanan browser.
- **Notifikasi Email Terkelola:** Mengirimkan email otomatis saat tiket diajukan, diverifikasi, ditugaskan, diselesaikan, atau ditolak, serta saat registrasi alumni diajukan/disetujui/ditolak, dengan pencatatan status kirim (`SENT` / `FAILED`) di tabel `email_notifications`.
- **Evaluasi Kepuasan Layanan (CSAT) & Pengingat Terjadwal:** Pemohon dapat memberikan rating bintang `1` sampai `5` beserta ulasan tertulis pada tiket `SELESAI` (serta memperbarui ulasannya). Sistem juga memiliki penjadwal otomatis mingguan (`sipala:send-rating-reminders --days=7`) dan tombol pengingat manual/massal dari panel Admin bagi tiket selesai yang belum dinilai.

### FR-10 — Dasbor Analitik Berbasis Peran & Ekspor Laporan Multi-Format
- Setiap peran memiliki tampilan dasbor terpersonalisasi dengan kartu metrik utama (Total Tiket, Menunggu Verifikasi, Sedang Diproses, Selesai, *Overdue*, *Near Deadline*, dan Rata-rata Bintang Kepuasan).
- **Visualisasi SVG Murni (*Zero Heavy Chart Dependencies*):** Menampilkan *Interactive SVG Donut Chart* untuk proporsi status tiket dan *Horizontal Bar Chart* untuk peringkat kategori pengaduan tertinggi dengan animasi ringan.
- **Mesin Ekspor Laporan (`PDF`, `CSV`, `Excel .xlsx`):** Mendukung penyaringan berdasarkan rentang tanggal, status, kategori, layanan, maupun pencarian kata kunci sebelum diekspor menjadi dokumen laporan cetak `PDF`, berkas `CSV` (kompatibel UTF-8 BOM), atau lembar kerja **Microsoft Excel asli (`.xlsx`)**.

### FR-11 — Panduan Aplikasi Interaktif Lintas Halaman (*Interactive App Tour*)
- Dirancang khusus untuk membantu pengguna baru memahami alur sistem tanpa kebingungan:
  - Muncul otomatis saat login pertama di Dashboard dan berlanjut secara kontekstual saat pengguna membuka halaman fitur baru (mencakup **22 rute halaman terautentikasi** lintas peran Pemohon, Alumni, Staff, Admin, dan Super Admin).
  - **Click-Through Spotlight:** Pengguna dapat langsung mengeklik menu atau tombol aksi yang sedang disorot untuk berpindah halaman dan otomatis disambut oleh panduan detail halaman tujuan.
  - Dilengkapi tombol **`Panduan`** di bilah navigasi atas untuk memutar ulang penjelasan halaman aktif kapan saja tanpa mengotori log audit Admin.

### FR-12 — Pusat Kendali Sistem Super Admin & Rekam Jejak Audit (`Activity Log`)
- **Mode Pemeliharaan (`HTTP 503`) Aman:** Super Admin dapat menyalakan atau mematikan *Maintenance Mode* langsung dari antarmuka web dengan halaman informasi pemeliharaan kustom, **tanpa memutus sesi kerja Super Admin sendiri**, serta dilengkapi generator **Tautan Rahasia Bypass Admin**.
- **Pembersihan Cache Satu Klik:** Membersihkan *application cache*, *route cache*, *config cache*, dan *compiled Blade views* secara instan pasca-pembaruan konfigurasi server.
- **Manajemen Akun Admin & Audit Trail:** Super Admin dapat menambah, menonaktifkan, atau menghapus akun level `ADMIN` (dengan proteksi anti-hapus akun sendiri), sementara seluruh aktivitas krusial sistem direkam lengkap beserta pengguna, metode HTTP, deskripsi aksi, dan alamat IP pada modul `Activity Logs`.

---

## 7. Diagram Arsitektur, Alur Kerja & Basis Data

### 7.1 Alur Autentikasi Hibrida & Verifikasi Mandiri Alumni

```mermaid
flowchart TD
    U["Pengguna Buka Halaman Login"] --> IN["Input Identitas (NIM / NIP / ID / Email) & Password"]
    IN --> CHK{"Cek Tipe Akun"}

    CHK -->|"Akun Pengelola / Alumni Aktif (LOCAL)"| LOC["Validasi Hash Password Lokal & Status Aktif"]
    LOC -->|Valid| DASH["Masuk ke Dashboard Sesuai Role + Panduan App Tour"]
    LOC -->|Gagal 5x| LOCK["Rate Limiter: Kunci Sementara 15 Menit"]

    CHK -->|"Mahasiswa / Dosen (SSO)"| SSO["Autentikasi ke API SSO Portal Kampus"]
    SSO -->|"Role: orangtua/wali"| DENY["Tolak Akses (Khusus Sivitas Akademika)"]
    SSO -->|"Role: mahasiswa / dosen"| SYNC["Ambil Profil & Sinkronisasi Otomatis 48 Prodi"]
    SYNC --> DASH

    REG["Lulusan Baru Buka /alumni/register"] --> UP["Isi Data Kelulusan & Unggah Bukti Privat"]
    UP --> PEND["Status: PENDING (Cek via /alumni/status)"]
    PEND --> ADM{"Verifikasi Admin"}
    ADM -->|Tolak + Catatan| REJ["Status: REJECTED + Email Penolakan"]
    ADM -->|Setujui| UPG{"NIM Pernah Jadi Akun Mahasiswa?"}
    UPG -->|Ya| AUTO["Auto-Upgrade ke Role ALUMNI (Riwayat Tiket Lama Utuh)"]
    UPG -->|Tidak| NEW["Buat Akun Baru Role ALUMNI (auth_source = LOCAL)"]
    AUTO --> DASH
    NEW --> DASH
```

### 7.2 Siklus Hidup Status Tiket (*Ticket State Machine*)

```mermaid
stateDiagram-v2
    [*] --> DIAJUKAN : Pemohon Submit Formulir & Berkas Syarat
    DIAJUKAN --> DITOLAK : Admin Tolak Pengajuan (Wajib Alasan Penolakan)
    DIAJUKAN --> DIVERIFIKASI : Admin Validasi Kelengkapan Berkas
    DIAJUKAN --> DIPROSES : Admin Langsung Tugaskan Staf (Auto-Verify Tercatat)
    DIVERIFIKASI --> DIPROSES : Admin Tugaskan Satu / Multi-Staf Spesialis
    DIPROSES --> DIPROSES : Diskusi Terkendali (Maks. 50 Karakter/Pesan)
    DIPROSES --> SELESAI : Staf Isi Catatan Penyelesaian & Unggah Bukti
    DITOLAK --> [*] : Status Terminal (Arsip & Notifikasi Email)
    SELESAI --> [*] : Status Terminal (Pemohon Beri Rating Bintang 1-5)
```

### 7.3 Diagram Relasi Entitas Inti (*Core Entity-Relationship Diagram*)

```mermaid
erDiagram
    USER_TYPES ||--o{ USERS : classifies
    PROGRAM_STUDIES ||--o{ USERS : enrolls
    PROGRAM_STUDIES ||--o{ ALUMNI_REGISTRATIONS : references
    USERS ||--o{ ALUMNI_REGISTRATIONS : approves_or_links
    CATEGORIES ||--o{ SERVICES : groups
    SERVICES ||--o{ SERVICE_TARGETS : restricts_to
    USER_TYPES ||--o{ SERVICE_TARGETS : allowed_role
    SERVICES ||--o{ SERVICE_FIELDS : defines_inputs
    SERVICES ||--o{ SERVICE_REQUIREMENTS : requires_files
    USERS ||--o{ STAFF_SPECIALTIES : specializes_in
    SERVICES ||--o{ STAFF_SPECIALTIES : matched_service
    USERS ||--o{ TICKETS : submits
    SERVICES ||--o{ TICKETS : categorizes
    STATUSES ||--o{ TICKETS : tracks_state
    TICKETS ||--o{ TICKET_FIELD_VALUES : stores_answers
    TICKETS ||--o{ TICKET_ATTACHMENTS : attaches_files
    TICKETS ||--o{ TICKET_ASSIGNMENTS : assigned_to
    USERS ||--o{ TICKET_ASSIGNMENTS : handles
    TICKETS ||--o{ TICKET_STATUS_HISTORIES : logs_timeline
    TICKETS ||--o{ TICKET_MESSAGES : discusses
    TICKETS ||--o| TICKET_RATINGS : evaluates
```

---

## 8. Katalog Kategori, Layanan Akademik & Unit Kerja

Secara bawaan (*seeder*), SIPALA memuat **6 Kategori Utama**, **43 Layanan Akademik Terukur**, **17 Unit Pengolah**, dan **48 Program Studi Aktif**.

### 8.1 Daftar 6 Kategori Layanan Utama

| Urutan | Nama Kategori | Deskripsi Cakupan | Target Utama |
| :---: | :--- | :--- | :--- |
| **1** | **Layanan Akademik** | Perkuliahan, KRS/KPRS, KHS, nilai, presensi, jadwal, KP, dan tugas akhir/skripsi | Mahasiswa |
| **2** | **Data & Dokumen** | Kartu mahasiswa, transkrip akademik, surat keterangan, dan pembaruan data mahasiswa | Mahasiswa |
| **3** | **Kendala Sistem** | Gangguan teknis dan kendala akses pada sistem informasi akademik | Mahasiswa, Dosen/Pegawai |
| **4** | **Kelulusan & Wisuda** | Administrasi pendaftaran, kendala, dan informasi yudisium maupun wisuda | Mahasiswa |
| **5** | **Layanan Alumni** | Perbaikan data kelulusan, pelaporan PDDIKTI, ijazah, transkrip, & verifikasi data alumni | Alumni |
| **6** | **Layanan Dosen/Pegawai** | Data dosen, jadwal mengajar, pengelolaan kelas, input nilai, beban kerja, & validasi akademik | Dosen/Pegawai |

### 8.2 Rincian Lengkap 43 Layanan Akademik & Target SLA

<details>
<summary><strong>Klik untuk melihat daftar 18 Layanan Mahasiswa Aktif</strong></summary>

| No | Nama Layanan | Kategori | Target SLA | Konfigurasi Dinamis Bawaan (*Seeder*) |
| :---: | :--- | :--- | :---: | :--- |
| 1 | KRS / KPRS | Layanan Akademik | 3 Hari Kerja | — |
| 2 | KHS | Layanan Akademik | 3 Hari Kerja | — |
| 3 | Nilai belum masuk | Layanan Akademik | 5 Hari Kerja | *Fields:* Nama Mata Kuliah, Nama Dosen, Semester |
| 4 | Kesalahan nilai | Layanan Akademik | 5 Hari Kerja | *Fields:* Nama MK, Semester, Nilai Saat Ini, Nilai Seharusnya; *Berkas:* KRS (Wajib), Bukti Nilai (Opsional) |
| 5 | Jadwal kuliah | Layanan Akademik | 2 Hari Kerja | — |
| 6 | Jadwal ujian | Layanan Akademik | 2 Hari Kerja | — |
| 7 | Presensi/perkuliahan | Layanan Akademik | 3 Hari Kerja | — |
| 8 | Dosen pengampu | Layanan Akademik | 3 Hari Kerja | — |
| 9 | Kartu mahasiswa | Data & Dokumen | 5 Hari Kerja | — |
| 10 | Transkrip akademik | Data & Dokumen | 5 Hari Kerja | *Berkas:* Scan Kartu Mahasiswa Aktif (Wajib) |
| 11 | Surat/keterangan akademik | Data & Dokumen | 3 Hari Kerja | — |
| 12 | Pendaftaran mata kuliah | Layanan Akademik | 2 Hari Kerja | — |
| 13 | Tugas akhir / skripsi | Layanan Akademik | 5 Hari Kerja | — |
| 14 | Kerja Praktik (KP) | Layanan Akademik | 5 Hari Kerja | — |
| 15 | Yudisium | Kelulusan & Wisuda | 5 Hari Kerja | — |
| 16 | Wisuda | Kelulusan & Wisuda | 5 Hari Kerja | — |
| 17 | Data akademik mahasiswa | Data & Dokumen | 3 Hari Kerja | — |
| 18 | Kendala sistem akademik | Kendala Sistem | 2 Hari Kerja | — |

</details>

<details>
<summary><strong>Klik untuk melihat daftar 12 Layanan Dosen / Pegawai</strong></summary>

| No | Nama Layanan | Kategori | Target SLA |
| :---: | :--- | :--- | :---: |
| 1 | Data dosen pada sistem akademik | Layanan Dosen/Pegawai | 3 Hari Kerja |
| 2 | Kesalahan data dosen | Layanan Dosen/Pegawai | 3 Hari Kerja |
| 3 | Input/perubahan nilai mahasiswa | Layanan Dosen/Pegawai | 3 Hari Kerja |
| 4 | KRS/KHS mahasiswa | Layanan Dosen/Pegawai | 3 Hari Kerja |
| 5 | Jadwal mengajar | Layanan Dosen/Pegawai | 2 Hari Kerja |
| 6 | Presensi perkuliahan | Layanan Dosen/Pegawai | 3 Hari Kerja |
| 7 | Data mata kuliah | Layanan Dosen/Pegawai | 3 Hari Kerja |
| 8 | Pengelolaan kelas | Layanan Dosen/Pegawai | 3 Hari Kerja |
| 9 | Kendala sistem akademik dosen | Kendala Sistem | 2 Hari Kerja |
| 10 | Beban mengajar / pembagian mata kuliah | Layanan Dosen/Pegawai | 5 Hari Kerja |
| 11 | Validasi data akademik | Layanan Dosen/Pegawai | 3 Hari Kerja |
| 12 | Kendala pengisian laporan akademik | Layanan Dosen/Pegawai | 3 Hari Kerja |

</details>

<details>
<summary><strong>Klik untuk melihat daftar 13 Layanan Khusus Alumni</strong></summary>

| No | Nama Layanan | Kategori | Target SLA | Konfigurasi Dinamis Bawaan (*Seeder*) |
| :---: | :--- | :--- | :---: | :--- |
| 1 | Perbaikan data alumni | Layanan Alumni | 5 Hari Kerja | — |
| 2 | Perbaikan data pada PDDIKTI | Layanan Alumni | 7 Hari Kerja | *Fields:* Data Salah, Data Seharusnya, Alasan Perubahan; *Berkas Wajib:* KTP, Ijazah, KK/Akta, Transkrip, Surat Pernyataan |
| 3 | Kesalahan nama/data identitas | Layanan Alumni | 5 Hari Kerja | *Berkas Wajib:* KTP, Ijazah, Akta Kelahiran |
| 4 | Perbaikan riwayat pendidikan | Layanan Alumni | 5 Hari Kerja | — |
| 5 | Data kelulusan | Layanan Alumni | 5 Hari Kerja | — |
| 6 | Data ijazah | Layanan Alumni | 5 Hari Kerja | — |
| 7 | Data transkrip | Layanan Alumni | 5 Hari Kerja | — |
| 8 | Verifikasi data akademik alumni | Layanan Alumni | 5 Hari Kerja | — |
| 9 | Surat/keterangan akademik alumni | Layanan Alumni | 3 Hari Kerja | — |
| 10 | Permintaan dokumen akademik | Layanan Alumni | 5 Hari Kerja | — |
| 11 | Kendala pencatatan status kelulusan | Layanan Alumni | 5 Hari Kerja | — |
| 12 | Data wisuda | Layanan Alumni | 5 Hari Kerja | — |
| 13 | Data program studi/fakultas | Layanan Alumni | 5 Hari Kerja | — |

</details>

<details>
<summary><strong>Klik untuk melihat daftar 17 Unit Pengolah & Cakupan 48 Program Studi</strong></summary>

- **17 Unit Pengolah (`service_units`):** Rektorat, Lembaga Penjaminan Mutu, Lembaga Penelitian dan Pengabdian Masyarakat, Satuan Pengawas Internal, Pusat Pengembangan Bahasa, Pusat Teknologi Informasi dan Pangkalan Data, Pusat Pengembangan Bisnis, Perpustakaan, Mahad Aljamiah, Pusat Laboratorium Terpadu, Fakultas Tarbiyah dan Ilmu Keguruan, Fakultas Syariah, Fakultas Ekonomi dan Bisnis Islam, Fakultas Ushuluddin Adab dan Dakwah, Fakultas Sains dan Teknologi, Biro Akademik dan Kemahasiswaan, serta Biro Administrasi Umum Perencanaan dan Keuangan.
- **48 Program Studi Aktif (`program_studies`):** Mencakup seluruh program studi resmi lintas jenjang Sarjana (`S1`), Pendidikan Jarak Jauh (`PJJ`), Pendidikan Profesi Guru (`PPG`), Magister (`S2`), hingga Doktor (`S3`).

</details>

---

## 9. Peta Rute & Modul Aplikasi

| Kelompok Modul | Metode & Pola URI | Nama Rute | Deskripsi Fungsi |
| :--- | :--- | :--- | :--- |
| **Publik & CSRF** | `GET /` | `landing` | Halaman utama, statistik layanan & pelacak tiket publik (`?track=`) |
| | `GET /csrf-token` | `csrf.token` | Sinkronisasi token CSRF antar-tab / pasca-BFCache |
| **Autentikasi & Alumni Publik** | `GET\|POST /login` | `login`, `login.submit` | Formulir & proses autentikasi hibrida (SSO + Lokal) |
| | `POST /logout` | `logout` | Akhiri sesi pengguna secara aman dengan proteksi CSRF |
| | `GET\|POST /alumni/register` | `alumni.register*` | Pendaftaran mandiri akun alumni & unggah bukti kelulusan |
| | `GET\|POST /alumni/status` | `alumni.status*` | Pemeriksaan status verifikasi pendaftaran alumni |
| | `GET\|POST /alumni/forgot-password` | `alumni.password.*` | Permintaan tautan & pengaturan ulang kata sandi alumni |
| **Umum Terautentikasi** | `GET /dashboard` | `dashboard` | Pengarah dasbor otomatis sesuai peran pengguna |
| | `POST /tour/complete` | `tour.complete` | Penyimpanan progres penyelesaian *Interactive App Tour* |
| | `GET /tickets/{ticket}/attachments/{attachment}` | `tickets.attachments.show` | Penayangan/unduhan aman berkas tiket (validasi kepemilikan) |
| **Pemohon (`User`)** | `GET\|POST /user/tickets` | `user.tickets.*` | Daftar tiket saya, formulir pengajuan baru & detail tiket |
| | `POST /user/tickets/{ticket}/messages` | `user.tickets.messages.store` | Kirim pesan diskusi singkat pada tiket `DIPROSES` |
| | `GET /user/ratings`, `POST .../rating` | `user.ratings.index` | Riwayat ulasan & pengiriman rating kepuasan bintang 1–5 |
| | `GET\|PUT /user/alumni-profile*` | `user.alumni-profile.*` | Pengaturan profil kontak & ganti password khusus `ALUMNI` |
| **Pelaksana (`Staff`)** | `GET /staff/tickets`, `GET /staff/tickets/{ticket}` | `staff.tickets.*` | Antrean tugas staf, detail tiket, berkas pemohon & instruksi Admin |
| | `PATCH /staff/tickets/{ticket}/status` | `staff.tickets.status` | Penyelesaian tiket (`SELESAI`) + catatan & unggah bukti selesai |
| | `POST /staff/tickets/{ticket}/messages` | `staff.tickets.messages.store` | Kirim tanggapan diskusi singkat ke pemohon/Admin |
| | `GET /staff/reports/export` | `staff.reports.export` | Ekspor laporan tiket tugas staf (`PDF` & `CSV`) |
| **Manajer (`Admin`)** | `GET /admin/tickets*`, `PATCH .../verify\|reject` | `admin.tickets.*` | Manajemen seluruh tiket, verifikasi, penolakan & diskusi |
| | `POST /admin/tickets/{ticket}/assign` | `admin.tickets.assign` | Penugasan satu/multi-staf spesialis beserta instruksi kerja |
| | `GET /admin/reports/export` | `admin.reports.export` | Ekspor laporan analitik lengkap (`PDF`, `CSV`, & `Excel .xlsx`) |
| | `RESOURCE /admin/categories`, `/admin/services` | `admin.services.*` | CRUD kategori, layanan, SLA, field dinamis & syarat berkas |
| | `RESOURCE /admin/staff` | `admin.staff.*` | CRUD akun staf & pemetaan spesialisasi layanan |
| | `GET\|POST /admin/alumni-verifications*` | `admin.alumni.*` | Pratinjau bukti lulus, setujui/tolak alumni & kelola akun alumni |
| | `GET /admin/ratings`, `POST /admin/ratings/remind-all` | `admin.ratings.*` | Analitik CSAT & pengiriman pengingat penilaian massal |
| | `GET /admin/activity-logs` | `admin.activity-logs.index` | Pemantauan log audit aktivitas pengguna & alamat IP |
| **Sistem (`Super Admin`)** | `GET\|POST /admin/maintenance*` | `admin.maintenance.*` | Sakelar *Maintenance Mode (503)*, URL bypass & *Clear Cache* |
| | `RESOURCE /admin/admins` | `admin.admins.*` | Manajemen pembuatan, status aktif & penghapusan akun Admin |
| **Penjadwal (`CLI`)** | `php artisan sipala:send-rating-reminders` | *Weekly Scheduler* | Pengiriman otomatis email pengingat rating setiap Senin `08:00` |

---

## 10. Kebutuhan Non-Fungsional & Arsitektur Keamanan

| Domain Non-Fungsional | Implementasi Teknis pada SIPALA |
| :--- | :--- |
| **Proteksi Anti-IDOR & Penyimpanan Privat** | Seluruh berkas lampiran tiket (`ticket-attachments`) dan dokumen kelulusan alumni (`alumni-proofs`) disimpan pada disk privat non-publik (`storage/app/private`). Akses unduh/pratinjau wajib melewati otorisasi *controller* yang memverifikasi pemilik tiket, staf penanggung jawab, atau Admin. |
| **Validasi Berkas Anti-MIME Spoofing** | Selain membatasi ukuran dan ekstensi (`pdf`, `jpg`, `jpeg`, `png`), sistem memeriksa *real MIME type* biner berkas menggunakan `finfo` sehingga file berbahaya (seperti skrip HTML/PHP yang diganti namanya menjadi `.jpg`) langsung ditolak sebelum disimpan. |
| **HTTP Security Headers** | Middleware global `SecurityHeaders` menyuntikkan header keamanan standar: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Content-Security-Policy` terukur, serta `Referrer-Policy: no-referrer` pada halaman reset kata sandi agar token rahasia tidak bocor melalui HTTP Referer. |
| **Ketahanan Sesi & Anti-BFCache** | Middleware `PreventBackHistory` mencegah halaman sensitif dibuka kembali melalui tombol *Back* peramban setelah pengguna *logout*, sementara endpoint `/csrf-token` menjaga validitas token formulir pada penggunaan banyak tab. |
| **Responsivitas Desktop & Mobile** | Antarmuka adaptif menggunakan sistem desain CSS modular yang dilengkapi *Collapsible Sidebar* pada desktop serta *Mobile Bottom Navigation Bar* dan *Floating Action Button (FAB)* pada perangkat seluler (`< 768px`). |
| **Kinerja Basis Data** | Penambahan indeks komposit pada kolom pencarian berfrekuensi tinggi (`tickets.status_id`, `tickets.user_id`, `tickets.sla_deadline`, `ticket_assignments.staff_id`, dan `activity_logs.created_at`) serta penggunaan *eager loading* untuk mencegah *N+1 query problem*. |

---

## 11. Tech Stack, Skema 22 Tabel & Struktur Direktori

### 11.1 Spesifikasi Teknologi (*Tech Stack*)
- **Bahasa & Backend:** PHP `^8.2`, Laravel Framework `^12.0`
- **Antarmuka Pengguna (Frontend):** Laravel Blade Templating Engine, Custom Responsive CSS Design System (`sipala.css`), Vanilla JavaScript (`ES6+`), Font Awesome 6, Pure Interactive SVG Charts
- **Manajemen Basis Data:** MySQL 8.0+ / MariaDB 10.6+ (Produksi & Pengembangan) dan SQLite In-Memory (Pengujian Otomatis)
- **Layanan Eksternal:** RESTful HTTP Client untuk SSO Portal Kampus & SMTP Mailer untuk Notifikasi Email
- **Kerangka Pengujian:** PHPUnit `^11.5` & Mockery

### 11.2 Referensi 22 Tabel Basis Data

| Kelompok Domain | Nama Tabel | Fungsi Utama dalam Sistem |
| :--- | :--- | :--- |
| **Identitas & Akses** | `user_types` | Master 6 peran pengguna (`MAHASISWA`, `ALUMNI`, `DOSEN_PEGAWAI`, `STAFF`, `ADMIN`, `SUPER_ADMIN`) |
| | `program_studies` | Master 48 program studi resmi lintas jenjang (`S1`, `PJJ`, `PPG`, `S2`, `S3`) |
| | `service_units` | Master 17 biro, lembaga, pusat, dan fakultas pengolah layanan |
| | `users` | Data akun pengguna lokal & SSO beserta penanda `auth_source` dan status aktif |
| | `alumni_registrations` | Antrean permohonan registrasi mandiri alumni, lokasi bukti lulus privat & hasil verifikasi |
| | `password_reset_tokens` | Token terenkripsi berbatas waktu untuk pemulihan kata sandi akun lokal alumni |
| | `sessions` | Penyimpanan sesi pengguna aktif berbasis basis data |
| **Katalog & Aturan Layanan** | `categories` | Master 6 kategori pengelompokan layanan akademik |
| | `services` | Master 43 layanan akademik beserta durasi & satuan perhitungan SLA |
| | `service_targets` | Pemetaan hak akses pengajuan layanan berdasarkan tipe pengguna |
| | `service_fields` | Definisi kolom input formulir dinamis per layanan |
| | `service_requirements` | Definisi syarat unggah berkas wajib/opsional, ukuran maks & ekstensi per layanan |
| | `staff_specialties` | Pemetaan bidang keahlian layanan yang dikuasai masing-masing staf |
| **Operasional Tiket** | `statuses` | Master 5 siklus status tiket (`DIAJUKAN`, `DIVERIFIKASI`, `DIPROSES`, `SELESAI`, `DITOLAK`) |
| | `tickets` | Entitas inti tiket pengaduan, nomor tiket, batas `sla_deadline`, serta catatan hasil/penolakan |
| | `ticket_field_values` | Jawaban kolom formulir dinamis yang diisi pemohon pada tiket |
| | `ticket_attachments` | Metadata berkas persyaratan pemohon (`REQUIREMENT`) & bukti selesai staf (`COMPLETION_PROOF`) |
| | `ticket_assignments` | Daftar penugasan satu/multi-staf penanggung jawab tiket beserta instruksi Admin |
| | `ticket_status_histories` | Kronologi lengkap perubahan status tiket untuk *stepper* pelacakan |
| | `ticket_messages` | Rekaman pesan diskusi singkat (maks. 50 karakter) selama status `DIPROSES` |
| | `ticket_ratings` | Penilaian kepuasan bintang 1–5 dan komentar ulasan pemohon (CSAT) |
| **Audit, Sistem & Utilitas** | `email_notifications` | Pencatatan riwayat pengiriman email notifikasi & pengingat rating |
| | `activity_logs` | Jejak audit seluruh aktivitas penting pengguna, aksi HTTP, dan alamat IP |
| | `settings` | Penyimpanan konfigurasi dinamis sistem & penanda penyelesaian *App Tour* per pengguna |

*(Catatan: Migrasi bawaan framework juga menyertakan tabel infrastruktur `cache`, `cache_locks`, `jobs`, `job_batches`, dan `failed_jobs` untuk mendukung antrean dan caching berbasis database).*

### 11.3 Struktur Direktori Proyek

```text
SIPALA/
├── app/
│   ├── Console/Commands/        # Perintah CLI terjadwal (pengingat rating CSAT mingguan)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/           # Modul Admin & Super Admin (Tiket, Layanan, Staf, Alumni, Log, Maintenance)
│   │   │   ├── Auth/            # Autentikasi Hibrida, Registrasi Alumni & Reset Password
│   │   │   ├── Staff/           # Modul Eksekusi Tiket & Ekspor Laporan Staf
│   │   │   └── User/            # Modul Tiket Pemohon, Rating CSAT & Profil Alumni
│   │   └── Middleware/          # Role Gatekeeper, Security Headers, PreventBackHistory, LogActivity, ActiveUser
│   ├── Mail/                    # Kelas Mailable untuk notifikasi tiket & verifikasi alumni
│   ├── Models/                  # 19 Model Eloquent beserta relasi & kalkulasi bisnis SLA
│   └── Services/                # Layanan integrasi SSO API, Notifikasi Email, dan Generator XLSX murni
├── config/                      # Konfigurasi aplikasi, panduan App Tour 22 halaman (sipala.php), & layanan
├── database/
│   ├── migrations/              # Skema pembentukan tabel relasional & indeks performa
│   └── seeders/                 # Seeder master peran, 48 prodi, 17 unit, 43 layanan, syarat, & akun demo
├── public/
│   └── css/sipala.css           # Sistem desain antarmuka responsif & komponen UI kustom
├── resources/views/             # Template Blade modular (layouts, landing, auth, dashboard, user, staff, admin, pdf)
├── routes/                      # Definisi rute web terproteksi (web.php) & penjadwal konsol (console.php)
└── tests/Feature/               # Suite pengujian otomatis PHPUnit (SSO, Alumni, App Tour, & Audit Keamanan)
```

---

## 12. Panduan Instalasi Aman & Pengujian Sistem

### 12.1 Langkah Instalasi Lokal

1. **Pastikan prasyarat lingkungan terpenuhi:**
   - `PHP >= 8.2` (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd` aktif)
   - `Composer >= 2.x`
   - `MySQL 8.0+` atau `MariaDB 10.6+`

2. **Clone repositori dan pasang dependensi:**
   ```bash
   git clone https://github.com/refiansyah18-star/SIPALA.git
   cd SIPALA
   composer install
   ```

3. **Siapkan berkas konfigurasi lokal & *Application Key*:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasikan variabel lingkungan secara lokal pada berkas `.env`:**
   - Buat basis data kosong pada MySQL/MariaDB lokal Anda, lalu sesuaikan parameter koneksi basis data, pengirim email (`MAIL_*`), dan endpoint integrasi SSO (`BRIDGE_API_*`) langsung di dalam berkas `.env` lokal Anda.
   - **Praktik Keamanan Repositori:** Berkas `.env` telah dikecualikan melalui `.gitignore` agar kredensial basis data, kata sandi SMTP, token rahasia, maupun alamat endpoint internal institusi **tidak pernah dipublikasikan** ke repositori Git.

5. **Jalankan migrasi skema basis data beserta *seeder* data master & akun demo:**
   ```bash
   php artisan migrate --seed
   ```

6. **Jalankan server pengembangan lokal:**
   ```bash
   php artisan serve
   ```
   Akses aplikasi melalui peramban pada alamat `http://localhost:8000`.

---

### 12.2 Pengujian Otomatis & Evaluasi Kelayakan (QA & UAT)

SIPALA dilengkapi **35 skenario pengujian fitur dan keamanan otomatis (516 assertions)** menggunakan **PHPUnit** yang menguji secara menyeluruh:
- Alur pendaftaran mandiri alumni, penyimpanan bukti kelulusan privat, *auto-upgrade* akun mahasiswa ke alumni, serta pemulihan kata sandi.
- Simulasi payload autentikasi SSO Mahasiswa, Dosen/Pegawai, dan pemblokiran akun non-sivitas (`orangtua/wali`).
- Panduan interaktif lintas 22 halaman (*Interactive App Tour*) dan sinkronisasi CSRF antar-tab.
- Audit keamanan: penolakan *MIME-spoofed XSS file upload*, pencegahan *IDOR* pada unduhan lampiran privat, pemisahan hak akses antar-peran (RBAC), *rate limiting*, serta validasi *HTTP Security Headers*.

Jalankan seluruh rangkaian pengujian dengan perintah:

```bash
php artisan test
```

> **Ringkasan Evaluasi Pengguna Akhir (*User Acceptance Testing* / UAT):**  
> Diuji menggunakan instrumen kuesioner skala Likert 1–5 terhadap responden perwakilan Mahasiswa, Dosen, Staf, dan Admin dari lima fakultas (**FITK, FASYA, FUA, FDKI, dan FEBI**), SIPALA meraih tingkat kelayakan **93,57%** (skor rata-rata **4,68 dari 5,00** — kategori **Sangat Layak**).

---

## Pengembang

Dikembangkan oleh **Ahmad Refiansyah Nazmi Mubarok**  
Program Studi Informatika — Fakultas Ilmu Tarbiyah dan Keguruan  
Kerja Praktik pada **Unit Pelaksana Teknis Teknologi Informasi dan Komunikasi (UPT TIK) UIN Siber Syekh Nurjati Cirebon (UINSSC)**.

/**
 * SIPALA Interactive App Tour v2 (Complete Multi-Page & Click-Through Guide)
 * Zero external dependencies — 4-shield clickable spotlight, cross-page tour chaining,
 * per-page auto-onboarding on first visit, and anytime replay button.
 */
(function () {
    'use strict';

    var STATE_STORAGE_PREFIX = 'sipala_tour_state_v2_u';
    var LEGACY_STORAGE_PREFIX = 'sipala_tour_seen_v1_u';
    var FORCE_NEXT_TOUR_KEY = 'sipala_force_page_tour';

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? (meta.getAttribute('content') || '') : '';
    }

    function isElementVisible(el) {
        if (!el) return false;
        var style = window.getComputedStyle(el);
        if (style.display === 'none' || style.visibility === 'hidden' || parseFloat(style.opacity) === 0) {
            return false;
        }
        var rect = el.getBoundingClientRect();
        return rect.width > 2 && rect.height > 2;
    }

    function hasFixedOrStickyAncestor(el) {
        var cur = el;
        while (cur && cur !== document.body && cur !== document.documentElement) {
            var pos = window.getComputedStyle(cur).position;
            if (pos === 'fixed' || pos === 'sticky') {
                return true;
            }
            cur = cur.parentElement;
        }
        return false;
    }

    function resolveTargetElement(step) {
        if (!step || !step.targets || !step.targets.length) {
            return null;
        }
        for (var i = 0; i < step.targets.length; i++) {
            try {
                var el = document.querySelector(step.targets[i]);
                if (isElementVisible(el)) {
                    return el;
                }
            } catch (e) {}
        }
        return null;
    }

    function extractFirstName(fullName) {
        var clean = String(fullName || 'Pengguna').trim();
        if (!clean) return 'Pengguna';
        var parts = clean.split(/\s+/);
        return parts[0].length > 2 ? parts[0] : clean;
    }

    function isNavigableInternalLink(anchor) {
        if (!anchor || anchor.tagName !== 'A') return false;
        var rawHref = anchor.getAttribute('href') || '';
        if (!rawHref || rawHref === '#' || rawHref.indexOf('javascript:') === 0 || rawHref.indexOf('mailto:') === 0 || rawHref.indexOf('tel:') === 0) {
            return false;
        }
        if (anchor.hasAttribute('download') || anchor.getAttribute('target') === '_blank') {
            return false;
        }
        var onclickAttr = anchor.getAttribute('onclick') || '';
        if (onclickAttr.indexOf('openPhotoViewer') !== -1 || onclickAttr.indexOf('preventDefault') !== -1) {
            return false;
        }

        try {
            var urlObj = new URL(anchor.href, window.location.origin);
            if (urlObj.origin !== window.location.origin) {
                return false;
            }
            var p = urlObj.pathname || '';
            if (
                p.indexOf('/reports/export') !== -1 ||
                p.indexOf('/attachments/') !== -1 ||
                p.indexOf('/proof') !== -1 ||
                p.indexOf('/logout') !== -1
            ) {
                return false;
            }
            if (urlObj.pathname === window.location.pathname && urlObj.search === window.location.search) {
                return false;
            }
            return true;
        } catch (e) {
            return false;
        }
    }

    function buildTourHref(rawHref) {
        try {
            var u = new URL(rawHref, window.location.origin);
            u.searchParams.set('tour', '1');
            return u.pathname + u.search + u.hash;
        } catch (e) {
            return rawHref;
        }
    }

    function resolveStepNavLink(targetEl, step) {
        if (!step || step.disableGoto) return null;
        if (step.actionUrl) {
            return step.actionUrl;
        }
        if (!targetEl) return null;

        if (targetEl.tagName === 'A' && isNavigableInternalLink(targetEl)) {
            return targetEl.href;
        }

        if (step.navSelector) {
            try {
                var navCandidate = targetEl.querySelector(step.navSelector) || document.querySelector(step.navSelector);
                if (navCandidate && isNavigableInternalLink(navCandidate)) {
                    return navCandidate.href;
                }
            } catch (e) {}
        }

        return null;
    }

    function getLocalTourState(userId) {
        var fallback = { mute_all: false, pages: [] };
        if (!userId) return fallback;
        try {
            var raw = localStorage.getItem(STATE_STORAGE_PREFIX + userId);
            if (raw) {
                var parsed = JSON.parse(raw);
                if (parsed && typeof parsed === 'object') {
                    return {
                        mute_all: !!parsed.mute_all,
                        pages: Array.isArray(parsed.pages) ? parsed.pages : []
                    };
                }
            }
            if (localStorage.getItem(LEGACY_STORAGE_PREFIX + userId) === '1') {
                return { mute_all: false, pages: ['dashboard'] };
            }
        } catch (e) {}
        return fallback;
    }

    function saveLocalTourState(userId, pageKey, muteAll) {
        if (!userId) return;
        try {
            var current = getLocalTourState(userId);
            if (pageKey && current.pages.indexOf(pageKey) === -1) {
                current.pages.push(pageKey);
            }
            if (muteAll) {
                current.mute_all = true;
            }
            localStorage.setItem(STATE_STORAGE_PREFIX + userId, JSON.stringify(current));
        } catch (e) {}
    }

    function getPageBadgeText(cfg) {
        var pageKey = (cfg && cfg.pageKey) || 'dashboard';
        var map = {
            'user.tickets.create': 'Panduan Buat Pengaduan',
            'user.tickets.index': 'Panduan Tiket Saya',
            'user.tickets.show': 'Panduan Detail Tiket',
            'user.ratings.index': 'Panduan Penilaian Layanan',
            'user.alumni-profile.edit': 'Panduan Profil Alumni',
            'staff.tickets.index': 'Panduan Tugas Staf',
            'staff.tickets.show': 'Panduan Pengerjaan Tiket',
            'admin.tickets.index': 'Panduan Semua Tiket',
            'admin.tickets.show': 'Panduan Verifikasi & Penugasan',
            'admin.categories.index': 'Panduan Master Kategori',
            'admin.services.index': 'Panduan Katalog Layanan',
            'admin.services.create': 'Panduan Tambah Layanan',
            'admin.services.edit': 'Panduan Edit & Syarat Layanan',
            'admin.staff.index': 'Panduan Staf & Spesialisasi',
            'admin.staff.create': 'Panduan Tambah Staf',
            'admin.staff.edit': 'Panduan Edit Staf',
            'admin.alumni.index': 'Panduan Verifikasi Alumni',
            'admin.ratings.index': 'Panduan Kepuasan (CSAT)',
            'admin.activity-logs.index': 'Panduan Activity Log',
            'admin.maintenance.index': 'Panduan Sistem & Maintenance',
            'admin.admins.index': 'Panduan Kelola Admin'
        };

        if (map[pageKey]) {
            return map[pageKey];
        }

        switch (cfg && cfg.roleName) {
            case 'MAHASISWA': return 'Panduan Mahasiswa';
            case 'ALUMNI': return 'Panduan Alumni';
            case 'DOSEN_PEGAWAI': return 'Panduan Dosen & Pegawai';
            case 'STAFF': return 'Panduan Staf Penanganan';
            case 'SUPER_ADMIN': return 'Panduan Super Admin';
            case 'ADMIN': return 'Panduan Administrator';
            default: return 'Panduan SIPALA';
        }
    }

    function buildDashboardSteps(cfg) {
        var firstName = escapeHtml(extractFirstName(cfg.userName));
        var role = cfg.roleName || 'MAHASISWA';

        if (role === 'STAFF') {
            return [
                {
                    targets: [],
                    icon: 'fas fa-compass',
                    title: 'Selamat Datang di Portal Staf!',
                    desc: 'Halo <strong>' + firstName + '</strong>! Mari kenali bagian-bagian kerja <strong>Staf Penanganan</strong>. Anda juga dapat <strong>mengeklik langsung tombol yang disorot</strong> untuk berpindah halaman sekaligus melihat panduan lengkap halaman tersebut.'
                },
                {
                    targets: ['.dashboard-hero .hero-action a[href*="/staff/tickets"]', '.dashboard-hero .hero-action'],
                    navSelector: 'a[href*="/staff/tickets"]',
                    gotoLabel: 'Buka & Lihat Panduan Daftar Tugas',
                    placement: 'bottom',
                    icon: 'fas fa-tasks',
                    title: 'Tombol Daftar Tugas Staf',
                    desc: 'Klik tombol <strong>Daftar Tugas</strong> untuk membuka seluruh antrean tiket yang ditugaskan kepada Anda beserta pantauan tiket sesuai spesialisasi layanan.'
                },
                {
                    targets: ['.dashboard-hero .report-btn-group'],
                    disableGoto: true,
                    placement: 'bottom',
                    icon: 'fas fa-file-export',
                    title: 'Unduh Laporan PDF & CSV',
                    desc: 'Gunakan tombol <strong>PDF</strong> atau <strong>CSV</strong> di banner utama untuk mengekspor rekapitulasi penanganan tiket tugas Anda secara instan.'
                },
                {
                    targets: ['.stats-grid'],
                    placement: 'bottom',
                    icon: 'fas fa-tachometer-alt',
                    title: 'Indikator Beban Tugas & Batas SLA',
                    desc: 'Pantau jumlah tiket <strong>Belum Diproses</strong>, sedang <strong>Diproses</strong>, hingga tiket <strong>Mendekati Deadline</strong> agar target waktu penyelesaian (SLA) selalu terjaga.'
                },
                {
                    targets: ['.sipala-charts-grid'],
                    placement: 'top',
                    icon: 'fas fa-chart-pie',
                    title: 'Grafik Sebaran Kategori & Status',
                    desc: 'Arahkan kursor ke diagram donat atau grafik batang untuk melihat distribusi tiket tugas Anda berdasarkan kategori layanan dan status pengerjaan.'
                },
                {
                    targets: ['.content-area > .card'],
                    navSelector: 'a[href*="/staff/tickets/"]',
                    gotoLabel: 'Buka & Lihat Panduan Pengerjaan Tiket',
                    placement: 'top',
                    icon: 'fas fa-clipboard-check',
                    title: 'Tabel Tiket Tugas & Tombol Detail',
                    desc: 'Klik <strong>Detail</strong> pada salah satu baris tiket untuk memeriksa berkas pemohon, menekan tombol <em>Mulai Kerjakan</em>, berdiskusi singkat, hingga mengunggah bukti selesai.'
                },
                {
                    targets: ['[data-tour="nav-staff-tickets"]', '[data-tour="mobile-staff-tasks-btn"]'],
                    gotoLabel: 'Buka & Lihat Panduan Halaman Tugas',
                    placement: 'right',
                    icon: 'fas fa-list-ul',
                    title: 'Menu Navigasi Tiket Tugas Staf',
                    desc: 'Akses halaman penuh <strong>Tiket Tugas Staf</strong> kapan saja dari menu samping (atau menu bawah pada layar ponsel).'
                },
                {
                    targets: ['#notifDropdownBtn'],
                    placement: 'bottom',
                    icon: 'far fa-bell',
                    title: 'Lonceng Notifikasi Penugasan',
                    desc: 'Klik ikon <strong>Notifikasi</strong> untuk melihat pemberitahuan tiket baru yang ditugaskan Admin kepada Anda.'
                },
                {
                    targets: ['#replayTourBtn'],
                    placement: 'bottom',
                    icon: 'fas fa-redo-alt',
                    title: 'Putar Ulang Panduan di Setiap Halaman',
                    desc: 'Di halaman mana pun Anda berada, klik tombol <strong>Panduan</strong> ini untuk memutar ulang petunjuk lengkap khusus halaman yang sedang dibuka.'
                }
            ];
        }

        if (role === 'ADMIN' || role === 'SUPER_ADMIN') {
            var adminSteps = [
                {
                    targets: [],
                    icon: 'fas fa-shield-alt',
                    title: 'Selamat Datang di Pusat Kendali Admin!',
                    desc: 'Halo <strong>' + firstName + '</strong>! Mari telusuri seluruh fitur pengelolaan <strong>SIPALA</strong>. Saat sebuah menu atau tombol disorot, Anda bisa <strong>mengekliknya langsung</strong> untuk membuka halaman tersebut beserta panduan lengkapnya.'
                },
                {
                    targets: ['.dashboard-hero .hero-action a[href*="/admin/tickets"]', '.dashboard-hero .hero-action'],
                    navSelector: 'a[href*="/admin/tickets"]',
                    gotoLabel: 'Buka & Lihat Panduan Semua Tiket',
                    placement: 'bottom',
                    icon: 'fas fa-inbox',
                    title: 'Kelola Tiket & Ekspor Laporan',
                    desc: 'Klik <strong>Kelola Tiket</strong> untuk memverifikasi dan menugaskan seluruh tiket masuk, atau unduh rekap laporan ke format <strong>PDF</strong> dan <strong>CSV</strong>.'
                },
                {
                    targets: ['.stats-grid'],
                    placement: 'bottom',
                    icon: 'fas fa-chart-line',
                    title: 'Monitoring Status, SLA & Antrean',
                    desc: 'Pantau cepat jumlah <strong>Tiket Baru</strong>, tiket <strong>Overdue / Mendekati Deadline</strong>, tiket <strong>Belum Ditugaskan</strong>, serta pendaftar <strong>Alumni Pending</strong>.'
                },
                {
                    targets: ['.sipala-charts-grid'],
                    placement: 'top',
                    icon: 'fas fa-chart-pie',
                    title: 'Visualisasi Tren Kategori & Status',
                    desc: 'Grafik interaktif ini merangkum kategori layanan dengan permintaan tertinggi dan rasio penyelesaian tiket secara <em>real-time</em>.'
                },
                {
                    targets: ['.content-area > .card'],
                    navSelector: 'a[href*="/admin/tickets/"]',
                    gotoLabel: 'Buka & Lihat Panduan Detail Tiket Admin',
                    placement: 'top',
                    icon: 'fas fa-check-double',
                    title: 'Tiket Terbaru & Tindak Lanjut Cepat',
                    desc: 'Klik <strong>Detail</strong> pada tiket untuk memeriksa dokumen persyaratan, memverifikasi/menolak pengajuan, dan menugaskan staf pelaksana.'
                },
                {
                    targets: ['[data-tour="nav-admin-categories"]'],
                    gotoLabel: 'Buka & Lihat Panduan Master Kategori',
                    placement: 'right',
                    icon: 'fas fa-th-large',
                    title: 'Menu Master Data Kategori',
                    desc: 'Kelola kelompok kategori layanan akademik beserta ikon visual, urutan tampil, dan status aktifnya.'
                },
                {
                    targets: ['[data-tour="nav-admin-services"]'],
                    gotoLabel: 'Buka & Lihat Panduan Katalog Layanan',
                    placement: 'right',
                    icon: 'fas fa-cogs',
                    title: 'Menu Katalog Layanan & SLA',
                    desc: 'Atur jenis layanan akademik, durasi batas waktu <strong>SLA</strong>, target pemohon (Mahasiswa/Dosen/Alumni), serta syarat dokumen unggahan.'
                },
                {
                    targets: ['[data-tour="nav-admin-staff"]', '[data-tour="mobile-admin-staff-btn"]'],
                    gotoLabel: 'Buka & Lihat Panduan Staf & Spesialisasi',
                    placement: 'right',
                    icon: 'fas fa-user-tie',
                    title: 'Menu Staf & Spesialisasi Layanan',
                    desc: 'Kelola akun staf pelaksana dan centang bidang keahlian layanannya agar penugasan tiket tepat sasaran.'
                },
                {
                    targets: ['[data-tour="nav-admin-alumni"]'],
                    gotoLabel: 'Buka & Lihat Panduan Verifikasi Alumni',
                    placement: 'right',
                    icon: 'fas fa-user-graduate',
                    title: 'Menu Verifikasi & Akun Alumni',
                    desc: 'Periksa dokumen bukti kelulusan (Ijazah/SKL/Transkrip) pendaftar alumni sebelum mengaktifkan akun, atau reset kata sandi alumni.'
                },
                {
                    targets: ['[data-tour="nav-admin-ratings"]'],
                    gotoLabel: 'Buka & Lihat Panduan Kepuasan Layanan',
                    placement: 'right',
                    icon: 'fas fa-star',
                    title: 'Menu Penilaian Layanan (CSAT)',
                    desc: 'Pantau indeks kepuasan pengguna, ulasan bintang 1–5, serta kirim pengingat penilaian via email bagi tiket selesai.'
                },
                {
                    targets: ['[data-tour="nav-admin-logs"]'],
                    gotoLabel: 'Buka & Lihat Panduan Activity Log',
                    placement: 'right',
                    icon: 'fas fa-history',
                    title: 'Menu Activity Log (Audit Trail)',
                    desc: 'Telusuri rekam jejak seluruh aktivitas pengguna, verifikasi, penugasan, dan perubahan data sistem.'
                }
            ];

            if (role === 'SUPER_ADMIN') {
                adminSteps.push({
                    targets: ['[data-tour="nav-superadmin-maintenance"]'],
                    gotoLabel: 'Buka & Lihat Panduan Maintenance',
                    placement: 'right',
                    icon: 'fas fa-server',
                    title: 'Menu Sistem & Maintenance (503)',
                    desc: 'Khusus Super Admin: kelola sakelar <strong>Maintenance Mode</strong>, pantau kesehatan server, dan bersihkan cache aplikasi sekali klik.'
                });
                adminSteps.push({
                    targets: ['[data-tour="nav-superadmin-admins"]'],
                    gotoLabel: 'Buka & Lihat Panduan Kelola Admin',
                    placement: 'right',
                    icon: 'fas fa-user-shield',
                    title: 'Menu Kelola Akun Admin',
                    desc: 'Tambah, perbarui, atau nonaktifkan akun Administrator (Manajer Layanan) di lingkungan fakultas/unit.'
                });
            }

            adminSteps.push({
                targets: ['#replayTourBtn'],
                placement: 'bottom',
                icon: 'fas fa-compass',
                title: 'Tombol Putar Ulang Panduan',
                desc: 'Kapan saja Anda membutuhkan panduan fitur pada halaman yang sedang dibuka, klik tombol <strong>Panduan</strong> di bilah atas.'
            });

            return adminSteps;
        }

        // Default: End User (MAHASISWA, DOSEN_PEGAWAI, ALUMNI)
        var userSteps = [
            {
                targets: [],
                icon: 'fas fa-graduation-cap',
                title: 'Selamat Datang di SIPALA!',
                desc: 'Halo <strong>' + firstName + '</strong>! Mari kenali cara menggunakan aplikasi langkah demi langkah. Setiap kali tombol menu disorot, Anda juga bisa <strong>mengekliknya langsung</strong> untuk membuka halaman tersebut beserta panduan lengkapnya!'
            },
            {
                targets: ['.dashboard-hero .btn-cta', '[data-tour="mobile-create-btn"]', '[data-tour="nav-create-ticket"]'],
                gotoLabel: 'Buka & Lihat Panduan Buat Pengaduan',
                placement: 'bottom',
                icon: 'fas fa-plus-circle',
                title: 'Tombol Buat Pengaduan Baru',
                desc: 'Klik tombol <strong>Buat Pengaduan</strong> ini untuk mengajukan permohonan surat/layanan atau melaporkan kendala akademik. Formulir dan syarat dokumen akan menyesuaikan otomatis.'
            }
        ];

        if (role === 'ALUMNI') {
            userSteps.push({
                targets: ['.dashboard-hero a[href*="alumni-profile"]', '[data-tour="nav-alumni-profile"]'],
                gotoLabel: 'Buka & Lihat Panduan Profil Alumni',
                placement: 'bottom',
                icon: 'fas fa-user-cog',
                title: 'Profil & Kata Sandi Alumni',
                desc: 'Khusus akun Alumni: gunakan tombol ini untuk memperbarui alamat email aktif (penerima notifikasi tiket), nomor WhatsApp, serta kata sandi akun.'
            });
        }

        userSteps.push(
            {
                targets: ['.stats-grid'],
                placement: 'bottom',
                icon: 'fas fa-layer-group',
                title: 'Ringkasan Progres Tiket Anda',
                desc: 'Pantau jumlah tiket berdasarkan tahapannya: <strong>Diajukan</strong> (menunggu verifikasi Admin), <strong>Diproses</strong> (ditangani Staf), <strong>Selesai</strong>, atau <strong>Ditolak</strong>.'
            },
            {
                targets: ['.content-area > .card'],
                navSelector: 'a[href*="/user/tickets/"]',
                gotoLabel: 'Buka & Lihat Panduan Detail Tiket',
                placement: 'top',
                icon: 'fas fa-list-alt',
                title: 'Daftar Pengaduan & Tombol Detail',
                desc: 'Setiap pengajuan memiliki <strong>Nomor Tiket</strong> dan batas waktu <strong>SLA</strong>. Klik tombol <strong>Detail</strong> untuk memantau progres tahapan, berkirim pesan dengan petugas, atau mengunduh berkas selesai.'
            },
            {
                targets: ['[data-tour="nav-my-tickets"]', '[data-tour="mobile-my-tickets-btn"]'],
                gotoLabel: 'Buka & Lihat Panduan Tiket Saya',
                placement: 'right',
                icon: 'fas fa-ticket-alt',
                title: 'Menu Tiket Saya (Riwayat & Pencarian)',
                desc: 'Buka menu <strong>Tiket Saya</strong> untuk mencari nomor tiket tertentu serta menyaring riwayat pengajuan berdasarkan kategori atau status.'
            },
            {
                targets: ['[data-tour="nav-user-ratings"]', '[data-tour="mobile-ratings-btn"]'],
                gotoLabel: 'Buka & Lihat Panduan Penilaian Layanan',
                placement: 'right',
                icon: 'fas fa-star',
                title: 'Menu Penilaian Layanan',
                desc: 'Setelah pengaduan berstatus <strong>Selesai</strong>, berikan rating bintang 1–5 dan masukan Anda melalui menu <strong>Penilaian Layanan</strong>.'
            },
            {
                targets: ['#notifDropdownBtn'],
                placement: 'bottom',
                icon: 'far fa-bell',
                title: 'Lonceng Notifikasi Status Tiket',
                desc: 'Klik ikon <strong>Notifikasi</strong> di kanan atas untuk mengecek pembaruan status pengaduan secara instan.'
            },
            {
                targets: ['#replayTourBtn'],
                placement: 'bottom',
                icon: 'fas fa-redo-alt',
                title: 'Putar Ulang Panduan Kapan Saja',
                desc: 'Masih awam atau lupa fungsi di halaman tertentu? Klik tombol <strong>Panduan</strong> ini kapan pun untuk memutar ulang penjelasan lengkap halaman yang sedang dibuka.'
            }
        );

        return userSteps;
    }

    function buildPageSteps(cfg) {
        var pageKey = (cfg && cfg.pageKey) || '';

        if (cfg.isDashboard || pageKey === 'dashboard') {
            return buildDashboardSteps(cfg);
        }

        switch (pageKey) {
            // =========================================================
            // END USER PAGES (MAHASISWA, DOSEN/PEGAWAI, ALUMNI)
            // =========================================================
            case 'user.tickets.create':
                return [
                    {
                        targets: ['#categorySelect'],
                        placement: 'bottom',
                        icon: 'fas fa-th-large',
                        title: '1. Pilih Kategori Layanan',
                        desc: 'Mulailah dengan memilih <strong>Kategori Layanan</strong> yang sesuai (misalnya Akademik, Kemahasiswaan, Dokumen, atau Sistem IT) agar pilihan jenis layanan tersaring otomatis.'
                    },
                    {
                        targets: ['#serviceSelect'],
                        placement: 'bottom',
                        icon: 'fas fa-concierge-bell',
                        title: '2. Pilih Jenis Layanan & Cek SLA',
                        desc: 'Pilih <strong>Jenis Layanan</strong> spesifik yang ingin diajukan. Sistem akan otomatis menampilkan keterangan layanan, estimasi waktu pengerjaan (<strong>SLA</strong>), serta kolom tambahan bila diperlukan.'
                    },
                    {
                        targets: ['input[name="subject"]'],
                        placement: 'bottom',
                        icon: 'fas fa-heading',
                        title: '3. Isi Judul Pengaduan Singkat',
                        desc: 'Tuliskan inti permohonan atau kendala Anda secara singkat dan jelas (contoh: <em>Permohonan Surat Aktif Kuliah Semester Genap</em>).'
                    },
                    {
                        targets: ['textarea[name="description"]'],
                        placement: 'top',
                        icon: 'fas fa-align-left',
                        title: '4. Jelaskan Detail Permohonan / Kendala',
                        desc: 'Uraikan informasi lengkap atau kronologi kendala yang dialami agar Admin dan Staf dapat memverifikasi pengajuan Anda tanpa kendala.'
                    },
                    {
                        targets: ['#dynamicRequirementsSection', '#generalAttachmentGroup', '#generalFileBox'],
                        placement: 'top',
                        icon: 'fas fa-paperclip',
                        title: '5. Unggah Berkas Pendukung / Persyaratan',
                        desc: 'Lampirkan dokumen persyaratan sesuai format yang diizinkan (<strong>PDF, JPG, JPEG, PNG</strong>) dan pastikan ukuran berkas tidak melebihi batas maksimal yang tertera.'
                    },
                    {
                        targets: ['.btn-submit-pill', '#createTicketForm button[type="submit"]'],
                        placement: 'top',
                        icon: 'fas fa-paper-plane',
                        title: '6. Ajukan Pengaduan Sekarang',
                        desc: 'Setelah seluruh data lengkap, klik <strong>Ajukan Pengaduan Sekarang</strong>. Anda akan langsung mendapatkan <strong>Nomor Tiket</strong> resmi untuk memantau progresnya.'
                    }
                ];

            case 'user.tickets.index':
                return [
                    {
                        targets: ['a.btn-primary[href*="/user/tickets/create"]', '[data-tour="mobile-create-btn"]'],
                        gotoLabel: 'Buka & Lihat Panduan Buat Pengaduan',
                        placement: 'bottom',
                        icon: 'fas fa-plus-circle',
                        title: 'Tombol Buat Pengaduan Baru',
                        desc: 'Ingin mengajukan layanan atau laporan baru? Klik tombol <strong>Buat Pengaduan Baru</strong> di pojok kanan atas halaman ini.'
                    },
                    {
                        targets: ['form[action*="/user/tickets"]'],
                        placement: 'bottom',
                        icon: 'fas fa-search',
                        title: 'Pencarian & Filter Kategori',
                        desc: 'Ketik <strong>Nomor Tiket</strong> atau kata kunci judul pada kotak pencarian, atau pilih dropdown <strong>Kategori</strong> untuk menemukan pengajuan tertentu dengan cepat.'
                    },
                    {
                        targets: ['.content-area .card div[style*="flex-wrap"]'],
                        disableGoto: true,
                        placement: 'bottom',
                        icon: 'fas fa-filter',
                        title: 'Filter Cepat Status Tiket',
                        desc: 'Klik tab status (<em>Semua, Diajukan, Diverifikasi, Diproses, Selesai, Ditolak</em>) untuk menyaring daftar tiket sesuai tahap pengerjaannya.'
                    },
                    {
                        targets: ['.table-container'],
                        placement: 'top',
                        icon: 'fas fa-table',
                        title: 'Tabel Riwayat Tiket & Batas SLA',
                        desc: 'Tabel ini menampilkan Nomor Tiket, Jenis Layanan, Status terkini, serta indikator target batas waktu penyelesaian (<strong>SLA</strong>).'
                    },
                    {
                        targets: ['.table-container a[href*="/user/tickets/"]'],
                        gotoLabel: 'Buka & Lihat Panduan Detail Tiket',
                        placement: 'left',
                        icon: 'fas fa-eye',
                        title: 'Buka Rincian & Diskusi Tiket',
                        desc: 'Klik tombol <strong>Detail</strong> pada tiket untuk melihat tahapan progres lengkap, berdiskusi dengan staf saat tiket diproses, atau mengunduh dokumen hasil.'
                    },
                    {
                        targets: ['#replayTourBtn'],
                        placement: 'bottom',
                        icon: 'fas fa-compass',
                        title: 'Putar Ulang Panduan Halaman Ini',
                        desc: 'Gunakan tombol <strong>Panduan</strong> di bagian atas kapan pun Anda ingin meninjau ulang cara menggunakan halaman Tiket Saya.'
                    }
                ];

            case 'user.tickets.show':
                return [
                    {
                        targets: ['.ticket-info .status-stepper', '.ticket-info'],
                        placement: 'bottom',
                        icon: 'fas fa-stream',
                        title: 'Alur Progres Status Tiket (Stepper)',
                        desc: 'Pantau tahapan pengerjaan tiket Anda mulai dari <strong>Diajukan</strong>, <strong>Diverifikasi</strong> oleh Admin, <strong>Diproses</strong> oleh Staf, hingga <strong>Selesai</strong> beserta waktu tiap tahapnya.'
                    },
                    {
                        targets: ['.ticket-info .detail-section', '.ticket-info'],
                        placement: 'top',
                        icon: 'fas fa-file-alt',
                        title: 'Rincian Pengaduan & Berkas Bukti',
                        desc: 'Bagian ini menampilkan deskripsi permohonan Anda, lampiran dokumen persyaratan yang telah dikirim, serta berkas bukti penyelesaian dari petugas.'
                    },
                    {
                        targets: ['.ticket-chat'],
                        placement: 'left',
                        icon: 'fas fa-comments',
                        title: 'Ruang Tanggapan / Diskusi Tiket',
                        desc: 'Saat pengaduan berstatus <strong>Diproses</strong>, Anda dapat mengirim pesan singkat (maks. 50 karakter per pesan) kepada petugas untuk konfirmasi tindak lanjut.'
                    },
                    {
                        targets: ['form[action*="/rating"]', '.status-banner'],
                        placement: 'top',
                        icon: 'fas fa-star',
                        title: 'Hasil Penyelesaian & Penilaian Layanan',
                        desc: 'Apabila tiket telah selesai, baca catatan hasil dari staf dan berikan penilaian bintang 1–5 untuk membantu peningkatan kualitas layanan akademik.'
                    },
                    {
                        targets: ['a.back-link[href*="/user/tickets"]'],
                        gotoLabel: 'Kembali & Lihat Panduan Tiket Saya',
                        placement: 'bottom',
                        icon: 'fas fa-arrow-left',
                        title: 'Kembali ke Daftar Tiket Saya',
                        desc: 'Klik tautan <strong>Kembali</strong> untuk melihat kembali seluruh daftar pengaduan Anda.'
                    }
                ];

            case 'user.ratings.index':
                return [
                    {
                        targets: ['.content-area h2', '.content-area > div'],
                        placement: 'bottom',
                        icon: 'fas fa-star',
                        title: 'Pusat Penilaian Kepuasan Layanan',
                        desc: 'Seluruh pengaduan Anda yang telah berstatus <strong>Selesai</strong> dikumpulkan di halaman ini agar Anda mudah memberikan penilaian maupun ulasan.'
                    },
                    {
                        targets: ['.star-rating-row', '.content-area .card'],
                        placement: 'top',
                        icon: 'fas fa-smile',
                        title: 'Pilih Bintang 1–5 & Tulis Masukan',
                        desc: 'Klik ikon bintang (1 hingga 5) sesuai tingkat kepuasan Anda, tambahkan komentar opsional bila ada saran, lalu tekan tombol simpan penilaian.'
                    },
                    {
                        targets: ['[data-tour="nav-my-tickets"]', '[data-tour="mobile-my-tickets-btn"]'],
                        gotoLabel: 'Buka & Lihat Panduan Tiket Saya',
                        placement: 'right',
                        icon: 'fas fa-ticket-alt',
                        title: 'Cek Riwayat Tiket Lainnya',
                        desc: 'Gunakan menu <strong>Tiket Saya</strong> untuk memeriksa tiket lain yang masih dalam proses penanganan.'
                    },
                    {
                        targets: ['#replayTourBtn'],
                        placement: 'bottom',
                        icon: 'fas fa-compass',
                        title: 'Tombol Panduan Halaman',
                        desc: 'Klik tombol <strong>Panduan</strong> kapan saja jika ingin mengulang penjelasan di halaman ini.'
                    }
                ];

            case 'user.alumni-profile.edit':
                return [
                    {
                        targets: ['form[action*="alumni-profile"]:not([action*="password"])'],
                        placement: 'bottom',
                        icon: 'fas fa-id-card',
                        title: 'Data Akademik & Kontak Aktif Alumni',
                        desc: 'Data NIM, Program Studi, dan Tahun Lulus telah diverifikasi Admin. Anda dapat memperbarui <strong>Email Aktif</strong> (untuk notifikasi progres tiket) dan <strong>Nomor WhatsApp/HP</strong>.'
                    },
                    {
                        targets: ['form[action*="alumni-profile/password"]'],
                        placement: 'top',
                        icon: 'fas fa-key',
                        title: 'Ubah Kata Sandi Akun Alumni',
                        desc: 'Untuk keamanan akun, masukkan kata sandi saat ini lalu buat kata sandi baru (minimal 8 karakter kombinasi huruf dan angka) pada formulir kedua ini.'
                    },
                    {
                        targets: ['[data-tour="nav-create-ticket"]', '[data-tour="mobile-create-btn"]'],
                        gotoLabel: 'Buka & Lihat Panduan Buat Pengaduan',
                        placement: 'right',
                        icon: 'fas fa-plus-circle',
                        title: 'Ajukan Permohonan Layanan Alumni',
                        desc: 'Setelah kontak email Anda aktif, klik menu <strong>Buat Pengaduan</strong> untuk mengajukan layanan legalisir atau dokumen akademik alumni.'
                    }
                ];

            // =========================================================
            // STAFF PAGES
            // =========================================================
            case 'staff.tickets.index':
                return [
                    {
                        targets: ['.report-btn-group'],
                        disableGoto: true,
                        placement: 'bottom',
                        icon: 'fas fa-file-pdf',
                        title: 'Ekspor Laporan Tugas (PDF & CSV)',
                        desc: 'Unduh laporan daftar tiket yang ditugaskan kepada Anda dalam format <strong>PDF</strong> siap cetak maupun <strong>CSV</strong> sesuai filter status aktif.'
                    },
                    {
                        targets: ['.content-area > div[style*="border-left"]', '.content-area > .card:first-of-type'],
                        placement: 'bottom',
                        icon: 'fas fa-certificate',
                        title: 'Informasi Spesialisasi Keahlian Anda',
                        desc: 'Bagian ini menampilkan bidang spesialisasi layanan yang melekat pada akun Anda sebagai acuan penugasan tiket oleh Admin.'
                    },
                    {
                        targets: ['form[action*="/staff/tickets"]', '.content-area .card a[href*="/staff/tickets"]'],
                        disableGoto: true,
                        placement: 'bottom',
                        icon: 'fas fa-filter',
                        title: 'Filter Status Antrean Tugas',
                        desc: 'Saring daftar tugas berdasarkan status <em>Diverifikasi</em> (siap mulai dikerjakan), <em>Diproses</em> (sedang ditangani), atau <em>Selesai</em>.'
                    },
                    {
                        targets: ['.table-container'],
                        placement: 'top',
                        icon: 'fas fa-tasks',
                        title: 'Tabel Tiket Tugas & Indikator SLA',
                        desc: 'Perhatikan kolom <strong>Batas Waktu (SLA)</strong> untuk memprioritaskan tiket yang mendekati tenggat waktu penyelesaian.'
                    },
                    {
                        targets: ['.table-container a[href*="/staff/tickets/"]'],
                        gotoLabel: 'Buka & Lihat Panduan Pengerjaan Tiket',
                        placement: 'left',
                        icon: 'fas fa-play-circle',
                        title: 'Tombol Proses / Detail Pengerjaan',
                        desc: 'Klik tombol pada kolom aksi untuk membuka halaman pengerjaan tiket, mengubah status ke <strong>Diproses</strong>, dan mengunggah bukti selesai.'
                    },
                    {
                        targets: ['#specialtyTickets'],
                        placement: 'top',
                        icon: 'fas fa-layer-group',
                        title: 'Pantauan Tiket Sesuai Bidang Spesialisasi',
                        desc: 'Menampilkan daftar tiket masuk pada layanan keahlian Anda agar koordinasi antar-staf pelaksana lebih terpantau.'
                    }
                ];

            case 'staff.tickets.show':
                return [
                    {
                        targets: ['.content-area > .card:first-of-type'],
                        placement: 'bottom',
                        icon: 'fas fa-check-circle',
                        title: 'Panel Status, SLA & Tombol Aksi Staf',
                        desc: 'Klik <strong>Mulai Kerjakan (DIPROSES)</strong> saat mulai menindaklanjuti tiket. Setelah tuntas, klik <strong>Selesaikan Tiket (SELESAI)</strong> untuk mengisi catatan penyelesaian dan mengunggah berkas/foto bukti.'
                    },
                    {
                        targets: ['.ticket-detail-main > .card:first-of-type'],
                        placement: 'top',
                        icon: 'fas fa-file-alt',
                        title: 'Rincian Pengaduan & Dokumen Lampiran',
                        desc: 'Periksa deskripsi permohonan pemohon, isian formulir tambahan, serta klik <strong>Lihat Foto</strong> atau <strong>Unduh</strong> pada berkas syarat yang dilampirkan.'
                    },
                    {
                        targets: ['.ticket-chat-card'],
                        placement: 'top',
                        icon: 'fas fa-comments',
                        title: 'Diskusi Singkat dengan Pemohon',
                        desc: 'Gunakan kolom diskusi ini untuk meminta konfirmasi singkat kepada pemohon (maksimal 50 karakter per pesan) selama tiket aktif dikerjakan.'
                    },
                    {
                        targets: ['.ticket-detail-sidebar > .card:first-of-type'],
                        placement: 'left',
                        icon: 'fas fa-user',
                        title: 'Data Pemohon & Instruksi Admin',
                        desc: 'Lihat identitas lengkap pemohon (NIM/NIP, Email, Prodi) beserta kartu instruksi khusus dan daftar rekan tim staf pelaksana dari Admin.'
                    },
                    {
                        targets: ['.ticket-detail-sidebar > .card:last-of-type'],
                        placement: 'left',
                        icon: 'fas fa-history',
                        title: 'Riwayat Perubahan Status',
                        desc: 'Catatan kronologis setiap tahapan status tiket beserta nama petugas dan waktu perubahannya.'
                    },
                    {
                        targets: ['a.back-link[href*="/staff/tickets"]'],
                        gotoLabel: 'Kembali & Lihat Panduan Tugas Staf',
                        placement: 'bottom',
                        icon: 'fas fa-arrow-left',
                        title: 'Kembali ke Daftar Tugas Staf',
                        desc: 'Klik tautan ini untuk kembali ke daftar antrean tiket tugas Anda.'
                    }
                ];

            // =========================================================
            // ADMIN & SUPER ADMIN PAGES
            // =========================================================
            case 'admin.tickets.index':
                return [
                    {
                        targets: ['.report-btn-group'],
                        disableGoto: true,
                        placement: 'bottom',
                        icon: 'fas fa-file-export',
                        title: 'Ekspor Laporan Tiket (PDF & CSV)',
                        desc: 'Cetak laporan seluruh tiket atau hasil penyaringan aktif ke dokumen <strong>PDF</strong> maupun <strong>CSV</strong> sekali klik.'
                    },
                    {
                        targets: ['form[action*="/admin/tickets"]'],
                        placement: 'bottom',
                        icon: 'fas fa-filter',
                        title: 'Pencarian & Filter Penugasan',
                        desc: 'Cari nomor tiket/nama pemohon, atau saring berdasarkan <strong>Status</strong>, <strong>Kategori</strong>, dan filter <strong>Belum Ditugaskan</strong> untuk menemukan tiket yang belum memiliki staf.'
                    },
                    {
                        targets: ['.table-container'],
                        placement: 'top',
                        icon: 'fas fa-inbox',
                        title: 'Tabel Monitoring Tiket, SLA & Staf',
                        desc: 'Pantau status pengerjaan tiap tiket, indikator ketepatan waktu <strong>SLA</strong> (<em>Tepat Waktu, &lt; 24 Jam, Terlambat</em>), dan nama staf pelaksananya.'
                    },
                    {
                        targets: ['.table-container a.btn[href*="/admin/tickets/"]', '.table-container a.ticket-num'],
                        gotoLabel: 'Buka & Lihat Panduan Detail Tiket Admin',
                        placement: 'left',
                        icon: 'fas fa-chevron-circle-right',
                        title: 'Tombol Detail (Verifikasi & Tugaskan)',
                        desc: 'Klik <strong>Detail</strong> untuk memeriksa kelengkapan berkas pemohon, memverifikasi atau menolak tiket, serta menugaskan staf spesialis.'
                    },
                    {
                        targets: ['#replayTourBtn'],
                        placement: 'bottom',
                        icon: 'fas fa-compass',
                        title: 'Putar Ulang Panduan Manajemen Tiket',
                        desc: 'Klik tombol <strong>Panduan</strong> kapan pun Anda ingin menampilkan ulang langkah-langkah di halaman ini.'
                    }
                ];

            case 'admin.tickets.show':
                return [
                    {
                        targets: ['.content-area > .card:first-of-type'],
                        placement: 'bottom',
                        icon: 'fas fa-check-double',
                        title: 'Panel Verifikasi, Tolak & Tugaskan Staf',
                        desc: 'Pada tiket baru, klik <strong>Verifikasi Tiket</strong> jika syarat sesuai atau <strong>Tolak Tiket</strong> disertai alasan. Klik <strong>Tugaskan ke Staf</strong> untuk memilih satu atau beberapa staf (staf sesuai layanan ditandai lencana <em>SPESIALIS</em>).'
                    },
                    {
                        targets: ['.ticket-detail-main > .card:first-of-type'],
                        placement: 'top',
                        icon: 'fas fa-folder-open',
                        title: 'Pemeriksaan Rincian, Form & Berkas Bukti',
                        desc: 'Tinjau deskripsi pengajuan, kolom formulir dinamis, pratinjau foto/dokumen syarat pemohon, catatan hasil staf, hingga pengiriman pengingat rating.'
                    },
                    {
                        targets: ['.ticket-chat-card'],
                        placement: 'top',
                        icon: 'fas fa-comments',
                        title: 'Ruang Diskusi Tiket (Maks. 50 Karakter)',
                        desc: 'Pantau komunikasi antara pemohon dan staf pelaksana atau kirim pesan singkat secara langsung pada tiket aktif.'
                    },
                    {
                        targets: ['.ticket-detail-sidebar > .card:nth-of-type(1)'],
                        placement: 'left',
                        icon: 'fas fa-id-badge',
                        title: 'Kartu Identitas Pemohon',
                        desc: 'Menampilkan nama lengkap, jenis pengguna (Mahasiswa/Dosen/Alumni), NIM/NIP, alamat email, dan Program Studi pemohon.'
                    },
                    {
                        targets: ['.ticket-detail-sidebar > .card:nth-of-type(2)'],
                        placement: 'left',
                        icon: 'fas fa-users-cog',
                        title: 'Tim Staf Pelaksana & Instruksi Admin',
                        desc: 'Daftar staf yang sedang menangani tiket ini beserta catatan instruksi dari Admin. Klik tombol <strong>Ubah</strong> jika perlu menambah atau mengganti staf.'
                    },
                    {
                        targets: ['.ticket-detail-sidebar > .card:nth-of-type(3)'],
                        placement: 'left',
                        icon: 'fas fa-history',
                        title: 'Riwayat Perjalanan Tiket & Notifikasi',
                        desc: 'Jejak waktu lengkap perubahan status tiket serta catatan pengiriman email notifikasi otomatis ke pemohon.'
                    }
                ];

            case 'admin.categories.index':
                return [
                    {
                        targets: ['.card-header button[onclick*="openCreateModal"]', '.card-header'],
                        placement: 'bottom',
                        icon: 'fas fa-plus-circle',
                        title: 'Tambah Kategori Layanan Baru',
                        desc: 'Klik tombol <strong>Tambah Kategori</strong> untuk membuat kategori baru lengkap dengan nama, deskripsi singkat, urutan tampil, dan pilihan cepat ikon visual.'
                    },
                    {
                        targets: ['.table-container'],
                        placement: 'top',
                        icon: 'fas fa-th-large',
                        title: 'Tabel Kategori, Urutan & Proteksi Hapus',
                        desc: 'Pantau jumlah layanan di setiap kategori dan status <em>Aktif/Nonaktif</em>. Kategori yang telah memiliki layanan otomatis dilindungi agar tidak terhapus tidak sengaja.'
                    },
                    {
                        targets: ['[data-tour="nav-admin-services"]'],
                        gotoLabel: 'Buka & Lihat Panduan Katalog Layanan',
                        placement: 'right',
                        icon: 'fas fa-cogs',
                        title: 'Lanjut Kelola Jenis Layanan',
                        desc: 'Setelah kategori tersedia, buka menu <strong>Layanan</strong> untuk mengatur daftar layanan, durasi SLA, dan persyaratan berkas di dalamnya.'
                    }
                ];

            case 'admin.services.index':
                return [
                    {
                        targets: ['a.btn[href*="/admin/services/create"]'],
                        gotoLabel: 'Buka & Lihat Panduan Tambah Layanan',
                        placement: 'bottom',
                        icon: 'fas fa-plus',
                        title: 'Tambah Layanan Akademik Baru',
                        desc: 'Klik <strong>Tambah Layanan</strong> untuk membuat layanan baru beserta pengaturan target pemohon dan target durasi penyelesaian (SLA).'
                    },
                    {
                        targets: ['.table-container'],
                        placement: 'top',
                        icon: 'fas fa-cogs',
                        title: 'Katalog Layanan, Target User & SLA',
                        desc: 'Tabel ini menampilkan ringkasan tiap layanan: kategori induk, unit pengolah, durasi <strong>SLA</strong>, jumlah tipe pemohon yang diizinkan, serta jumlah syarat berkas.'
                    },
                    {
                        targets: ['.table-container a[href*="/edit"]'],
                        gotoLabel: 'Buka & Lihat Panduan Edit & Syarat Layanan',
                        placement: 'left',
                        icon: 'fas fa-edit',
                        title: 'Edit Layanan & Atur Syarat Dokumen',
                        desc: 'Klik tombol <strong>Edit</strong> (ikon pensil) pada baris layanan untuk mengubah pengaturan SLA sekaligus menambahkan daftar dokumen persyaratan unggahan.'
                    },
                    {
                        targets: ['#replayTourBtn'],
                        placement: 'bottom',
                        icon: 'fas fa-compass',
                        title: 'Putar Ulang Panduan Layanan',
                        desc: 'Klik tombol <strong>Panduan</strong> kapan saja untuk mengulang penjelasan katalog layanan ini.'
                    }
                ];

            case 'admin.services.create':
                return [
                    {
                        targets: ['input[name="name"]'],
                        placement: 'bottom',
                        icon: 'fas fa-tag',
                        title: '1. Nama Layanan Akademik',
                        desc: 'Masukkan nama layanan yang jelas dan mudah dipahami sivitas akademika saat memilih layanan di formulir pengajuan.'
                    },
                    {
                        targets: ['select[name="category_id"]'],
                        placement: 'bottom',
                        icon: 'fas fa-folder',
                        title: '2. Pilih Kategori & Unit Pengolah',
                        desc: 'Tentukan kategori induk layanan ini serta unit pengolah yang bertanggung jawab menanganinya.'
                    },
                    {
                        targets: ['input[name="sla_duration"]', 'select[name="sla_unit"]'],
                        placement: 'bottom',
                        icon: 'fas fa-clock',
                        title: '3. Tentukan Target Waktu SLA',
                        desc: 'Atur angka durasi dan satuan waktu (<em>Jam, Hari Kalender,</em> atau <em>Hari Kerja</em>) sebagai dasar perhitungan otomatis tenggat waktu tiket.'
                    },
                    {
                        targets: ['input[name="targets[]"]', 'form[action*="/admin/services"]'],
                        placement: 'top',
                        icon: 'fas fa-users',
                        title: '4. Centang Target Pengguna Layanan',
                        desc: 'Pilih tipe pengguna mana saja (<strong>Mahasiswa</strong>, <strong>Dosen/Pegawai</strong>, dan/atau <strong>Alumni</strong>) yang berhak melihat dan mengajukan layanan ini.'
                    },
                    {
                        targets: ['form[action*="/admin/services"] button[type="submit"]'],
                        placement: 'top',
                        icon: 'fas fa-save',
                        title: '5. Simpan & Lanjut ke Persyaratan',
                        desc: 'Klik <strong>Simpan Layanan &amp; Lanjut ke Persyaratan</strong> untuk menyimpan layanan sekaligus beralih ke pengaturan dokumen unggahan.'
                    }
                ];

            case 'admin.services.edit':
                return [
                    {
                        targets: ['.content-area .card:nth-of-type(1)'],
                        placement: 'bottom',
                        icon: 'fas fa-cogs',
                        title: '1. Pengaturan Utama Layanan & SLA',
                        desc: 'Perbarui nama layanan, kategori, unit pengolah, durasi <strong>SLA</strong>, centang target pemohon, atau ubah status aktif layanan, lalu klik <strong>Simpan Perubahan Layanan</strong>.'
                    },
                    {
                        targets: ['form[action*="/requirements"]'],
                        placement: 'top',
                        icon: 'fas fa-file-upload',
                        title: '2. Tambah Syarat Dokumen Lampiran',
                        desc: 'Tambahkan dokumen yang harus dilampirkan pemohon (misal: <em>Scan KTM / Transkrip</em>), tentukan format berkas yang diizinkan, batas ukuran KB, serta status <strong>Wajib/Opsional</strong>.'
                    },
                    {
                        targets: ['.content-area .card:nth-of-type(2)'],
                        placement: 'top',
                        icon: 'fas fa-list-check',
                        title: '3. Daftar Persyaratan Dokumen Aktif',
                        desc: 'Tinjau atau hapus persyaratan dokumen yang saat ini terpasang pada layanan akademik tersebut.'
                    },
                    {
                        targets: ['a.back-link[href*="/admin/services"]'],
                        gotoLabel: 'Kembali & Lihat Panduan Katalog Layanan',
                        placement: 'bottom',
                        icon: 'fas fa-arrow-left',
                        title: 'Kembali ke Katalog Layanan',
                        desc: 'Klik tautan ini untuk kembali ke daftar seluruh layanan akademik.'
                    }
                ];

            case 'admin.staff.index':
                return [
                    {
                        targets: ['a.btn[href*="/admin/staff/create"]'],
                        gotoLabel: 'Buka & Lihat Panduan Tambah Staf',
                        placement: 'bottom',
                        icon: 'fas fa-user-plus',
                        title: 'Tambah Akun Staf Baru',
                        desc: 'Klik <strong>Tambah Staf Baru</strong> untuk membuat akun petugas pelaksana baru sekaligus memilih daftar keahlian layanannya.'
                    },
                    {
                        targets: ['form[action*="/admin/staff"]'],
                        placement: 'bottom',
                        icon: 'fas fa-search',
                        title: 'Pencarian Staf & Filter Spesialisasi',
                        desc: 'Cari nama/NIP/email staf, atau pilih dropdown <strong>Spesialisasi Layanan</strong> untuk melihat siapa saja staf yang berkompeten di layanan tersebut.'
                    },
                    {
                        targets: ['.table-container'],
                        placement: 'top',
                        icon: 'fas fa-user-tie',
                        title: 'Daftar Staf, Spesialisasi & Beban Tiket',
                        desc: 'Pantau lencana keahlian layanan tiap staf, jumlah <strong>Beban Tiket</strong> yang sedang dikerjakan, serta status keaktifan akun.'
                    },
                    {
                        targets: ['.table-container a[href*="/edit"]'],
                        gotoLabel: 'Buka & Lihat Panduan Edit Staf',
                        placement: 'left',
                        icon: 'fas fa-edit',
                        title: 'Edit Profil & Spesialisasi Staf',
                        desc: 'Klik ikon <strong>Edit</strong> untuk memperbarui informasi akun staf atau menyesuaikan centang bidang spesialisasi layanannya.'
                    }
                ];

            case 'admin.staff.create':
            case 'admin.staff.edit':
                return [
                    {
                        targets: ['.content-area form > .card:nth-of-type(1)'],
                        placement: 'bottom',
                        icon: 'fas fa-id-card',
                        title: '1. Informasi Identitas & Akun Staf',
                        desc: 'Lengkapi Nama Lengkap, NIP/NIK, Email login, dan Kata Sandi staf, serta pastikan centang <strong>Akun Staf Aktif</strong> menyala agar staf dapat menerima tugas.'
                    },
                    {
                        targets: ['.content-area form > .card:nth-of-type(2)'],
                        placement: 'top',
                        icon: 'fas fa-certificate',
                        title: '2. Centang Bidang Spesialisasi Layanan',
                        desc: 'Pilih layanan apa saja yang menjadi keahlian staf ini. Saat Admin menugaskan tiket layanan terkait, staf ini akan direkomendasikan dengan lencana <strong>SPESIALIS</strong>.'
                    },
                    {
                        targets: ['button[onclick*="toggleAllSpecialties"]'],
                        placement: 'bottom',
                        icon: 'fas fa-check-double',
                        title: '3. Tombol Pilih Cepat Spesialisasi',
                        desc: 'Gunakan tombol <strong>Pilih Semua</strong>, <strong>Hapus Semua</strong>, atau <strong>Toggle Kategori</strong> untuk mempercepat pencentangan keahlian staf.'
                    },
                    {
                        targets: ['.content-area form button[type="submit"]'],
                        placement: 'top',
                        icon: 'fas fa-save',
                        title: '4. Simpan Konfigurasi Staf',
                        desc: 'Klik tombol simpan di bagian bawah formulir untuk menerapkan akun dan spesialisasi staf.'
                    }
                ];

            case 'admin.alumni.index':
                return [
                    {
                        targets: ['.content-area > div:nth-of-type(2)'],
                        navSelector: 'a[href*="tab=accounts"]',
                        gotoLabel: 'Buka Tab Daftar Akun Alumni',
                        placement: 'bottom',
                        icon: 'fas fa-folder-tree',
                        title: 'Tab Verifikasi Pendaftar & Akun Alumni',
                        desc: 'Beralih antara antrean <strong>Menunggu Verifikasi</strong>, riwayat <strong>Disetujui</strong>, <strong>Ditolak</strong>, serta tab <strong>Daftar Akun Alumni</strong> yang sudah aktif.'
                    },
                    {
                        targets: ['form[action*="alumni-verifications"]'],
                        placement: 'bottom',
                        icon: 'fas fa-search',
                        title: 'Pencarian Cepat NIM / Nama Alumni',
                        desc: 'Ketik nama lengkap, NIM, alamat email, atau nomor HP alumni untuk menyaring daftar pada tab yang sedang dibuka.'
                    },
                    {
                        targets: ['.table-container'],
                        placement: 'top',
                        icon: 'fas fa-user-graduate',
                        title: 'Pemeriksaan Bukti Kelulusan & Aksi Akun',
                        desc: 'Pada tab verifikasi: klik <strong>Lihat Bukti</strong> untuk mengecek keaslian Ijazah/SKL/Transkrip, lalu klik <strong>Setujui</strong> (otomatis mengaktifkan/meng-upgrade akun) atau <strong>Tolak</strong>. Pada tab Daftar Akun: tersedia tombol <strong>Reset Sandi</strong> dan <strong>Aktifkan/Nonaktifkan</strong>.'
                    },
                    {
                        targets: ['#replayTourBtn'],
                        placement: 'bottom',
                        icon: 'fas fa-compass',
                        title: 'Putar Ulang Panduan Verifikasi Alumni',
                        desc: 'Klik tombol <strong>Panduan</strong> kapan saja untuk menampilkan kembali petunjuk halaman ini.'
                    }
                ];

            case 'admin.ratings.index':
                return [
                    {
                        targets: ['.content-area > div > div:nth-of-type(2)'],
                        placement: 'bottom',
                        icon: 'fas fa-chart-bar',
                        title: 'Ringkasan Skor Kepuasan Layanan (CSAT)',
                        desc: 'Memantau skor <strong>Rata-Rata Rating</strong> (skala 1–5), <strong>Total Ulasan</strong>, persentase kepuasan bintang 4 &amp; 5, serta jumlah tiket selesai yang belum dinilai.'
                    },
                    {
                        targets: ['form[action*="remind-all"]'],
                        placement: 'bottom',
                        icon: 'fas fa-paper-plane',
                        title: 'Kirim Pengingat Rating via Email',
                        desc: 'Terdapat tiket selesai yang belum dinilai? Klik <strong>Kirim Pengingat ke Semua</strong> atau tombol ingatkan per tiket untuk mengirim pengingat ke email pemohon.'
                    },
                    {
                        targets: ['form[action*="/admin/ratings"]'],
                        placement: 'bottom',
                        icon: 'fas fa-filter',
                        title: 'Filter Skor Bintang & Kategori',
                        desc: 'Saring daftar ulasan berdasarkan perolehan bintang (1–5 bintang) maupun kategori layanan untuk mengevaluasi kinerja layanan.'
                    },
                    {
                        targets: ['.content-area table'],
                        navSelector: 'a[href*="/admin/tickets/"]',
                        gotoLabel: 'Buka & Lihat Panduan Detail Tiket',
                        placement: 'top',
                        icon: 'fas fa-comments',
                        title: 'Tabel Ulasan & Masukan Sivitas',
                        desc: 'Baca komentar masukan dari pemohon secara lengkap. Klik nomor tiket berwarna hijau untuk meninjau riwayat pengerjaan tiket tersebut.'
                    }
                ];

            case 'admin.activity-logs.index':
                return [
                    {
                        targets: ['form[action*="activity-logs"]'],
                        placement: 'bottom',
                        icon: 'fas fa-filter',
                        title: 'Filter Pencarian, Jenis Aksi & Modul',
                        desc: 'Saring catatan audit berdasarkan nama pengguna/alamat IP, jenis aksi (<em>LOGIN, CREATE, VERIFY, ASSIGN, COMPLETE</em>), atau modul sistem.'
                    },
                    {
                        targets: ['.table-container'],
                        placement: 'top',
                        icon: 'fas fa-history',
                        title: 'Tabel Jejak Audit (Audit Trail)',
                        desc: 'Menampilkan waktu presisi aktivitas, identitas pelaku, label aksi, modul terkait, rincian aktivitas, hingga alamat IP perangkat.'
                    },
                    {
                        targets: ['#replayTourBtn'],
                        placement: 'bottom',
                        icon: 'fas fa-compass',
                        title: 'Putar Ulang Panduan Activity Log',
                        desc: 'Gunakan tombol <strong>Panduan</strong> di kanan atas bila ingin meninjau ulang fungsi filter dan tabel log.'
                    }
                ];

            case 'admin.maintenance.index':
                return [
                    {
                        targets: ['.content-area > .card:first-of-type'],
                        placement: 'bottom',
                        icon: 'fas fa-power-off',
                        title: 'Sakelar Mode Pemeliharaan (Maintenance 503)',
                        desc: 'Aktifkan <strong>Maintenance Mode</strong> saat melakukan pemeliharaan agar akses pengguna biasa ditutup sementara dengan halaman 503, sedangkan Admin tetap dapat mengakses sistem.'
                    },
                    {
                        targets: ['.content-area > div[style*="grid-template-columns"]'],
                        placement: 'bottom',
                        icon: 'fas fa-server',
                        title: 'Indikator Kesehatan Server & Database',
                        desc: 'Memantau versi PHP, versi Laravel, status koneksi database aktif, serta mode environment aplikasi secara langsung.'
                    },
                    {
                        targets: ['form[action*="maintenance/cache"]'],
                        placement: 'top',
                        icon: 'fas fa-broom',
                        title: 'Bersihkan Cache Sistem Sekali Klik',
                        desc: 'Setelah memperbarui file konfigurasi atau tampilan di server hosting, klik <strong>Bersihkan Cache Sistem</strong> agar perubahan langsung aktif tanpa perintah terminal.'
                    },
                    {
                        targets: ['a[href*="/admin/admins"]'],
                        gotoLabel: 'Buka & Lihat Panduan Kelola Admin',
                        placement: 'top',
                        icon: 'fas fa-user-shield',
                        title: 'Pintasan Kelola Akun Administrator',
                        desc: 'Beralih cepat ke halaman manajemen akun Admin (Manajer Layanan) atau tinjau Activity Log penuh.'
                    }
                ];

            case 'admin.admins.index':
                return [
                    {
                        targets: ['button[onclick*="openCreateAdminModal"]'],
                        placement: 'bottom',
                        icon: 'fas fa-user-plus',
                        title: 'Tambah Akun Admin (Manajer Baru)',
                        desc: 'Klik <strong>Tambah Admin Baru</strong> untuk membuat akun manajer layanan baru lengkap dengan Nama, Email, Nomor Identitas (NIP/NIK), dan Password.'
                    },
                    {
                        targets: ['.table-container'],
                        placement: 'top',
                        icon: 'fas fa-user-shield',
                        title: 'Daftar Administrator & Proteksi Akun',
                        desc: 'Pantau waktu login terakhir dan status aktif tiap Admin. Gunakan ikon <strong>Edit</strong> untuk memperbarui data atau kata sandi; akun Anda sendiri dilindungi agar tidak terhapus.'
                    },
                    {
                        targets: ['[data-tour="nav-superadmin-maintenance"]'],
                        gotoLabel: 'Buka & Lihat Panduan Maintenance',
                        placement: 'right',
                        icon: 'fas fa-server',
                        title: 'Kembali ke Pusat Kontrol Sistem',
                        desc: 'Akses kembali menu <strong>Maintenance</strong> untuk pengaturan mode pemeliharaan dan pembersihan cache server.'
                    }
                ];

            default:
                return [
                    {
                        targets: ['.content-area .card', '.content-area'],
                        placement: 'top',
                        icon: 'fas fa-window-maximize',
                        title: 'Area Kerja Halaman Aktif',
                        desc: 'Gunakan filter pencarian, formulir, serta tombol aksi yang tersedia pada halaman ini untuk mengelola layanan akademik.',
                        showDashboardLink: true
                    },
                    {
                        targets: ['[data-tour="sidebar-nav"]', '[data-tour="mobile-nav"]'],
                        placement: 'right',
                        icon: 'fas fa-bars',
                        title: 'Menu Navigasi Utama',
                        desc: 'Gunakan bilah navigasi ini untuk berpindah antar-modul layanan sesuai peran akun Anda.'
                    },
                    {
                        targets: ['#replayTourBtn'],
                        placement: 'bottom',
                        icon: 'fas fa-compass',
                        title: 'Tombol Putar Ulang Panduan',
                        desc: 'Klik tombol <strong>Panduan</strong> kapan saja untuk melihat kembali petunjuk halaman.'
                    }
                ];
        }
    }

    var SipalaTour = {
        config: null,
        steps: [],
        currentIndex: 0,
        active: false,
        isReplayMode: false,
        backdropEl: null,
        shields: [],
        spotlightEl: null,
        popoverEl: null,
        rafId: null,
        scrollTimer: null,

        init: function (config) {
            this.config = config || {};
            var self = this;
            var pageKey = this.config.pageKey || 'dashboard';

            // 1. Check cross-page click-through flag (?tour=1 or sessionStorage)
            var forceCrossPage = false;
            try {
                if (sessionStorage.getItem(FORCE_NEXT_TOUR_KEY) === '1') {
                    forceCrossPage = true;
                    sessionStorage.removeItem(FORCE_NEXT_TOUR_KEY);
                }
            } catch (e) {}

            var params = new URLSearchParams(window.location.search);
            if (params.get('tour') === '1') {
                forceCrossPage = true;
                if (window.history && window.history.replaceState) {
                    params.delete('tour');
                    var qs = params.toString();
                    var cleanUrl = window.location.pathname + (qs ? '?' + qs : '') + window.location.hash;
                    window.history.replaceState({}, document.title, cleanUrl);
                }
            }

            if (forceCrossPage) {
                setTimeout(function () {
                    self.start(false);
                }, 280);
                return;
            }

            // 2. Auto-start on ANY page the user visits for the first time (unless muted)
            var localState = getLocalTourState(this.config.userId);
            var seenLocally = localState.mute_all || localState.pages.indexOf(pageKey) !== -1;

            if (this.config.autoStart && !this.config.muteAll && !seenLocally) {
                setTimeout(function () {
                    self.start(false);
                }, 380);
            }
        },

        ensureDom: function () {
            if (this.backdropEl) return;

            var backdrop = document.createElement('div');
            backdrop.className = 'sipala-tour-backdrop';
            backdrop.id = 'sipalaTourBackdrop';
            document.body.appendChild(backdrop);

            var shields = [];
            for (var s = 0; s < 4; s++) {
                var sh = document.createElement('div');
                sh.className = 'sipala-tour-shield';
                sh.setAttribute('data-shield-idx', String(s));
                document.body.appendChild(sh);
                shields.push(sh);
            }

            var spotlight = document.createElement('div');
            spotlight.className = 'sipala-tour-spotlight';
            spotlight.id = 'sipalaTourSpotlight';
            document.body.appendChild(spotlight);

            var popover = document.createElement('div');
            popover.className = 'sipala-tour-popover';
            popover.id = 'sipalaTourPopover';
            popover.setAttribute('role', 'dialog');
            popover.setAttribute('aria-modal', 'true');
            popover.setAttribute('aria-labelledby', 'sipalaTourTitle');
            document.body.appendChild(popover);

            this.backdropEl = backdrop;
            this.shields = shields;
            this.spotlightEl = spotlight;
            this.popoverEl = popover;

            var self = this;
            this._onResizeOrScroll = function () {
                if (!self.active) return;
                if (self.rafId) cancelAnimationFrame(self.rafId);
                self.rafId = requestAnimationFrame(function () {
                    self.positionCurrentStep(false);
                });
            };

            this._onKeyDown = function (e) {
                if (!self.active) return;
                if (e.key === 'Escape') {
                    e.preventDefault();
                    self.finish(true, false);
                } else if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    self.next();
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    self.prev();
                }
            };

            // Capture clicks on highlighted buttons/links so navigating to another page immediately launches that page's full tour
            this._onDocumentClickCapture = function (e) {
                if (!self.active) return;
                if (self.popoverEl && self.popoverEl.contains(e.target)) return;
                if (e.target.classList && e.target.classList.contains('sipala-tour-shield')) {
                    e.preventDefault();
                    e.stopPropagation();
                    return;
                }
                if (e.target === self.backdropEl) {
                    e.preventDefault();
                    e.stopPropagation();
                    return;
                }

                var clickedLink = e.target.closest ? e.target.closest('a[href]') : null;
                if (clickedLink && isNavigableInternalLink(clickedLink)) {
                    self.prepareCrossPageTour();
                    return;
                }

                var modalTrigger = e.target.closest ? e.target.closest('button[onclick], a[onclick]') : null;
                if (modalTrigger) {
                    var oc = modalTrigger.getAttribute('onclick') || '';
                    if (/open[A-Za-z]+Modal|openPhotoViewer/.test(oc)) {
                        self.finish(true, false);
                    }
                }
            };

            window.addEventListener('resize', this._onResizeOrScroll, { passive: true });
            window.addEventListener('scroll', this._onResizeOrScroll, { passive: true, capture: true });
            document.addEventListener('keydown', this._onKeyDown);
            document.addEventListener('click', this._onDocumentClickCapture, true);
        },

        setShieldsActive: function (active) {
            for (var i = 0; i < this.shields.length; i++) {
                this.shields[i].classList.toggle('is-active', !!active);
            }
        },

        updateShieldRects: function (sLeft, sTop, sRight, sBottom, vw, vh) {
            if (this.shields.length < 4) return;
            var sHeight = Math.max(0, sBottom - sTop);

            // Top
            this.shields[0].style.left = '0px';
            this.shields[0].style.top = '0px';
            this.shields[0].style.width = vw + 'px';
            this.shields[0].style.height = Math.max(0, sTop) + 'px';

            // Bottom
            this.shields[1].style.left = '0px';
            this.shields[1].style.top = sBottom + 'px';
            this.shields[1].style.width = vw + 'px';
            this.shields[1].style.height = Math.max(0, vh - sBottom) + 'px';

            // Left
            this.shields[2].style.left = '0px';
            this.shields[2].style.top = sTop + 'px';
            this.shields[2].style.width = Math.max(0, sLeft) + 'px';
            this.shields[2].style.height = sHeight + 'px';

            // Right
            this.shields[3].style.left = sRight + 'px';
            this.shields[3].style.top = sTop + 'px';
            this.shields[3].style.width = Math.max(0, vw - sRight) + 'px';
            this.shields[3].style.height = sHeight + 'px';
        },

        prepareCrossPageTour: function () {
            try {
                sessionStorage.setItem(FORCE_NEXT_TOUR_KEY, '1');
            } catch (e) {}
            this.persistCompletion(false, true);
        },

        closeOpenMenus: function () {
            var notifMenu = document.getElementById('notifDropdownMenu');
            if (notifMenu) notifMenu.classList.remove('show');
            if (typeof window.closeSidebar === 'function') {
                window.closeSidebar();
            }
        },

        start: function (isReplay) {
            if (!this.config) {
                this.config = window.SIPALA_TOUR_CONFIG || {};
            }
            this.ensureDom();
            this.closeOpenMenus();

            var rawSteps = buildPageSteps(this.config);

            // Keep modal steps (targets: []) and steps whose selector resolves to a visible element
            this.steps = rawSteps.filter(function (step) {
                if (!step.targets || step.targets.length === 0) {
                    return true;
                }
                return resolveTargetElement(step) !== null;
            });

            if (!this.steps.length) return;

            this.isReplayMode = !!isReplay;
            this.currentIndex = 0;
            this.active = true;
            this.backdropEl.classList.add('is-active');
            this.popoverEl.classList.add('is-active');
            this.renderStep();
        },

        next: function () {
            if (!this.active) return;
            if (this.currentIndex < this.steps.length - 1) {
                this.currentIndex++;
                this.renderStep();
            } else {
                this.finish(true, false);
            }
        },

        prev: function () {
            if (!this.active) return;
            if (this.currentIndex > 0) {
                this.currentIndex--;
                this.renderStep();
            }
        },

        finish: function (persistSeen, muteAll) {
            if (this.scrollTimer) {
                clearTimeout(this.scrollTimer);
                this.scrollTimer = null;
            }
            this.active = false;
            if (this.backdropEl) {
                this.backdropEl.classList.remove('is-active', 'is-modal-step');
            }
            this.setShieldsActive(false);
            if (this.spotlightEl) {
                this.spotlightEl.classList.remove('is-visible');
            }
            if (this.popoverEl) {
                this.popoverEl.classList.remove('is-active', 'is-centered');
            }
            if (persistSeen) {
                this.persistCompletion(!!muteAll, false);
            }
        },

        persistCompletion: function (muteAll, useKeepAlive) {
            var cfg = this.config || {};
            var pageKey = cfg.pageKey || 'dashboard';
            saveLocalTourState(cfg.userId, pageKey, !!muteAll);
            if (muteAll) {
                cfg.muteAll = true;
            }

            var token = getCsrfToken();
            if (!cfg.completeUrl || !token) return;

            var payload = JSON.stringify({
                completed: true,
                page: pageKey,
                mute_all: !!muteAll
            });

            fetch(cfg.completeUrl, {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: !!useKeepAlive,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token
                },
                body: payload
            })
            .then(function (res) {
                if (!res.ok && cfg.fallbackCompleteUrl) {
                    var sep = cfg.fallbackCompleteUrl.indexOf('?') === -1 ? '?' : '&';
                    var fallbackUrl = cfg.fallbackCompleteUrl +
                        sep + 'page=' + encodeURIComponent(pageKey) +
                        (muteAll ? '&mute_all=1' : '');
                    return fetch(fallbackUrl, {
                        method: 'GET',
                        credentials: 'same-origin',
                        keepalive: !!useKeepAlive,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': token
                        }
                    });
                }
                return res;
            })
            .catch(function () {});
        },

        renderStep: function () {
            if (!this.active) return;
            var step = this.steps[this.currentIndex];
            if (!step) return;

            var total = this.steps.length;
            var stepNum = this.currentIndex + 1;
            var pct = Math.round((stepNum / total) * 100);
            var isFirst = this.currentIndex === 0;
            var isLast = this.currentIndex === total - 1;
            var badgeText = escapeHtml(getPageBadgeText(this.config));

            var targetEl = resolveTargetElement(step);
            var navHref = resolveStepNavLink(targetEl, step);
            var gotoHtml = '';

            if (navHref) {
                var tourDest = buildTourHref(navHref);
                var btnLabel = escapeHtml(step.gotoLabel || 'Buka & Lihat Panduan Halaman Ini');
                gotoHtml =
                    '<div class="sipala-tour-goto-wrap">' +
                        '<a href="' + escapeHtml(tourDest) + '" class="sipala-tour-goto-btn" data-tour-goto="1">' +
                            '<span><i class="fas fa-external-link-alt"></i> ' + btnLabel + '</span>' +
                            '<i class="fas fa-arrow-right"></i>' +
                        '</a>' +
                        '<div class="sipala-tour-click-hint">' +
                            '<i class="fas fa-mouse-pointer"></i>' +
                            '<span>Klik langsung tombol yang disorot atau tombol di atas untuk melihat panduan halamannya.</span>' +
                        '</div>' +
                    '</div>';
            } else if (step.showDashboardLink && !this.config.isDashboard && this.config.dashboardTourUrl) {
                gotoHtml =
                    '<div><a class="sipala-tour-dashboard-link" href="' + escapeHtml(this.config.dashboardTourUrl) + '" data-tour-goto="1">' +
                    '<i class="fas fa-home"></i> Buka Panduan Utama di Dashboard</a></div>';
            }

            var muteBarHtml = '';
            if (!this.isReplayMode && !this.config.muteAll) {
                muteBarHtml =
                    '<div class="sipala-tour-mute-bar">' +
                        '<button type="button" class="sipala-tour-mute-btn" data-tour-action="mute-all">' +
                            'Jangan tampilkan otomatis di halaman lain' +
                        '</button>' +
                    '</div>';
            }

            this.popoverEl.innerHTML =
                '<div class="sipala-tour-head">' +
                    '<span class="sipala-tour-badge"><i class="fas fa-compass"></i> ' + badgeText + '</span>' +
                    '<div class="sipala-tour-meta">' +
                        '<span class="sipala-tour-step-num">' + stepNum + ' / ' + total + '</span>' +
                        '<button type="button" class="sipala-tour-close" data-tour-action="close" aria-label="Tutup panduan" title="Tutup (Esc)">' +
                            '<i class="fas fa-times"></i>' +
                        '</button>' +
                    '</div>' +
                '</div>' +
                '<div class="sipala-tour-progress">' +
                    '<div class="sipala-tour-progress-bar" style="width:' + pct + '%;"></div>' +
                '</div>' +
                '<div class="sipala-tour-body">' +
                    '<h3 class="sipala-tour-title" id="sipalaTourTitle">' +
                        '<span class="sipala-tour-title-icon"><i class="' + escapeHtml(step.icon || 'fas fa-info-circle') + '"></i></span>' +
                        '<span>' + escapeHtml(step.title) + '</span>' +
                    '</h3>' +
                    '<p class="sipala-tour-desc">' + step.desc + '</p>' +
                    gotoHtml +
                '</div>' +
                muteBarHtml +
                '<div class="sipala-tour-foot">' +
                    (!isLast
                        ? '<button type="button" class="sipala-tour-skip" data-tour-action="skip">Lewati</button>'
                        : '<span></span>') +
                    '<div class="sipala-tour-nav-btns">' +
                        (!isFirst
                            ? '<button type="button" class="sipala-tour-btn sipala-tour-btn-prev" data-tour-action="prev"><i class="fas fa-arrow-left"></i> Sebelumnya</button>'
                            : '') +
                        (isLast
                            ? '<button type="button" class="sipala-tour-btn sipala-tour-btn-finish" data-tour-action="finish"><i class="fas fa-check"></i> Selesai</button>'
                            : '<button type="button" class="sipala-tour-btn sipala-tour-btn-next" data-tour-action="next">Lanjut <i class="fas fa-arrow-right"></i></button>') +
                    '</div>' +
                '</div>';

            var self = this;
            this.popoverEl.querySelectorAll('[data-tour-action]').forEach(function (btn) {
                btn.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    var act = btn.getAttribute('data-tour-action');
                    if (act === 'next') self.next();
                    else if (act === 'prev') self.prev();
                    else if (act === 'mute-all') self.finish(true, true);
                    else if (act === 'skip' || act === 'close' || act === 'finish') self.finish(true, false);
                });
            });

            this.popoverEl.querySelectorAll('[data-tour-goto]').forEach(function (linkEl) {
                linkEl.addEventListener('click', function () {
                    self.prepareCrossPageTour();
                });
            });

            this.positionCurrentStep(true);

            var primaryBtn = this.popoverEl.querySelector('[data-tour-action="next"], [data-tour-action="finish"]');
            if (primaryBtn && typeof primaryBtn.focus === 'function') {
                primaryBtn.focus({ preventScroll: true });
            }
        },

        positionCurrentStep: function (allowScroll) {
            if (!this.active) return;
            var step = this.steps[this.currentIndex];
            if (!step) return;

            if (this.scrollTimer) {
                clearTimeout(this.scrollTimer);
                this.scrollTimer = null;
            }

            var targetEl = resolveTargetElement(step);

            // Centered modal step (no target element)
            if (!targetEl) {
                this.backdropEl.classList.add('is-modal-step');
                this.setShieldsActive(false);
                this.spotlightEl.classList.remove('is-visible');
                this.popoverEl.classList.add('is-centered');
                this.popoverEl.style.top = '50%';
                this.popoverEl.style.left = '50%';
                return;
            }

            this.backdropEl.classList.remove('is-modal-step');
            this.popoverEl.classList.remove('is-centered');

            var vw = window.innerWidth;
            var vh = window.innerHeight;
            var isMobile = vw < 768;

            // Scroll target into comfortable viewport band if needed
            if (allowScroll) {
                var self = this;
                var sidebarContainer = targetEl.closest('.sidebar');
                if (sidebarContainer) {
                    targetEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                    this.scrollTimer = setTimeout(function () {
                        self.positionCurrentStep(false);
                    }, 240);
                } else if (!hasFixedOrStickyAncestor(targetEl)) {
                    var rawRect = targetEl.getBoundingClientRect();
                    var safeTop = isMobile ? 68 : 80;
                    var safeBottom = vh - (isMobile ? 84 : 28);
                    var bandHeight = Math.max(200, safeBottom - safeTop);

                    if (rawRect.top < safeTop || rawRect.bottom > safeBottom) {
                        var desiredY;
                        if (rawRect.height > bandHeight * 0.62) {
                            desiredY = window.scrollY + rawRect.top - (safeTop + 12);
                        } else {
                            desiredY = window.scrollY + rawRect.top - (safeTop + (bandHeight - rawRect.height) / 2);
                        }
                        window.scrollTo({
                            top: Math.max(0, Math.round(desiredY)),
                            behavior: 'smooth'
                        });
                        this.scrollTimer = setTimeout(function () {
                            self.positionCurrentStep(false);
                        }, 280);
                    }
                }
            }

            var rect = targetEl.getBoundingClientRect();
            var pad = typeof step.padding === 'number' ? step.padding : 8;

            var sLeft = Math.max(6, Math.round(rect.left - pad));
            var sTop = Math.max(6, Math.round(rect.top - pad));
            var sRight = Math.min(vw - 6, Math.round(rect.right + pad));
            var sBottom = Math.min(vh - 6, Math.round(rect.bottom + pad));

            var maxSpotHeight = Math.round(vh * (isMobile ? 0.44 : 0.58));
            if (sBottom - sTop > maxSpotHeight) {
                sBottom = sTop + maxSpotHeight;
            }

            var sWidth = Math.max(24, sRight - sLeft);
            var sHeight = Math.max(24, sBottom - sTop);
            sRight = sLeft + sWidth;
            sBottom = sTop + sHeight;

            this.spotlightEl.style.left = sLeft + 'px';
            this.spotlightEl.style.top = sTop + 'px';
            this.spotlightEl.style.width = sWidth + 'px';
            this.spotlightEl.style.height = sHeight + 'px';
            this.spotlightEl.classList.add('is-visible');

            // Activate 4 click shields around the spotlight cutout so ONLY the highlighted target is clickable
            this.updateShieldRects(sLeft, sTop, sRight, sBottom, vw, vh);
            this.setShieldsActive(true);

            // Compute smart popover coordinates without overlapping spotlight
            var popRect = this.popoverEl.getBoundingClientRect();
            var popW = popRect.width || Math.min(390, vw - 24);
            var popH = popRect.height || 260;
            var gap = 14;
            var edge = 12;

            var spaceTop = sTop - gap - edge;
            var spaceBottom = vh - sBottom - gap - edge;
            var spaceRight = vw - sRight - gap - edge;
            var spaceLeft = sLeft - gap - edge;

            var chosen = step.placement || 'bottom';
            if (isMobile) {
                chosen = spaceBottom >= popH || spaceBottom >= spaceTop ? 'bottom' : 'top';
            } else {
                var fits = {
                    bottom: spaceBottom >= popH,
                    top: spaceTop >= popH,
                    right: spaceRight >= popW,
                    left: spaceLeft >= popW
                };
                if (!fits[chosen]) {
                    var order = ['bottom', 'top', 'right', 'left'];
                    for (var k = 0; k < order.length; k++) {
                        if (fits[order[k]]) {
                            chosen = order[k];
                            break;
                        }
                    }
                }
            }

            var pLeft, pTop;
            var centerX = sLeft + sWidth / 2;
            var centerY = sTop + sHeight / 2;

            if (isMobile) {
                pLeft = Math.round((vw - popW) / 2);
                if (chosen === 'bottom') {
                    pTop = sBottom + gap;
                    if (pTop + popH > vh - edge) {
                        pTop = Math.max(edge, vh - popH - edge);
                    }
                } else {
                    pTop = sTop - popH - gap;
                    if (pTop < edge) {
                        pTop = edge;
                    }
                }
            } else if (chosen === 'right') {
                pLeft = sRight + gap;
                pTop = Math.round(centerY - popH / 2);
            } else if (chosen === 'left') {
                pLeft = sLeft - popW - gap;
                pTop = Math.round(centerY - popH / 2);
            } else if (chosen === 'top') {
                pLeft = Math.round(centerX - popW / 2);
                pTop = sTop - popH - gap;
            } else {
                pLeft = Math.round(centerX - popW / 2);
                pTop = sBottom + gap;
            }

            // Clamp within viewport bounds
            pLeft = Math.max(edge, Math.min(pLeft, vw - popW - edge));
            pTop = Math.max(edge, Math.min(pTop, vh - popH - edge));

            this.popoverEl.style.left = Math.round(pLeft) + 'px';
            this.popoverEl.style.top = Math.round(pTop) + 'px';
        }
    };

    window.SipalaTour = SipalaTour;

    document.addEventListener('DOMContentLoaded', function () {
        if (window.SIPALA_TOUR_CONFIG) {
            SipalaTour.init(window.SIPALA_TOUR_CONFIG);
        }
    });
})();

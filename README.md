# Vokatia

**Sistem Monitoring PKL & Pemetaan Kompetensi Siswa SMK — end-to-end.**
Dibuat untuk *Traspac Competition 2027* (kategori Web/Mobile Apps, tema Pendidikan) dengan **Laravel 12 · Tailwind CSS v4 · MySQL**.

[![CI](https://github.com/wibisanabama/vokatia/actions/workflows/ci.yml/badge.svg)](https://github.com/wibisanabama/vokatia/actions/workflows/ci.yml)

> Setiap jam kerja siswa di industri **tercatat** (presensi GPS), **tervalidasi** (mentor), dan **terpetakan** ke Capaian Pembelajaran (CP) jurusan — sehingga sekolah tahu kompetensi mana yang benar-benar terbentuk, bukan sekadar siswa "sudah PKL".

---

## Fitur Unggulan

| Fitur | Penjelasan | Kode utama |
|---|---|---|
| **Smart Geofencing** | Presensi berbasis radius GPS industri. Jarak dihitung di **server** dengan *Haversine Formula*. Di luar radius → status *Dinas Luar* (wajib alasan + selfie, diverifikasi mentor). | `GeofencingService`, `AttendanceService` |
| **Competency Matrix & Skill-Gap** | Jurnal wajib dikaitkan ke CP dengan alokasi jam per CP. Saat mentor menyetujui, jam otomatis terakumulasi dan dirender sebagai **Radar Chart** kesenjangan + **Rekomendasi Fokus Belajar**. | `CompetencyAnalyticsService` |
| **Anti-Rapel (H+2)** | Jurnal terkunci setelah H+2, tanggal masa depan ditolak, 1 jurnal/hari, dan hanya untuk hari yang ada presensi valid. | `JournalService` |
| **Two-Way Verification** | Bulk-approve oleh mentor dalam `DB::transaction` + `lockForUpdate` (cegah double-approve & race condition). | `JournalReviewService` |
| **Skor Kesehatan PKL (0–100)** | Gabungan kehadiran, ketepatan waktu, disiplin jurnal, rasio persetujuan, dan ketercapaian CP untuk mendeteksi siswa berisiko sejak dini. | `InternshipHealthService` |
| **Sertifikat ber-QR** | Sertifikat kompetensi PDF dengan QR code ke halaman verifikasi publik. | `CertificateService` |

**4 peran:** Admin (Pokja PKL) · Guru Pembimbing · Mentor Industri · Siswa PKL — masing-masing dengan antarmuka sesuai kebutuhan (siswa: mobile-first dengan *bottom navigation*; admin/guru/mentor: dashboard analitik).

---

## Instalasi Cepat (±5 menit)

**Prasyarat:** PHP ≥ 8.2 (ekstensi `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`), Composer, Node.js ≥ 20, MySQL/MariaDB.

```bash
git clone https://github.com/wibisanabama/vokatia.git
cd vokatia

composer install
cp .env.example .env            # Windows: copy .env.example .env
php artisan key:generate

# Buat database kosong bernama "vokatia" (atau ubah DB_DATABASE di .env), lalu:
php artisan migrate --seed      # data dummy realistis 1 bulan PKL
php artisan storage:link

npm install && npm run build
php artisan serve
```

Buka **http://127.0.0.1:8000** — pada halaman login tersedia tombol **1-Click Demo Quick Login** untuk setiap peran.

> `APP_DEMO=true` (default di `.env.example`) mengaktifkan Quick Login dan Mode Simulasi GPS. **Wajib `false` di produksi.**

### Akun Demo

Semua akun memakai kata sandi **`password`**.

| Peran | Email |
|---|---|
| Admin Pokja PKL | `admin@vokatia.test` |
| Guru Pembimbing | `guru@vokatia.test` |
| Mentor Industri | `mentor@vokatia.test` |
| Siswa PKL (jurusan PPLG) | `siswa@vokatia.test` |

### Data Demo

Seeder membuat data **relatif terhadap hari seeding**, sehingga demo selalu "segar":

- **SMK Negeri 1 Cianjur**, 3 jurusan (**PPLG, TJKT, AKL**) × 8 CP, 6 perusahaan mitra (Cianjur & Bandung), 4 guru, 6 mentor, **24 siswa**.
- Presensi & jurnal **±30 hari** terakhir dengan *persona* siswa: rajin, sering terlambat, jurnal menumpuk, berisiko, dan sering dinas luar.
- Akun siswa demo: jurnal **H-1 dan H-2 sengaja dikosongkan** (untuk mendemokan Anti-Rapel) dan **belum presensi hari ini** (untuk mendemokan geofencing).
- Data dibuat dengan seed acak tetap → hasil identik di setiap instalasi.

---

## Skenario Demo untuk Juri (±5 menit)

1. **Siswa** → *Presensi* → klik **"Di lokasi industri"** (Mode Simulasi GPS) → *Presensi Masuk*. Coba juga **"Di luar radius"**: sistem meminta alasan + selfie (Dinas Luar).
2. **Siswa** → *Jurnal* → *Isi jurnal*: pilih 2 CP dan bagi jam. Perhatikan **countdown Anti-Rapel**; tanggal H-3 ke belakang tertolak.
3. **Mentor** → *Validasi Jurnal* → centang beberapa jurnal → **Setujui terpilih** (bulk-approve).
4. **Siswa** → *Kompetensi*: **Radar Chart** langsung bertambah + Rekomendasi Fokus Belajar.
5. **Guru** → daftar siswa terurut **Skor Kesehatan** (filter *Berisiko*) → detail siswa (heatmap kehadiran + radar).
6. **Admin** → dashboard analitik, peta sebaran, ekspor CSV/PDF, log aktivitas. Unduh **sertifikat** siswa yang sudah dinilai lalu scan QR-nya.

---

## Pemetaan ke 9 Aspek Penilaian

| # | Aspek | Bukti di kode |
|---|---|---|
| 1 | **Logika Code** | Logika bisnis terpisah dari controller di `app/Services/` (12 service), validasi di `app/Http/Requests/`, otorisasi di `app/Policies/`. |
| 2 | **User Interface** | Adaptive layout Tailwind: siswa *mobile-first + bottom navigation* (`layouts/student`), dashboard analitik (`layouts/dashboard`), tabel responsif berbasis *container query*, PWA installable. |
| 3 | **Keamanan** | Autentikasi manual dengan rate limiting & regenerasi session, CSRF di semua form/AJAX, middleware `role:*`, Policy anti-IDOR, security headers, upload tervalidasi. |
| 4 | **Easy Development** | `migrate --seed` + Quick Login 1-klik + README ini + CI GitHub Actions. |
| 5 | **Kreativitas Ide** | Pemetaan kompetensi berbasis jam tervalidasi, Skill-Gap Analyzer, Skor Kesehatan PKL, sertifikat QR. |
| 6 | **Performa** | `Model::preventLazyLoading()` (N+1 langsung error), eager loading, agregasi massal (skor 24 siswa = **3 query**), cache progres CP, test N+1. |
| 7 | **Pengetahuan Dasar Code** | Struktur modular Controller → Request → Policy → Service → Model, Enum bertipe, DTO. |
| 8 | **Penggunaan Database** | JOIN multi-tabel, `GROUP BY`, `SUM`/`COUNT`/`AVG`, subquery, composite index, `unique` constraint, `DB::transaction` + `lockForUpdate`, `upsert`. |
| 9 | **Kerapihan Code** | Laravel Pint (`pint.json`), DocBlock/komentar bahasa Indonesia pada method logika utama. |

### Contoh query analitik (`CompetencyAnalyticsService`)

```sql
-- Progres CP per siswa: LEFT JOIN agar CP yang belum disentuh tetap tampil bernilai 0
SELECT c.id, c.code, c.title, c.target_hours, COALESCE(ah.hours, 0) AS achieved_hours
FROM competencies c
LEFT JOIN (
    SELECT j.internship_id, jc.competency_id, SUM(jc.hours) AS hours
    FROM journal_competency jc
    JOIN journals j ON j.id = jc.journal_id
    WHERE j.status = 'approved' AND j.internship_id = ?
    GROUP BY j.internship_id, jc.competency_id
) ah ON ah.competency_id = c.id
WHERE c.department_id = (SELECT department_id FROM student_profiles WHERE user_id = ?)
ORDER BY c.code;
```

---

## Arsitektur

```
Browser (Blade + Alpine.js + Chart.js + Leaflet)
   → routes/web.php
   → Middleware (auth, role:*, SecurityHeaders)
   → Controller (tipis)
   → Form Request (validasi) → Policy (otorisasi)
   → Service (logika bisnis)  → Model/Enum/DTO → MySQL
```

```
app/
├── Services/      # GeofencingService, AttendanceService, JournalService, JournalReviewService,
│                  # CompetencyAnalyticsService, InternshipHealthService, DashboardAnalyticsService, ...
├── Http/          # Controllers per peran, Form Requests, Middleware
├── Policies/      # Otorisasi tingkat data (anti-IDOR)
├── Enums/         # UserRole, AttendanceStatus, JournalStatus, InternshipStatus (label & warna berbahasa Indonesia)
├── Data/          # DTO: GeofenceResult, HealthScore
└── Models/        # 10 model Eloquent
config/vokatia.php # Aturan bisnis (jendela H+2, bobot skor kesehatan, mode demo)
```

### Skema Database (12 tabel domain)

`users` · `student_profiles` · `departments` · `competencies` · `companies` · `internships` · `attendances` · `journals` · `journal_competency` · `assessments` · `activity_logs` · `notifications`

Index penting: `unique(internship_id, date)` pada presensi & jurnal (fondasi Anti-Rapel), index komposit `(teacher_id|mentor_id|company_id, status)` pada penempatan.

---

## Pengujian & Kualitas Kode

```bash
vendor/bin/pest          # 73 test: geofencing, anti-rapel, bulk-approve, RBAC/IDOR, N+1, ekspor CSV
vendor/bin/pint --test   # cek gaya kode (preset Laravel)
```

Test memakai database MySQL terpisah `vokatia_testing` (buat database kosong dengan nama tersebut sebelum menjalankan test).

---

## Catatan Teknis

- **Peta** memakai Leaflet + tile OpenStreetMap (butuh internet). Font, Chart.js, Alpine, dan Leaflet JS/CSS dibundel lokal.
- **Ekspor Excel** berupa CSV ber-BOM UTF-8 (delimiter `;`) yang di-*stream* — ringan dan langsung terbuka di Excel.
- **Penjadwalan:** presensi Alpa otomatis dijalankan `php artisan attendance:mark-absent` (cron `* * * * * php artisan schedule:run`).
- **Mode Simulasi GPS** hanya muncul bila `APP_DEMO=true`; produksi memakai Geolocation API perangkat.

## Roadmap

Import siswa massal via CSV · notifikasi push/WhatsApp · tanda tangan digital pada sertifikat · integrasi e-Rapor.

## Lisensi

Dibuat untuk Traspac Competition 2027. © Vokatia.

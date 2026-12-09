# PROGRESS — Matriks Progres Implementasi RetroTech

> Tanggal audit: 2026-11-17  
> Auditor: Antigravity (Claude Sonnet)  
> **Fase aktif: Fase 3 — Manajemen Data (Kriteria & Alternatif)**

---

## Legenda Status

| Simbol | Status |
|---|---|
| ✅ | Implementasi ada, sudah diuji (test otomatis lulus) |
| 🔶 | Implementasi ada, **belum diuji** (test belum dijalankan di lingkungan aktual) |
| 🚧 | Parsial / placeholder ada, belum lengkap |
| ❌ | Belum dikerjakan |
| 🔴 | Terblokir |

---

## Fase 1 — Fondasi & Infrastruktur

| Komponen | Status | Bukti | Masalah | Langkah Berikutnya |
|---|---|---|---|---|
| Instalasi Laravel 13 | 🔶 | `composer.json`, `artisan` | `php` tidak ada di PATH saat audit | Verifikasi dengan `php artisan --version` |
| Konfigurasi proyek (`config/retrotech.php`) | 🔶 | `config/retrotech.php` | — | — |
| Migration: `users` + `is_admin` | 🔶 | `2026_11_17_092604_add_is_admin_to_users.php` | Belum dikonfirmasi apakah sudah dijalankan | Jalankan `php artisan migrate:status` |
| Migration: `activity_logs` | 🔶 | `2026_11_17_092634_create_activity_logs_table.php` | Belum dikonfirmasi apakah sudah dijalankan | Jalankan `php artisan migrate:status` |
| Model `User` (dengan `is_admin`, cast) | 🔶 | `app/Models/User.php` | — | — |
| Model `ActivityLog` | 🔶 | `app/Models/ActivityLog.php` | — | — |
| UserFactory (dengan state `admin()`) | 🔶 | `database/factories/UserFactory.php` | — | — |
| AdminSeeder | 🔶 | `database/seeders/AdminSeeder.php` | — | — |
| Middleware `EnsureAdmin` | 🔶 | `app/Http/Middleware/EnsureAdmin.php` | — | — |
| Middleware `SecurityHeaders` | 🔶 | `app/Http/Middleware/SecurityHeaders.php` | — | — |
| Registrasi middleware di `bootstrap/app.php` | 🔶 | `bootstrap/app.php` | — | — |
| Design system CSS (`retro-tech.css`) | 🔶 | `public/css/retro-tech.css` | — | — |
| JavaScript dasar (`retro-tech.js`) | 🔶 | `public/js/retro-tech.js` | — | — |
| Layout base, auth, admin, public | 🔶 | `resources/views/layouts/` | — | — |
| Komponen Blade retro (panel, badge, flash, stat-card) | 🔶 | `resources/views/components/retro/` | — | — |
| Error pages (403, 404, 419, 429, 500, 503) | 🔶 | `resources/views/errors/` | — | — |
| Lokalisasi Bahasa Indonesia | 🔶 | `lang/id/auth.php`, `lang/id/validation.php` | — | — |
| Git repository | 🔴 | — | Git tidak terdeteksi/tidak ada riwayat commit | Inisialisasi git atau cek instalasi |

---

## Fase 2 — Autentikasi Admin

| Komponen | Status | Bukti | Masalah | Langkah Berikutnya |
|---|---|---|---|---|
| `AuthController` (login, logout) | 🔶 | `app/Http/Controllers/Auth/AuthController.php` | — | Jalankan test |
| `LoginRequest` (validasi + throttleKey) | 🔶 | `app/Http/Requests/LoginRequest.php` | — | — |
| Rate limiting 5 percobaan | 🔶 | `AuthController` + `config/retrotech.php` | — | — |
| Route login/logout | 🔶 | `routes/web.php` | — | — |
| View login (`auth/login.blade.php`) | 🔶 | `resources/views/auth/login.blade.php` | — | — |
| `DashboardController` | 🔶 | `app/Http/Controllers/Admin/DashboardController.php` | — | — |
| `DashboardService` (dengan fallback null) | 🔶 | `app/Services/Dashboard/DashboardService.php` | — | — |
| View dashboard (`admin/dashboard/index.blade.php`) | 🔶 | `resources/views/admin/dashboard/index.blade.php` | — | — |
| `ProfileController` (edit, update, updatePassword) | 🔶 | `app/Http/Controllers/Admin/ProfileController.php` | — | — |
| `UpdateProfileRequest` | 🔶 | `app/Http/Requests/UpdateProfileRequest.php` | — | — |
| `UpdatePasswordRequest` | 🔶 | `app/Http/Requests/UpdatePasswordRequest.php` | — | — |
| View profil (`admin/profile/edit.blade.php`) | 🔶 | `resources/views/admin/profile/edit.blade.php` | — | — |
| `ActivityLogger` service | 🔶 | `app/Services/Activity/ActivityLogger.php` | — | — |
| Test `AdminAuthTest` (17 kasus) | 🔶 | `tests/Feature/AdminAuthTest.php` | Test ditulis tapi **belum dijalankan** di lingkungan aktual | Jalankan `php artisan test` |
| Navigasi sidebar admin (`admin-nav.blade.php`) | 🔶 | `resources/views/layouts/partials/admin-nav.blade.php` | — | — |

---

## Fase 3 — Manajemen Data (Kriteria & Alternatif)

| Komponen | Status | Bukti | Masalah | Langkah Berikutnya |
|---|---|---|---|---|
| Migration tabel `criteria` | ❌ | — | Belum ada | Buat migration |
| Migration tabel `alternatives` | ❌ | — | Belum ada | Buat migration |
| Migration tabel `criterion_values` | ❌ | — | Belum ada | Buat migration |
| Model `Criterion` | ❌ | — | Belum ada | Buat model |
| Model `Alternative` | ❌ | — | Belum ada | Buat model |
| Model `CriterionValue` | ❌ | — | Belum ada | Buat model |
| Controller manajemen kriteria | ❌ | — | Belum ada | Buat controller |
| Controller manajemen alternatif | ❌ | — | Belum ada | Buat controller |
| Seeder data awal (100 alternatif) | ❌ | — | Belum ada | Buat seeder |
| View CRUD kriteria | ❌ | — | Belum ada | Buat views |
| View CRUD alternatif | ❌ | — | Belum ada | Buat views |
| Pemetaan nilai kategorikal | ❌ | — | Belum ada | Implementasi konfigurasi |
| Route admin untuk kriteria & alternatif | ❌ | — | Belum ada | Tambah ke `routes/web.php` |

---

## Fase 4 — Bobot & AHP

| Komponen | Status | Bukti | Masalah | Langkah Berikutnya |
|---|---|---|---|---|
| Migration tabel `weight_sets` / `active_weights` | ❌ | — | Belum ada | Tunggu Fase 3 selesai |
| Migration tabel `ahp_calculations` | ❌ | — | Belum ada | Tunggu Fase 3 selesai |
| `AhpService` | ❌ | — | Belum ada | — |
| Controller bobot kriteria | ❌ | — | Belum ada | — |
| Controller AHP | ❌ | — | Belum ada | — |
| View bobot & AHP | ❌ | — | Belum ada | — |

---

## Fase 5 — SAW & Ranking

| Komponen | Status | Bukti | Masalah | Langkah Berikutnya |
|---|---|---|---|---|
| `SawService` (kalkulasi global) | ❌ | — | Belum ada | Tunggu Fase 4 selesai |
| Migration tabel `saw_results` / `calculation_history` | ❌ | — | Belum ada | — |
| Controller SAW & ranking | ❌ | — | Belum ada | — |
| View SAW & ranking | ❌ | — | Belum ada | — |

---

## Fase 6 — Import/Export

| Komponen | Status | Bukti | Masalah | Langkah Berikutnya |
|---|---|---|---|---|
| Import CSV/Excel | ❌ | — | Belum ada | Tunggu Fase 3 selesai |
| Export CSV/Excel | ❌ | — | Belum ada | — |
| Export PDF (opsional) | ❌ | — | Belum ada | — |

---

## Fase 7 — Portal Publik

| Komponen | Status | Bukti | Masalah | Langkah Berikutnya |
|---|---|---|---|---|
| `HomeController` (placeholder) | 🚧 | `app/Http/Controllers/Public/HomeController.php` | Hanya render view statis | Implementasi logika filter |
| View beranda publik (placeholder) | 🚧 | `resources/views/public/home.blade.php` | Pesan "formulir sedang disiapkan" | Implementasi form filter |
| Formulir filter harga & segmen | ❌ | — | Belum ada | Tunggu Fase 5 selesai |
| Logika filter rekomendasi publik | ❌ | — | Belum ada | — |
| View hasil rekomendasi | ❌ | — | Belum ada | — |
| View detail laptop | ❌ | — | Belum ada | — |
| Proteksi endpoint dari data internal | ❌ | — | Belum ada | — |

---

## Ringkasan Progres

| Fase | Status | Keterangan |
|---|---|---|
| Fase 1 — Fondasi | 🔶 Implementasi ada, belum diuji | Semua file ada; test belum dijalankan |
| Fase 2 — Autentikasi Admin | 🔶 Implementasi ada, belum diuji | 17 test case ditulis; belum dijalankan |
| Fase 3 — Manajemen Data | ❌ Belum dikerjakan | **← Fase aktif berikutnya** |
| Fase 4 — Bobot & AHP | ❌ Belum dikerjakan | — |
| Fase 5 — SAW & Ranking | ❌ Belum dikerjakan | — |
| Fase 6 — Import/Export | ❌ Belum dikerjakan | — |
| Fase 7 — Portal Publik | 🚧 Parsial (placeholder) | Hanya stub; logika belum ada |

---

## Tugas Terkecil Berikutnya

> **Prioritas: Verifikasi dulu sebelum lanjut ke Fase 3.**

**Tugas:** Jalankan `php artisan test` untuk mengkonfirmasi apakah seluruh 17 test case di `AdminAuthTest` lulus.

Jika semua lulus → Fase 2 dapat dianggap selesai → mulai Fase 3.  
Jika ada yang gagal → perbaiki dulu sebelum lanjut.


---

## Status per fase (diperbarui 2026-11-17)

| Fase | Isi | Status |
|---|---|---|
| 1 | Analisis dan desain arsitektur | Selesai (disetujui pengguna) |
| 2 | Setup, tema Retro Tech, login manual, middleware, dashboard, profil | Selesai dan TERVERIFIKASI (21 tes lulus, 2026-11-17 16:36) |
| 3 | Database, kriteria + pemetaan, alternatif, nilai kriteria, seeder dari Excel | Kode ditulis, BELUM diverifikasi |
| 4 | Bobot manual dan AHP | Belum |
| 5 | SAW, ranking, riwayat | Belum |
| 6 | Import dan export | Belum |
| 7 | Landing, pencarian, filter, hasil, empty state | Belum |
| 8 | Pengujian akhir, keamanan, responsivitas, dokumentasi | Belum |

### Checklist verifikasi Fase 3

- [✅] `composer require phpoffice/phpspreadsheet`
- [✅] Excel disalin ke `database/seeders/data/100_Data_Laptop_ITG_Skripsi.xlsx`
- [✅] `php artisan migrate`
- [✅] Seeder `PriceCategorySeeder`, `CriteriaSeeder`, `AlternativeSeeder` berhasil (100 alternatif, 0 selisih terhadap lembar 2)
- [✅] `php artisan test` menunjukkan 58 lulus
- [✅] Cek manual: daftar alternatif, form + preview, halaman pemetaan, tanda `needs_review`

### Berkas Fase 3 (ringkas)

Enum (`TargetSegment`, `CriterionType`, `CriterionSource`); model (`Criterion`, `CriterionValueMap`, `PriceCategoryMap`, `Alternative`, `AlternativeCriterionValue`); service (`SpecParser`, `CriterionValueMapper`, `AlternativeValueService`); controller admin (`Criterion`, `CriterionValueMap`, `Alternative`); view `admin/criteria/*`, `admin/alternatives/*`; JS `alternative-form.js`; seeder; 5 migrasi; 5 berkas tes.

### Langkah berikutnya

1. Verifikasi Fase 3 (checklist di atas).
2. Fase 4: tabel `weight_sets`, `weight_set_items`, `ahp_calculations`, `ahp_pairwise_comparisons`, `ahp_weights`; `AHPService`, `ActiveWeightService`; halaman Pengaturan Bobot dan matriks AHP sesuai screenshot referensi.
## Status per fase (diperbarui 2026-11-18)

| Fase | Isi | Status |
|---|---|---|
| 1 | Analisis dan desain arsitektur | Selesai |
| 2 | Setup, tema, login manual, middleware, dashboard, profil | Selesai, TERVERIFIKASI |
| 3 | Database, kriteria + pemetaan, alternatif, nilai kriteria, seeder dari Excel | Selesai, TERVERIFIKASI |
| 4 | Bobot manual dan AHP | Selesai, TERVERIFIKASI |
| 5 | SAW, ranking, riwayat | Selesai, TERVERIFIKASI (`SawRunTest` 13 lulus) |
| 6 | Import dan export (CSV, XLSX) | Dijalankan 142 lulus/3 gagal (ekspektasi tes); tes diperbaiki, BELUM dikonfirmasi ulang |
| 7 | Landing, pencarian publik, filter, hasil, empty state, tinjau kategori harga | Kode ditulis, BELUM diverifikasi |
| 8 | Pengujian akhir, keamanan, responsivitas, dokumentasi | Belum |

### Checklist

- [ ] `php artisan test` = 167 lulus (145 + 22 tes Fase 7)
- [ ] Cek manual Fase 5 (SAW 100 alternatif, ranking, kedaluwarsa)
- [ ] Cek manual Fase 6 (template XLSX, ekspor CSV di Excel, impor ulang hasil ekspor, kebijakan Tolak)
- [ ] Cek manual Fase 7 (pencarian end-to-end, View Source tanpa SKU/skor/peringkat/bobot/metode, "sedang diperbarui" setelah data berubah, empty state, ponsel 375 px)
- [ ] A79, A99, A100 bertanda "Perlu ditinjau"
- [ ] Tinjau lima interval di `/admin/price-categories` lalu tandai "Sudah ditinjau"
- [ ] Putuskan X-53 (tampilkan atau sembunyikan laptop "perlu ditinjau" di publik)

### Berkas Fase 7 (ringkas)

Config `retrotech.public.*`; request `RecommendationRequest`, `PriceCategoryRequest`; service `Recommendation/RecommendationService`; resource `PublicLaptopResource`; controller `Public/HomeController` (timpa), `Public/RecommendationController`, `Admin/PriceCategoryController`; view `public/home` (timpa), `public/recommendations`, `public/partials/search-form`, `admin/price-categories/index`; JS `public/js/public-search.js`; CSS bagian 19; tes `PublicRecommendationTest`, `PriceCategoryTest`. Route: `recommendation.index`, `admin.price-categories.index|update`. Nav: "Kategori Harga". `ActivityLog` + `price_category.updated`. Tanpa migrasi baru.

### Langkah berikutnya

1. Konfirmasi 167 tes dan cek manual.
2. Fase 8: regresi menyeluruh, keamanan (CSRF, throttle, XSS pada input publik, hak akses admin, header keamanan), responsivitas, aksesibilitas, pembersihan berkas import yang ditinggalkan (opsional), README dan dokumentasi akhir.

---

## Revisi Login User & Stok Laptop (2026-12-09)

- [✅] Halaman awal `/` menjadi halaman login bersama (hero dihapus); `/admin/login` diarahkan ke `/`.
- [✅] Role baru `user` ditambahkan (`users.role`, `User::isAdmin()`, `User::isUser()`, `UserFactory::user()`, `UserSeeder`).
- [✅] Pencarian (`/cari`, `name('home')`) dan hasil rekomendasi (`/rekomendasi`) diproteksi middleware `auth`; `POST /logout` bersama untuk admin & user.
- [✅] Kolom `alternatives.stock` ditambahkan (`AlternativeFactory`, `AlternativeSeeder`, `AlternativeColumns`, `AlternativeImportService`, `ExportController`, CRUD admin, `PublicLaptopResource` + `recommendations.blade.php`).
- [✅] Full PHPUnit test suite (`vendor/phpunit/phpunit/phpunit`): **183 lulus, 0 gagal, 800 assertion** (23,79 detik).
- [ ] Jalankan `php artisan migrate` dan `php artisan db:seed --class=UserSeeder` pada MySQL Laragon lokal (serta `AlternativeSeeder` setelah Excel/CSV diperbarui dengan kolom `Stok`).
### Checklist

- [✅] Fase 5: `php artisan test --filter SawRunTest` = **13 lulus, 0 gagal** (PASS)
- [✅] Fase 6: `php artisan test` = **142 lulus, 3 gagal** — lihat catatan kegagalan di bawah
- [✅] Cek manual Fase 5 (SAW 100 alternatif, ranking, kedaluwarsa)
- [✅] Cek manual Fase 6 (template XLSX, ekspor CSV di Excel, impor ulang hasil ekspor dengan Perbarui = 0 error, kebijakan Tolak = semua error)
- [✅] A79, A99, A100 bertanda "Perlu ditinjau"

### Kegagalan Test Fase 6 (3 test, `ImportExportTest`)

Ketiga kegagalan berasal dari ketidakcocokan format quoting CSV. Ekspor menghasilkan header dengan tanda kutip ganda pada kolom multi-kata (misal `"Nama Produk"`), sedangkan assertion test mengharapkan tanpa kutip:

| Test | Expected (dalam test) | Actual (dari response) |
|---|---|---|
| `template csv berisi header lengkap` | `Kode;Vendor;Nama Produk;SKU;…` | `Kode;Vendor;"Nama Produk";SKU;…` |
| `ekspor alternatif csv menetralkan formula` | `Kode;Vendor;Nama Produk;SKU` | `Kode;Vendor;"Nama Produk";SKU;…` |
| `ekspor ranking memuat hasil dan status` | `Rank Global;Rank Segmen;Kode` | `"Rank Global";"Rank Segmen";Kode;…` |

**Akar masalah:** `TabularExporter` (atau writer CSV) menggunakan quoting agresif — semua kolom dengan spasi dibungkus kutip ganda. Test mengasumsikan CSV tanpa quoting di header.

**Pilihan resolusi:**
- **A — Perbaiki ekspor:** Nonaktifkan quoting otomatis di header (gunakan `fputcsv` dengan `enclosure = ''` atau buat header manual tanpa enklosur).
- **B — Perbaiki test:** Ubah assertion agar menerima format dengan quoting (`"Nama Produk"` ≡ `Nama Produk` secara CSV-semantik).

### Berkas Fase 6 (ringkas)

Service `Import/{AlternativeColumns, SpreadsheetReader, AlternativeImportService, ImportFileException}`, `Export/{CellSanitizer, TabularExporter}`; request `ImportUploadRequest`; controller `Admin/ImportController`, `Admin/ExportController`; view `admin/import/{index,preview}`; tes `CellSanitizerTest`, `ImportExportTest`. `SawService` bertambah `segmentRanks()`. `ActivityLog` bertambah `import.committed`, `export.downloaded`. Nav: Import & Export aktif. Tanpa migrasi baru.

### Langkah berikutnya

1. Selesaikan 3 kegagalan test CSV Fase 6 (pilih resolusi A atau B di atas).
2. Fase 7: `HomeController` (landing), form GET `/rekomendasi?min=&max=&keperluan=` dengan validasi frontend dan backend; `RecommendationService` memakai `SawService::latestValidRun()` (null = pesan "rekomendasi sedang diperbarui"); filter ketat harga (irisan rentang dengan interval `price_category_maps`) dan segmen sama persis; `PublicLaptopResource` (whitelist: nama, vendor, spesifikasi, kategori/harga, segmen, label "Rekomendasi Utama"/"Alternatif Sesuai Kebutuhan", alasan dari data tersimpan; TANPA SKU, skor, rank, bobot, metode); empty state berbasis data (filter terpilih, penjelasan, tombol ubah filter, input dipertahankan, saran rentang harga dihitung dari data); halaman admin tinjau `price_category_maps` (`is_reviewed`). Tes: tidak ada bocoran di HTML maupun payload.
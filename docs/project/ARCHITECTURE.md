# ARCHITECTURE — Arsitektur Aktual RetroTech

> Tanggal audit: 2026-11-17  
> Hanya mendokumentasikan apa yang **benar-benar ada** di repository.  
> Rancangan yang belum diimplementasikan diberi label *[Rancangan]*.

---

## 1. Stack Teknologi

| Layer | Teknologi | Versi |
|---|---|---|
| Framework | Laravel | 13.x (`^13.17`) |
| Bahasa | PHP | `^8.3` |
| Database (produksi) | MySQL/MariaDB | Tidak dikonfirmasi (Laragon) |
| Database (testing) | SQLite | In-memory |
| Frontend CSS | Bootstrap | 5.3.3 (CDN) |
| Ikon | Bootstrap Icons | 1.11.3 (CDN) |
| Font | JetBrains Mono, Space Grotesk | Google Fonts (CDN) |
| JavaScript | Vanilla JS | — |
| Testing | PHPUnit | 12.x |

**Dependency Composer (produksi):**
- `laravel/framework ^13.17`
- `laravel/tinker ^3.0`

**Dependency Composer (dev):**
- `fakerphp/faker ^1.23`
- `laravel/pail ^1.2.5`
- `laravel/pao ^1.0.6`
- `laravel/pint ^1.27`
- `mockery/mockery ^1.6`
- `nunomaduro/collision ^8.6`
- `phpunit/phpunit ^12.5.12`

---

## 2. Struktur Direktori Aktual

```
spklaptop/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Controller.php                  # Base controller
│   │   │   ├── Admin/
│   │   │   │   ├── DashboardController.php
│   │   │   │   └── ProfileController.php
│   │   │   ├── Auth/
│   │   │   │   └── AuthController.php
│   │   │   └── Public/
│   │   │       └── HomeController.php          # Stub — hanya render view
│   │   ├── Middleware/
│   │   │   ├── EnsureAdmin.php
│   │   │   └── SecurityHeaders.php
│   │   └── Requests/
│   │       ├── LoginRequest.php
│   │       ├── UpdatePasswordRequest.php
│   │       └── UpdateProfileRequest.php
│   ├── Models/
│   │   ├── ActivityLog.php
│   │   └── User.php
│   ├── Providers/
│   │   └── AppServiceProvider.php
│   └── Services/
│       ├── Activity/
│       │   └── ActivityLogger.php
│       └── Dashboard/
│           └── DashboardService.php
├── bootstrap/
│   └── app.php                                 # Registrasi middleware, routing
├── config/
│   ├── retrotech.php                           # Konfigurasi khusus proyek
│   └── [config Laravel standar lainnya]
├── database/
│   ├── factories/
│   │   └── UserFactory.php                     # State admin() tersedia
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   ├── 2026_11_17_092604_add_is_admin_to_users.php
│   │   └── 2026_11_17_092634_create_activity_logs_table.php
│   └── seeders/
│       ├── AdminSeeder.php
│       └── DatabaseSeeder.php
├── docs/
│   └── project/
│       ├── ARCHITECTURE.md                     # (file ini)
│       ├── DECISIONS.md
│       ├── PROGRESS.md
│       ├── PROJECT_BRIEF.md
│       └── TESTING.md
├── lang/
│   └── id/
│       ├── auth.php
│       └── validation.php
├── public/
│   ├── css/
│   │   └── retro-tech.css                      # Design system (267 baris)
│   └── js/
│       └── retro-tech.js                       # Vanilla JS (59 baris)
├── resources/
│   └── views/
│       ├── admin/
│       │   ├── dashboard/
│       │   │   └── index.blade.php
│       │   └── profile/
│       │       └── edit.blade.php
│       ├── auth/
│       │   └── login.blade.php
│       ├── components/
│       │   └── retro/
│       │       ├── badge.blade.php
│       │       ├── flash.blade.php
│       │       ├── panel.blade.php
│       │       └── stat-card.blade.php
│       ├── errors/
│       │   ├── layout.blade.php
│       │   ├── 403.blade.php
│       │   ├── 404.blade.php
│       │   ├── 419.blade.php
│       │   ├── 429.blade.php
│       │   ├── 500.blade.php
│       │   └── 503.blade.php
│       ├── layouts/
│       │   ├── base.blade.php                  # HTML shell + CDN assets
│       │   ├── auth.blade.php
│       │   ├── admin.blade.php                 # Sidebar + topbar
│       │   ├── public.blade.php                # Nav publik + footer
│       │   └── partials/
│       │       └── admin-nav.blade.php         # Sidebar dengan nav groups
│       ├── public/
│       │   └── home.blade.php                  # Stub — placeholder form
│       └── welcome.blade.php
├── routes/
│   ├── console.php
│   └── web.php
└── tests/
    ├── Feature/
    │   ├── AdminAuthTest.php                   # 17 test case autentikasi
    │   └── ExampleTest.php
    └── Unit/
        └── ExampleTest.php
```

---

## 3. Arsitektur MVC

### Pola yang Digunakan

```
Request → Middleware → Route → FormRequest (validasi) → Controller → Service → Model → Response
```

### Request Lifecycle (Admin)

```
Browser → routes/web.php
       → middleware('admin') = EnsureAdmin
       → middleware('web') ⊃ SecurityHeaders (semua route)
       → Controller::method()
       → Service (Activity/Dashboard)
       → Model (Eloquent)
       → View (Blade)
       → Response
```

---

## 4. Database Schema Aktual

### Tabel yang Ada (dari migration)

**`users`** (Laravel default + kolom tambahan)
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | — |
| name | varchar(255) | — |
| email | varchar(255) unique | — |
| email_verified_at | timestamp nullable | — |
| password | varchar(255) | Disimpan ter-hash (cast: hashed) |
| is_admin | boolean default false | **Tidak** mass-assignable; diindeks |
| remember_token | varchar(100) nullable | — |
| created_at / updated_at | timestamp | — |

**`activity_logs`**
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | — |
| user_id | bigint FK nullable | → users.id; nullOnDelete |
| action | varchar(64) | Diindeks; contoh: `login.success` |
| description | varchar nullable | — |
| meta | json nullable | Data tambahan |
| ip_address | varchar(45) nullable | — |
| created_at / updated_at | timestamp | — |

**`cache`**, **`cache_locks`**, **`jobs`**, **`job_batches`**, **`failed_jobs`** — migrasi default Laravel.

### Tabel yang Belum Ada *[Rancangan]*

- `criteria` — Fase 3
- `alternatives` — Fase 3
- `criterion_values` — Fase 3
- `weight_sets` / `active_weights` — Fase 4
- `ahp_calculations` — Fase 4
- `saw_results` / `calculation_history` — Fase 5

---

## 5. Alur Autentikasi

```mermaid
flowchart TD
    A["GET /admin/login"] --> B{Sudah login?}
    B -->|Ya, admin| C["Redirect → /admin"]
    B -->|Tidak| D["Tampilkan form login"]
    D --> E["POST /admin/login (throttle:20,1)"]
    E --> F["LoginRequest: validasi email+password"]
    F --> G["RateLimiter: cek 5 percobaan"]
    G -->|Terblokir| H["ValidationException 429"]
    G -->|OK| I["Auth::attempt()"]
    I -->|Gagal| J["RateLimiter::hit; catat login.failed"]
    I -->|Berhasil| K{is_admin?}
    K -->|Tidak| L["Auth::logout; catat login.failed diam-diam"]
    K -->|Ya| M["RateLimiter::clear; session regenerate"]
    M --> N["Catat login.success"]
    N --> O["Redirect → /admin"]
```

---

## 6. Routing Aktual

| Method | URI | Name | Middleware | Controller |
|---|---|---|---|---|
| GET | `/` | `home` | — | `Public\HomeController@index` |
| GET | `/admin/login` | `login` | `guest` | `Auth\AuthController@showLogin` |
| POST | `/admin/login` | `login.attempt` | `guest`, `throttle:20,1` | `Auth\AuthController@login` |
| POST | `/admin/logout` | `logout` | `admin` | `Auth\AuthController@logout` |
| GET | `/admin` | `admin.dashboard` | `admin` | `Admin\DashboardController@index` |
| GET | `/admin/profil` | `admin.profile.edit` | `admin` | `Admin\ProfileController@edit` |
| PUT | `/admin/profil` | `admin.profile.update` | `admin` | `Admin\ProfileController@update` |
| PUT | `/admin/profil/kata-sandi` | `admin.profile.password` | `admin` | `Admin\ProfileController@updatePassword` |

**Route yang belum ada** (akan ditambahkan per fase):
- Kriteria, Alternatif (Fase 3)
- Bobot, AHP (Fase 4)
- SAW, Ranking (Fase 5)
- Import/Export (Fase 6)
- Filter & rekomendasi publik (Fase 7)

---

## 7. Service Layer Aktual

### `ActivityLogger` (static)
- Mencatat aksi admin ke tabel `activity_logs`.
- Kegagalan pencatatan tidak menggagalkan aksi utama.
- Digunakan di: `AuthController`, `ProfileController`.
- Action yang terdefinisi: `login.success`, `login.failed`, `login.locked`, `logout`, `profile.updated`, `password.changed`.

### `DashboardService`
- Menyediakan ringkasan data untuk dashboard.
- Menggunakan `Schema::hasTable()` sebelum query → aman meski tabel belum ada.
- Mengembalikan `null` jika tabel tidak ada (dashboard menampilkan "belum tersedia").

### Service yang Belum Ada *[Rancangan]*
- `AhpService` — Fase 4
- `SawService` — Fase 5

---

## 8. Design System

Semua gaya ada di `public/css/retro-tech.css`. Tema: **Retro/Vintage Computer**.

**Token warna:**
- `--rt-cream: #F4EBD0` — latar utama
- `--rt-paper: #FFF8E7` — latar panel/komponen
- `--rt-orange: #E07A3F` — aksen/CTA
- `--rt-teal: #3D7A78` — header panel, navigasi
- `--rt-brown: #2D2926` — teks utama, border

**Komponen Blade:**
- `<x-retro.panel>` — jendela/kotak dengan header
- `<x-retro.badge>` — badge warna berdasarkan `tone`
- `<x-retro.flash>` — pesan flash session
- `<x-retro.stat-card>` — kartu statistik dashboard

---

## 9. Proteksi Data Publik *[Rancangan]*

> Belum diimplementasikan. Akan diterapkan saat Fase 7.

- Endpoint publik **tidak boleh** mengembalikan bobot, matriks, CR, atau skor per kriteria.
- Filter harga dan segmen **tidak boleh** dilonggarkan di backend.
- Implementasi melalui Response object atau dedicated Public Service yang memfilter data sebelum dikembalikan ke view.


---

## Struktur tambahan Fase 3 (2026-11-17)

```
app/Enums/            TargetSegment, CriterionType, CriterionSource
app/Models/           Criterion, CriterionValueMap, PriceCategoryMap, Alternative, AlternativeCriterionValue
app/Services/
  Alternatives/SpecParser.php              teks "16 GB"/"1 TB" -> angka GB
  Criteria/CriterionValueMapper.php        atribut -> skor via tabel pemetaan (exact | min)
  Criteria/AlternativeValueService.php     simpan/sinkron nilai kriteria (auto vs manual)
app/Http/Controllers/Admin/ CriterionController, CriterionValueMapController, AlternativeController
app/Http/Requests/   CriterionRequest, CriterionValueMapRequest, AlternativeRequest
resources/views/admin/criteria/      index, form, maps
resources/views/admin/alternatives/  index, form, show
resources/views/components/retro/    + field, select, sort-th
public/js/alternative-form.js        preview nilai kriteria (fetch ke endpoint admin)
database/seeders/    PriceCategorySeeder, CriteriaSeeder, AlternativeSeeder (+ data/*.xlsx)
```

### Tabel baru

`criteria`, `criterion_value_maps` (match_type exact|min), `price_category_maps` (interval [min, max)), `alternatives` (FK `price_category` -> `price_category_maps.category`), `alternative_criteria_values` (unik alternative_id + criterion_id; `source` auto|manual; `value` null = belum lengkap).

### Alur nilai kriteria

Simpan alternatif -> `AlternativeValueService::sync()` -> `CriterionValueMapper::score()` per kriteria aktif -> `alternative_criteria_values`. Ubah pemetaan atau sumber kriteria -> `syncCriterion()` menghitung ulang semua alternatif. Override manual tidak ditimpa.

### Route admin Fase 3

`admin.criteria.*` (resource tanpa show, + `toggle`), `admin.criteria.maps.*`, `admin.alternatives.*` (resource, + `preview`).


---

## Struktur tambahan Fase 3 (2026-11-17)

```
app/Enums/            TargetSegment, CriterionType, CriterionSource
app/Models/           Criterion, CriterionValueMap, PriceCategoryMap, Alternative, AlternativeCriterionValue
app/Services/
  Alternatives/SpecParser.php              teks "16 GB"/"1 TB" -> angka GB
  Criteria/CriterionValueMapper.php        atribut -> skor via tabel pemetaan (exact | min)
  Criteria/AlternativeValueService.php     simpan/sinkron nilai kriteria (auto vs manual)
app/Http/Controllers/Admin/ CriterionController, CriterionValueMapController, AlternativeController
app/Http/Requests/   CriterionRequest, CriterionValueMapRequest, AlternativeRequest
resources/views/admin/criteria/      index, form, maps
resources/views/admin/alternatives/  index, form, show
resources/views/components/retro/    + field, select, sort-th
public/js/alternative-form.js        preview nilai kriteria (fetch ke endpoint admin)
database/seeders/    PriceCategorySeeder, CriteriaSeeder, AlternativeSeeder (+ data/*.xlsx)
```

### Tabel baru

`criteria`, `criterion_value_maps` (match_type exact|min), `price_category_maps` (interval [min, max)), `alternatives` (FK `price_category` -> `price_category_maps.category`), `alternative_criteria_values` (unik alternative_id + criterion_id; `source` auto|manual; `value` null = belum lengkap).

### Alur nilai kriteria

Simpan alternatif -> `AlternativeValueService::sync()` -> `CriterionValueMapper::score()` per kriteria aktif -> `alternative_criteria_values`. Ubah pemetaan atau sumber kriteria -> `syncCriterion()` menghitung ulang semua alternatif. Override manual tidak ditimpa.

### Route admin Fase 3

`admin.criteria.*` (resource tanpa show, + `toggle`), `admin.criteria.maps.*`, `admin.alternatives.*` (resource, + `preview`).


---

## Struktur tambahan Fase 6 (2026-11-18)

```
app/Services/Import/
  AlternativeColumns.php         definisi kolom, alias header, label template
  SpreadsheetReader.php          CSV/XLSX -> rekaman [field => teks]; deteksi header & pemisah; batas baris
  AlternativeImportService.php   analyze() (pratinjau, tanpa menyimpan) dan commit() (transaksi + sinkron nilai kriteria)
  ImportFileException.php
app/Services/Export/
  TabularExporter.php            unduhan CSV (; + BOM) / XLSX (tipe sel eksplisit, lembar Petunjuk opsional)
  CellSanitizer.php              netralisasi formula (ekspor), pembersihan awalan (impor)
app/Http/Controllers/Admin/  ImportController, ExportController
app/Http/Requests/           ImportUploadRequest
resources/views/admin/import/{index,preview}.blade.php
```

### Alur import

Unggah (`ImportUploadRequest`: csv/txt/xlsx, maks 2 MB) -> simpan di disk `local` `imports/{uuid}` -> `analyze()` (gagal = berkas dihapus, galat pada form) -> state di session `import` -> halaman pratinjau menganalisis ulang berkas -> konfirmasi memanggil `commit()` yang menganalisis ulang lalu menyimpan dalam satu transaksi dan memanggil `AlternativeValueService::sync()` per alternatif -> berkas dan session dibersihkan.

### Route admin Fase 6

`admin.import.index|upload|preview|confirm|cancel|template`, `admin.export.alternatives|ranking` (format `csv|xlsx`).


---

## Struktur tambahan Fase 7 (2026-11-18)

```
app/Services/Recommendation/RecommendationService.php   search(), matchingCategories(), describePrice(), rangeLabel()
app/Http/Resources/PublicLaptopResource.php             daftar putih data publik
app/Http/Requests/RecommendationRequest.php             validasi GET + parsePrice()
app/Http/Requests/PriceCategoryRequest.php              validasi interval (tanpa tumpang tindih)
app/Http/Controllers/Public/{HomeController, RecommendationController}.php
app/Http/Controllers/Admin/PriceCategoryController.php
resources/views/public/{home, recommendations}.blade.php
resources/views/public/partials/search-form.blade.php
resources/views/admin/price-categories/index.blade.php
public/js/public-search.js
```

### Alur pencarian publik

`GET /rekomendasi` -> `RecommendationRequest` (gagal: redirect `/#cari` dengan input) -> `RecommendationService::search()`:
1. `SawService::latestValidRun()`; null = `available=false` ("sedang diperbarui").
2. Ambil `saw_results` run itu untuk segmen terpilih (alternatif masih ada dan aktif; opsional tanpa `needs_review`).
3. Bila ada filter harga: pertahankan hasil yang `price_category`-nya termasuk `matchingCategories()` (irisan dengan interval).
4. Urutkan skor menurun lalu kode natural; ambil `max_results`; label Utama (skor tertinggi) / Alternatif; alasan dari `saw_result_details`.
5. Bentuk tiap item lewat `PublicLaptopResource::toArray()`; hasil kosong menambah `suggestions` dari data.

Tampilan hanya menerima array daftar putih; model Eloquent, skor, dan peringkat tidak pernah masuk view publik.

### Route Fase 7

Terautentikasi (`auth`): `home` (`GET /cari`), `recommendation.index` (`GET /rekomendasi`, throttle 60/menit), `logout` (`POST /logout`). Tamu (`guest`): `login` (`GET /`), `login.attempt` (`POST /login`). Admin: `admin.price-categories.index|update`.

---

## Pembaruan Revisi (2026-12-09)

- `users`: ditambah kolom `role` (`admin` | `user`, default `user`, non-mass-assignable) via `2026_12_09_000001_add_role_to_users_table.php`; helper `User::isAdmin()` dan `User::isUser()`; `UserSeeder` membuat akun default `user`.
- `alternatives`: ditambah kolom `stock` (`unsignedInteger`, default `0`) via `2026_12_09_000002_add_stock_to_alternatives_table.php`; diperbarui di `AlternativeFactory`, `AlternativeSeeder`, `AlternativeRequest`, `AlternativeController`, `AlternativeColumns`, `AlternativeImportService`, `ExportController`, `PublicLaptopResource` (`stok`), serta view admin dan rekomendasi.
- Halaman awal `/` diganti menjadi form login bersama (`auth/login.blade.php`) tanpa hero; pencarian (`/cari`) dan hasil rekomendasi (`/rekomendasi`) membutuhkan login.
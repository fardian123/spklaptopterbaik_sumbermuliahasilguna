# TESTING — Status Pengujian RetroTech

> Terakhir diperbarui: 2026-12-09.
> ATURAN: jangan tulis "lulus" kecuali tes benar-benar dijalankan dan hasilnya dikonfirmasi.

## Lingkungan

| Atribut | Nilai |
|---|---|
| Menjalankan | Terminal Laragon, `php artisan test` di `C:\laragon\www\spklaptop` |
| Framework | PHPUnit (bawaan Laravel 13) |
| Database | SQLite in-memory (`RefreshDatabase`) |
| Cache / Session | `array` |
| Setup tes fitur | Fase 3 dst. memanggil `PriceCategorySeeder` dan `CriteriaSeeder` pada `setUp`; tes import memakai `Storage::fake('local')` |

## Perintah

```bash
php artisan test
php artisan test --filter SawRunTest
php artisan test --filter ImportExportTest
php artisan test --filter PublicRecommendationTest
php artisan test --filter PriceCategoryTest
```

## Hasil aktual terakhir yang DIKONFIRMASI

2026-11-18 (Fase 6): **142 lulus, 3 gagal, 563 assertion**, 23 detik. Ketiga kegagalan ada di `ImportExportTest` dan hanya salah ekspektasi (header CSV memakai tanda kutip pada sel bertanda kurung/spasi); aplikasi benar. `SawRunTest` dijalankan terpisah: **13 lulus** (perbaikan `$values` terkonfirmasi).

## Rincian

| Berkas | Tes | Fase | Status |
|---|---|---|---|
| `Unit/ExampleTest`, `Feature/ExampleTest` | 2 | 2 | LULUS |
| `Feature/AdminAuthTest` | 19 | 2 | LULUS |
| `Unit/SpecParserTest`, `Unit/TargetSegmentTest` | 2 + 3 | 3 | LULUS |
| `Feature/CriterionValueMapperTest` | 6 | 3 | LULUS |
| `Feature/CriterionCrudTest`, `Feature/AlternativeCrudTest` | 13 + 13 | 3 | LULUS |
| `Unit/SaatyScaleTest`, `Unit/AhpServiceTest`, `Unit/WeightServiceTest` | 4 + 10 + 3 | 4 | LULUS |
| `Feature/WeightManualTest`, `Feature/AhpCalculationTest` | 10 + 12 | 4 | LULUS |
| `Unit/SawCalculatorTest` | 10 | 5 | LULUS |
| `Feature/SawRunTest` | 13 | 5 | LULUS |
| `Unit/CellSanitizerTest` | 3 | 6 | LULUS |
| `Feature/ImportExportTest` | 22 | 6 | 19 LULUS, 3 gagal karena ekspektasi; diperbaiki, belum dikonfirmasi ulang |
| `Feature/PublicRecommendationTest` | 16 | 7 | DITULIS, BELUM DIJALANKAN |
| `Feature/PriceCategoryTest` | 6 | 7 | DITULIS, BELUM DIJALANKAN |

Total diharapkan: **167 tes**.

### Cakupan Fase 7

- `PublicRecommendationTest`: landing tanpa login dan tanpa istilah metode; validasi (min > max, segmen tidak dikenal, kosong, array, huruf, negatif, format salah, terlalu besar); input dipertahankan; belum ada hasil / hasil kedaluwarsa = "sedang diperbarui"; segmen ketat; filter harga irisan (termasuk batas tepat); label Utama/Alternatif; tidak ada kebocoran di HTML (SKU, catatan, harga aktual, kata AHP/SAW/bobot/skor/peringkat/ranking/sku); resource hanya kunci daftar putih; hasil kosong berbasis data tanpa perluasan; segmen tanpa data; sembunyikan "perlu ditinjau" via konfigurasi; batas jumlah hasil; alasan; format Rupiah.
- `PriceCategoryTest`: akses tamu; tampil + peringatan belum ditinjau; simpan valid + log; tumpang tindih ditolak; batas atas <= bawah ditolak; negatif/bukan angka ditolak.

## Verifikasi manual

- [x] Seeder Excel: 100 alternatif (dikonfirmasi)
- [ ] A79, A99, A100 bertanda "Perlu ditinjau"
- [ ] Fase 5: SAW 100 alternatif, `/admin/ranking`, status "Kedaluwarsa" setelah mengubah data
- [ ] Fase 6: template XLSX terbuka di Excel; ekspor CSV terbuka benar; impor ulang hasil ekspor (Perbarui) = 100 baris tanpa error; Tolak = semua error "Kode sudah ada"
- [ ] Fase 7: pencarian publik end-to-end; View Source tanpa SKU/skor/peringkat/bobot/metode; ubah data tanpa SAW = "sedang diperbarui"; empty state; tinjau 5 kategori harga; tampilan ponsel 375 px

## Rencana pengujian

| Fase | Cakupan |
|---|---|
| 8 | Regresi menyeluruh, keamanan (CSRF, throttle, XSS pada input publik, akses admin), responsivitas, dokumentasi akhir |

## Hambatan yang diketahui

| # | Masalah | Status |
|---|---|---|
| E-01 | `php` tidak ada di PATH PowerShell biasa | Gunakan terminal Laragon |
| E-02 | `git` tidak terdeteksi | Aktif |
| E-03 | Sandbox asisten tidak bisa menjalankan Laravel (Packagist diblokir) | Semua tes dijalankan pengguna; bug dan ekspektasi salah baru ketahuan saat itu (K19, K24) |

## Log pemeriksaan

| Tanggal | Pemeriksaan | Hasil |
|---|---|---|
| 2026-11-17 16:36 | Fase 2 | 21 lulus |
| 2026-11-18 | Fase 3 | 58 lulus, 206 assertion |
| 2026-11-18 | Fase 4 | 97 lulus |
| 2026-11-18 | Fase 5, percobaan 1 | 110 lulus, 10 gagal (bug `$values`) |
| 2026-11-18 | Fase 5, `SawRunTest` setelah perbaikan | 13 lulus |
| 2026-11-18 | Fase 6, percobaan 1 | 142 lulus, 3 gagal (ekspektasi tes), 563 assertion |
| 2026-12-09 | Revisi login user, route `/`, dan stok laptop (`vendor/phpunit/phpunit/phpunit`) | **183 lulus, 0 gagal, 800 assertion** (23,79 detik) |
# RetroTech — Panduan Konteks untuk AI

> Baca seluruh berkas ini sebelum menyentuh kode apa pun.

## Identitas

**RetroTech**: SPK rekomendasi laptop dengan AHP (bobot) dan SAW (ranking). Laravel 13, PHP 8.3, MySQL/MariaDB (Laragon + Nginx), Blade, Bootstrap 5, Bootstrap Icons, Vanilla JS. Repo: `C:\laragon\www\spklaptop`.

## Dokumen wajib dibaca (urutan)

1. `docs/project/PROJECT_BRIEF.md` — scope dan aturan bisnis
2. `docs/project/DECISIONS.md` — keputusan teknis (**menang atas PROJECT_BRIEF bila bertentangan**)
3. `docs/project/PROGRESS.md` — status per fase dan langkah berikutnya
4. `docs/project/ARCHITECTURE.md` — struktur aktual repository
5. `docs/project/TESTING.md` — perintah dan status pengujian

## Fakta yang sering salah (jangan menebak)

- **Lima segmen baku**: Gamer / High Performance; Office / Profesional; Pelajar / Mahasiswa; Pelajar Entry; Profesional / Content Creator. Sumber tunggal: `App\Enums\TargetSegment`. Bukan "Gaming/Kreator Konten/Bisnis".
- Data awal = Excel 100 alternatif, hanya **kategori harga**. `actual_price` opsional dan tidak boleh dikarang. Kategori dipetakan ke interval di `price_category_maps` ([min, max), asumsi, belum ditinjau admin).
- Filter harga publik = **irisan** rentang pengguna dengan interval kategori, ditambah segmen sama persis.
- C1 = **benefit** "Kemurahan harga" (skala Excel 5 = termurah). Jangan dijadikan cost.
- SAW **global**; pencarian publik memfilter per segmen memakai skor global.
- **SKU** disimpan tetapi tidak boleh tampil atau terkirim ke publik.
- Alternatif `needs_review` (A79, A99, A100) diimpor apa adanya; jangan "dibetulkan" tanpa persetujuan.
- Satu admin dari seeder (`AdminSeeder`); akun pengguna standar (`role = user`) dari `UserSeeder`. Tidak ada registrasi publik.

## Guard rails (jangan dilanggar tanpa persetujuan eksplisit pengguna)

1. Autentikasi manual; dilarang Breeze/Jetstream/UI/paket autentikasi.
2. Halaman awal `/` adalah halaman login bersama (tanpa hero/landing publik). Tidak ada registrasi publik; terdapat dua role (`admin` dan `user`). Komponen pencarian rekomendasi (`/cari` dan `/rekomendasi`) wajib login.
3. Tidak ada gambar laptop (field, upload, placeholder).
4. Tidak ada segmen baru.
5. Tidak ada data rekayasa (harga, spesifikasi, hasil).
6. AHP dan SAW dihitung di service backend, bukan controller/Blade/JS.
7. Bobot AHP (arsip di `ahp_calculations`/`ahp_weights`), bobot aktif (`weight_sets.is_active`, satu saja), dan bobot manual (`weight_sets.source = manual`) adalah tiga hal terpisah.
8. AHP tidak pernah mengaktifkan bobot sendiri. Penerapan hanya lewat tombol eksplisit "Terapkan bobot AHP" dan hanya bila hasil konsisten (CR <= 0,10) serta daftar kriterianya sama dengan kriteria aktif. Bobot manual wajib total 1 (toleransi 0,0001); normalisasi hanya mengisi ulang form dan tidak menyimpan.
9. Filter publik ketat; jangan melonggarkan rentang atau segmen diam-diam.
10. Privasi: bobot, matriks, rumus, normalisasi, skor, rank numerik, SKU tidak boleh keluar ke publik (tampilan **dan** payload). Pakai DTO/resource whitelist, jangan mengembalikan model utuh.
11. Hasil historis tidak berubah retroaktif (snapshot); hasil lama tidak tampil sebagai terbaru bila data/bobot berubah.
12. Jangan mengklaim kode berjalan atau tes lulus sebelum dijalankan dan dikonfirmasi.
13. Jangan menimpa atau merombak implementasi yang sudah berfungsi hanya karena beda selera.
14. Jangan menampilkan nama metode AHP/SAW di landing atau halaman rekomendasi.

## Aturan sebelum mengedit

- Pastikan berkas benar-benar ada; baca sebelum mengubah.
- Perubahan pada autentikasi, middleware, atau service perhitungan wajib disertai pembaruan test.
- Jangan menghapus blok yang berfungsi tanpa alasan tertulis.
- Seeder memakai `firstOrCreate`/lewati-bila-ada agar perubahan admin tidak tertimpa.

## Konvensi kode

- PHP: PSR-12, type hints penuh, logika di `app/Services/*`, validasi di Form Request, mass assignment dibatasi (`$fillable`).
- Blade: komponen `x-retro.*` (`panel`, `badge`, `stat-card`, `flash`, `field`, `select`, `sort-th`). Form admin memakai `data-retro-loading`; aksi destruktif memakai `data-confirm`.
- JS: Vanilla, tanpa dependency baru kecuali Bootstrap. CSS: perpanjang `public/css/retro-tech.css`.
- Teks UI dan pesan validasi dalam Bahasa Indonesia (`lang/id`).
- Setiap tindakan admin yang mengubah data penting dicatat lewat `ActivityLogger` (label di `ActivityLog::ACTIONS`).

## Protokol kerja dan serah-terima antar-model

- Pengguna bekerja lewat chat. Bila diminta "raw", berikan **kode mentah** dengan header `FILE: path` dan penanda `(BARU)`, `(TIMPA)`, atau `(TAMBAH)`, tanpa membuat berkas atau zip. Satu fase penuh per respons.
- Bila menemukan **ketidaksesuaian** antara dokumen, kode, dan keputusan pengguna: tandai dengan awalan `KOREKSI:` di jawaban dan di `DECISIONS.md`. Jangan diam-diam memilih salah satu.
- Akhir pekerjaan: perbarui `PROGRESS.md` dan `TESTING.md` (hasil aktual saja), dan tambahkan keputusan baru ke `DECISIONS.md`.
- Bila lingkungan tidak bisa menjalankan kode (mis. Composer diblokir), nyatakan jelas bahwa kode **belum diverifikasi** dan minta pengguna menjalankan `php artisan test`.

## Keadaan terakhir (2026-11-18)

- Fase 1-5 selesai dan TERVERIFIKASI (`SawRunTest` 13 lulus setelah perbaikan).
- Fase 6 (import/export): dijalankan 142 lulus dan 3 gagal karena ekspektasi tes (tanda kutip CSV); tes sudah diperbaiki, belum dikonfirmasi ulang (diharapkan 145).
- Fase 7 (landing, pencarian publik, tinjau kategori harga) sudah ditulis, BELUM dijalankan. Total diharapkan 167 tes, tanpa migrasi baru.
- Langkah berikutnya: konfirmasi `php artisan test` (167) dan cek manual Fase 7, lalu Fase 8 (pengujian akhir, keamanan, responsivitas, dokumentasi).
- Rincian: `docs/project/PROGRESS.md`.

- Matriks AHP disimpan sebagai JSON di `ahp_calculations.matrix`; tidak ada tabel `ahp_pairwise_comparisons`. Maksimal 10 kriteria aktif (tabel RI Saaty).
- Kriteria yang dipakai `ahp_weights` atau `weight_set_items` tidak bisa dihapus (FK restrict + `Criterion::canBeDeleted()`); nonaktifkan saja.

18. Import alternatif selalu lewat pratinjau + konfirmasi, semua-atau-tidak-sama-sekali, divalidasi ulang saat konfirmasi (jangan percaya pratinjau). Kunci pencocokan = kode (tanpa membedakan huruf besar/kecil). Kebijakan kode yang sudah ada dipilih admin per import (Tolak = awalan, Lewati, Perbarui); SKU yang dipakai kode lain selalu error. Sel kosong pada kolom opsional = tidak diubah.
19. Ekspor/impor CSV dan XLSX memakai `phpoffice/phpspreadsheet`. Teks diawali = + - @ dinetralkan saat ekspor CSV (`CellSanitizer`); impor menolak teks diawali = atau @. Tidak ada PDF.
20. Selalu sertakan semua variabel yang dipakai di closure (`use (...)`) dan ingat: sandbox asisten tidak bisa menjalankan Laravel, jadi bug seperti itu hanya terlihat dari hasil tes pengguna.
- CSV ekspor memakai pemisah `;` + UTF-8 BOM; pengimpor mengenali `;`, `,`, dan tab. Header dikenali lewat nama/alias (`AlternativeColumns`), baris header dicari di 10 baris pertama (mendukung Excel asli pengguna). Batas: 2 MB, 1000 baris.

21. Halaman rekomendasi (wajib login) HANYA membaca hasil lewat `SawService::latestValidRun()` (null = tampilkan "Rekomendasi sedang diperbarui") dan HANYA menampilkan data lewat `PublicLaptopResource` (daftar putih, termasuk `stok`). Dilarang tampil: SKU, kode internal, skor, peringkat, bobot, nama metode (AHP/SAW), status/catatan tinjauan, harga aktual. Tes kebocoran harus tetap hijau.
22. Filter publik: segmen sama persis dengan keperluan; harga = irisan rentang pengguna dengan interval `price_category_maps` ([min, max), max null = tanpa batas). Tidak ada perluasan filter atau penggantian segmen otomatis; saran hanya tautan yang diklik pengguna.
23. Saat menulis tes atas CSV dari `fputcsv`, ingat sel bertanda kurung/spasi diberi tanda kutip (`"Nama Produk"`). Jangan menulis ekspektasi tanpa kutip.

- Pencarian rekomendasi: `GET /cari` (form) dan `GET /rekomendasi?min=&max=&keperluan=` (hasil), keduanya memerlukan login (`auth`). Harga opsional (format `5.000.000`, `5000000`, `Rp 5.000.000`), keperluan wajib. Validasi gagal mengarahkan ke `/cari#cari` dengan input dipertahankan. Interval kategori harga diedit admin di `/admin/price-categories` (belum ditinjau = `is_reviewed` false).
- Setiap alternatif laptop memiliki field `stock` (integer >= 0, bawaan 0) yang dikelola admin, didukung di factory, seeder (`AlternativeSeeder` membaca kolom `Stok`/`Stock` secara dinamis dari XLSX/CSV bila tersedia), import/export, dan ditampilkan pada hasil rekomendasi (`stok`).

25. Jangan menamai method di FormRequest dengan nama method milik `Illuminate\Http\Request` (`segment`, `segments`, `path`, `url`, `input`, `query`, `all`, `only`, `user`, `route`, `merge`, dll.); pakai nama spesifik seperti `targetSegment()`. Bentrokan ini menghasilkan fatal error saat kelas dimuat.
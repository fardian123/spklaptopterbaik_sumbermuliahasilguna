| ID | Keputusan | Status | Catatan |
|---|---|---|---|
| H-01 | Hasil historis **tidak berubah retroaktif** karena edit data terbaru | **Disetujui** | Guard rail eksplisit |
| H-02 | Riwayat perhitungan AHP dan SAW disimpan terpisah | **Perlu Verifikasi** | Belum ada tabel/model untuk dikonfirmasi |
---
## UI & Frontend
| ID | Keputusan | Status | Catatan |
|---|---|---|---|
| U-01 | Framework CSS: **Bootstrap 5** (CDN) | **Disetujui** | Terverifikasi di `base.blade.php` |
| U-02 | Ikon: **Bootstrap Icons 1.11** (CDN) | **Disetujui** | Terverifikasi di `base.blade.php` |
| U-03 | Font: **JetBrains Mono** + **Space Grotesk** (Google Fonts) | **Disetujui** | Terverifikasi di `base.blade.php` |
| U-04 | JavaScript: **Vanilla JS** (tanpa library tambahan) | **Disetujui** | Terverifikasi di `retro-tech.js` |
| U-05 | Design system "RetroTech" di `public/css/retro-tech.css` | **Disetujui** | Terverifikasi; 267 baris |
| U-06 | Chart.js digunakan **hanya jika dibutuhkan** | **Belum Diputuskan** | Belum ada implementasi grafik |
| U-07 | **Tidak ada segmen baru** yang ditambahkan | **Disetujui** | Guard rail eksplisit |
---
## Import/Export
| ID | Keputusan | Status | Catatan |
|---|---|---|---|
| I-01 | Format: CSV atau Excel | **Perlu Verifikasi** | Disebutkan di informasi awal; belum ada implementasi |
| I-02 | Export PDF: opsional, tergantung kompatibilitas library | **Belum Diputuskan** | Belum ada implementasi |
---
## Infrastruktur
| ID | Keputusan | Status | Catatan |
|---|---|---|---|
| INF-01 | Laravel **13.x**, PHP **^8.3** | **Disetujui** | Terverifikasi di `composer.json` |
| INF-02 | Server: Laragon + Nginx + PHP 8.3 | **Perlu Verifikasi** | Disebutkan di informasi awal; `php` tidak ada di PATH saat audit |
| INF-03 | Database produksi: MySQL/MariaDB | **Perlu Verifikasi** | `.env` tidak dibaca; phpunit.xml menggunakan SQLite in-memory untuk testing |
| INF-04 | Testing: PHPUnit 12, SQLite in-memory | **Disetujui** | Terverifikasi di `phpunit.xml` |
---

## Keputusan tambahan (sumber: percakapan pengguna, 2026-11-13 s.d. 2026-11-17)

> KOREKSI terhadap versi awal PROJECT_BRIEF: daftar segmen, "harga hanya kategori", dan daftar kriteria di brief lama keliru. Keputusan di bawah yang berlaku.

| ID | Keputusan | Alasan / catatan |
|---|---|---|
| X-01 | Lima segmen baku (lihat CLAUDE.md), disimpan sebagai string dengan enum `TargetSegment` | Brief pengguna; satu sumber kebenaran |
| X-02 | Data awal dari Excel 100 alternatif; hanya kategori harga; `actual_price` opsional | Data nyata pengguna |
| X-03 | Skala 1-5 dari Excel dipakai apa adanya. C1/C2/C5/C6 = pemetaan teks persis; C3/C4 = ambang minimum (RAM 4/8/16/32 = 1-4, storage 256/512/1024 = 1-3) | Cocok 100% dengan lembar 2 Excel (diverifikasi saat analisis) |
| X-04 | C1 = benefit "Kemurahan harga" (5 = termurah) | Skala Excel sudah terbalik; cost + min/x akan membalik hasil. Dipilih pengguna |
| X-05 | Filter harga publik = irisan interval kategori dengan rentang pengguna; interval [min, max), ujung terbuka diperbolehkan | Dipilih pengguna. Aturan "kategori harus penuh di dalam rentang" ditolak karena Gamer (>18 jt) hampir tak pernah cocok |
| X-06 | Interval `price_category_maps` adalah asumsi dari teks kategori; `is_reviewed = false` | Halaman tinjau admin dikerjakan di Fase 7 |
| X-07 | SAW global; pencarian per segmen memakai skor global | Dipilih pengguna |
| X-08 | SKU disimpan dan unik; tidak ditampilkan ke publik; `$hidden` di model | Dipilih pengguna |
| X-09 | Baris janggal A79, A99, A100 diimpor apa adanya, ditandai `needs_review` + `review_note` | Dipilih pengguna; tidak mengubah data sumber |
| X-10 | Satu admin dari seeder, tanpa manajemen admin | Dipilih pengguna |
| X-11 | Membaca Excel langsung dengan `phpoffice/phpspreadsheet` di seeder | Menghindari ketidakcocokan versi Laravel Excel dengan Laravel 13; keputusan paket import/export Fase 6 masih terbuka |
| X-12 | Hasil kosong: pesan berbasis data, tanpa memperluas filter; "Alternatif di luar preferensi" ditunda | Brief |
| X-13 | Perubahan kriteria dicatat di `activity_logs` (meta old/new) | Memenuhi riwayat perubahan kriteria tanpa tabel tambahan |
| X-14 | Kriteria tidak bisa dihapus bila dipakai riwayat (cek tabel `ahp_weights`, `weight_set_items`, `saw_result_details` bila ada) | Integritas riwayat |
| X-15 | `alternatives.price_category` adalah FK ke `price_category_maps.category` | Menjamin setiap alternatif punya pemetaan harga |
| X-16 | Preview nilai kriteria di form alternatif lewat endpoint JSON admin (`POST admin/alternatives/preview`) | Brief meminta preview pemetaan |
| X-17 | Override manual nilai kriteria per alternatif dipertahankan saat sinkronisasi otomatis; mengosongkan input mengembalikan ke otomatis | Admin tetap bisa mengoreksi |
| X-18 | Alternatif dihapus permanen; hasil SAW historis akan memakai snapshot (`alternative_id` nullable, Fase 5) | Hasil historis tidak boleh rusak |

### Keputusan yang masih terbuka

- Kebijakan konflik import (tolak / perbarui / lewati) untuk kode atau SKU yang sudah ada.
- Paket final import/export (PhpSpreadsheet langsung atau Laravel Excel) dan PDF (DomPDF).


---

## Keputusan Fase 3 yang sudah terverifikasi (2026-11-18)

Keputusan X-01 s.d. X-18 di atas berstatus TERVERIFIKASI oleh 58 tes lulus. Status seeder Excel (100 alternatif, 0 selisih) belum dikonfirmasi pengguna.

## Keputusan Fase 4 (2026-11-18, kode ditulis, tes belum dijalankan)

> KOREKSI: rencana Fase 1/PROGRESS yang menyebut tabel `ahp_pairwise_comparisons` dibatalkan oleh X-19.

| ID | Keputusan | Alasan / catatan |
|---|---|---|
| X-19 | Matriks AHP disimpan sebagai JSON (`ahp_calculations.matrix`, `steps`, `criteria`); bobot per kriteria di `ahp_weights` | Snapshot utuh dalam satu baris; tidak perlu tabel pasangan |
| X-20 | Maksimal 10 kriteria aktif untuk AHP | Tabel RI Saaty hanya sampai n = 10 |
| X-21 | Bobot aktif = `weight_sets.is_active` (satu). Hasil AHP hanya jadi bobot aktif lewat tindakan eksplisit, hanya bila konsisten dan kriterianya sama dengan kriteria aktif | Brief: tiga jenis bobot terpisah |
| X-22 | Bobot manual disimpan sebagai `weight_set` sumber `manual` dan langsung aktif lewat "Simpan & aktifkan"; toleransi total 0,0001; koma desimal diterima | Satu tindakan eksplisit |
| X-23 | Normalisasi hanya mengisi ulang form (6 desimal; sisa pembulatan ke bobot terbesar), tidak menyimpan | Brief: normalisasi hanya lewat tombol eksplisit |
| X-24 | Riwayat bobot = semua `weight_sets`, tidak dihapus; tidak ada fitur aktivasi ulang | Cukup untuk "siapa, kapan, sumber, catatan" |
| X-25 | `criterion_id` di `ahp_weights` dan `weight_set_items` memakai FK restrict | Selaras `Criterion::canBeDeleted()` |
| X-26 | Pilihan awal matriks "1" atau mengikuti perhitungan terakhir dengan kriteria yang sama | Netral, bukan data rekayasa |
| X-27 | Bobot aktif tidak cocok dengan kriteria aktif: peringatan di halaman bobot; Fase 5 wajib menolak SAW | Mencegah hasil dengan bobot usang |
| X-28 | Ranking AHP memakai peringkat kompetisi (bobot sama, peringkat sama) | Aturan tunggal yang konsisten |

### Keputusan yang masih terbuka

- Kebijakan konflik import (tolak / perbarui / lewati) untuk kode atau SKU yang sudah ada.
- Paket final import/export dan PDF (DomPDF).
- Aturan peringkat SAW bila skor sama (disarankan: peringkat kompetisi, selaras X-28).


---

## Fase 5: status (2026-11-18)

X-29 s.d. X-36 berstatus DITULIS. Tes pertama: 110 lulus, 10 gagal karena bug implementasi (`$values` tidak ada di `use` closure `SawService::calculate()`), bukan karena keputusan desain. Perbaikan diberikan, belum dikonfirmasi.

## Keputusan Fase 6 (2026-11-18, kode ditulis, tes belum dijalankan)

> KOREKSI: item "kebijakan konflik import" yang sebelumnya terbuka diselesaikan oleh X-37. PDF ditunda (X-39), bertentangan dengan "PDF bila kompatibel" di brief awal.

| ID | Keputusan | Alasan / catatan |
|---|---|---|
| X-37 | Kebijakan kode yang sudah ada dipilih admin per import: Tolak (awalan), Lewati, Perbarui. Kunci pencocokan = kode, tanpa membedakan huruf besar/kecil | Pengguna meminta pilihan; tidak mengunci satu kebijakan permanen. Dapat dikunci kemudian |
| X-38 | SKU yang dipakai kode lain selalu error (semua kebijakan); kode/SKU ganda di dalam berkas error; satu error membatalkan seluruh import (transaksi); konfirmasi memvalidasi ulang berkas | Integritas data; pratinjau tidak dipercaya |
| X-39 | Ekspor hanya CSV dan XLSX; PDF tidak dibuat | DomPDF tidak dapat diverifikasi kompatibilitasnya dengan Laravel pengguna (Packagist diblokir di sandbox asisten) |
| X-40 | CSV ekspor memakai `;` + UTF-8 BOM; pengimpor mendeteksi `;`, `,`, tab | Excel regional Indonesia |
| X-41 | Header dikenali lewat alias dan dicari di 10 baris pertama; hanya kolom wajib yang harus ada | Mendukung Excel asli pengguna (header di baris 4) dan hasil ekspor sendiri |
| X-42 | Kolom opsional kosong = tidak diubah saat Perbarui; bawaan saat Baru: aktif, tidak perlu ditinjau | Mencegah penghapusan data tidak sengaja |
| X-43 | Formula injection: ekspor CSV memberi awalan apostrof pada teks berawalan `= + - @`; XLSX memakai tipe sel string eksplisit; impor membuang awalan itu dan menolak teks berawalan `=` atau `@` | Keamanan berkas |
| X-44 | Berkas unggahan disimpan sementara di `storage/app/.../imports` dan dihapus saat konfirmasi/batal; berkas yang ditinggalkan tidak dibersihkan otomatis | Sederhana; pembersihan terjadwal dicatat sebagai utang kecil |
| X-45 | Batas import: 2 MB dan 1000 baris | Mencegah beban berlebih |

### Keputusan yang masih terbuka

- Pembersihan berkas import yang ditinggalkan (opsional, Fase 8).
- Halaman admin untuk meninjau interval `price_category_maps` (Fase 7).


---

## Fase 6: status (2026-11-18)

> KOREKSI: tiga tes `ImportExportTest` gagal pada percobaan pertama karena ekspektasi salah (tanda kutip CSV oleh `fputcsv`), bukan karena keputusan desain X-37..X-45. Tes diperbaiki.

## Keputusan Fase 7 (2026-11-18, kode ditulis, tes belum dijalankan)

> KOREKSI: "halaman tinjau `price_category_maps` ditunda ke Fase 7" sudah dikerjakan (X-54).

| ID | Keputusan | Alasan / catatan |
|---|---|---|
| X-46 | Pencarian `GET /rekomendasi?min=&max=&keperluan=`; harga opsional, keperluan wajib; harga maksimum Rp 1 miliar; gagal validasi kembali ke `/#cari` dengan input dipertahankan | Memudahkan pengguna yang hanya punya batas satu sisi; GET agar dapat dibagikan |
| X-47 | Filter harga = irisan: kategori cocok bila `max_price > min_pengguna` (atau null) dan `min_price <= max_pengguna`; interval [min, max) | Sesuai keputusan pengguna "beririsan"; kategori terbuka tetap cocok |
| X-48 | Segmen sama persis; tidak ada perluasan filter atau penggantian segmen otomatis; saran empty-state hanya tautan dari data | Aturan hasil kosong pada brief |
| X-49 | Publik hanya memakai `SawService::latestValidRun()`; null = "Rekomendasi sedang diperbarui" (tanpa menjelaskan sebabnya) | Mencegah hasil basi dan kebocoran status internal |
| X-50 | `PublicLaptopResource` daftar putih: nama, vendor, prosesor, ram, penyimpanan, gpu, layar, kategori_harga, rentang_harga, segmen, label, utama, alasan. Tanpa SKU, kode, skor, peringkat, bobot, metode, status tinjauan, harga aktual | Privasi; tes memeriksa kunci dan HTML |
| X-51 | Label "Rekomendasi Utama" = skor (8 desimal) tertinggi dalam hasil terfilter (seri keduanya Utama); lainnya "Alternatif Sesuai Kebutuhan"; maksimal 6 (`retrotech.public.max_results`) | Peringkat tidak ditampilkan, hanya label |
| X-52 | Alasan: hingga dua kriteria dengan nilai ternormalisasi >= 0,75 dari rincian snapshot ("Unggul pada A dan B"); bila tidak ada, kalimat netral | Dari data tersimpan, tanpa angka |
| X-53 | Laptop `needs_review` TERTAMPIL secara bawaan (`retrotech.public.hide_needs_review=false`); dapat disembunyikan lewat konfigurasi | Pengguna memutuskan impor apa adanya; belum ada keputusan soal publik (TERBUKA) |
| X-54 | `/admin/price-categories`: ubah batas bawah/atas dan tandai ditinjau; tumpang tindih ditolak, celah diperbolehkan dengan peringatan; interval dibaca langsung (tidak masuk `data_fingerprint`) | Interval hanya memengaruhi pencocokan filter, bukan skor |
| X-55 | Tautan saran kategori memakai batas atas = `max_price - 1` | Batas atas kategori eksklusif; menghindari ikut kategori berikutnya |
| X-56 | Antarmuka publik tidak menyebut AHP, SAW, bobot, skor, atau peringkat | Aturan privasi brief |

### Keputusan yang masih terbuka

- X-53: apakah laptop bertanda "perlu ditinjau" (A79, A99, A100) boleh tampil ke publik? Beralih dengan satu nilai konfigurasi.
- Pembersihan berkas import yang ditinggalkan (opsional, Fase 8).

---

## Revisi Autentikasi User, Halaman Awal Login, dan Stok Laptop (2026-12-09)

> KOREKSI terhadap keputusan awal (`PROJECT_BRIEF` bagian 2 & 12, `X-10`, `X-46`, `X-50`): sesuai permintaan revisi pengguna, akses pencarian rekomendasi kini memerlukan login, halaman awal (`/`) diganti menjadi halaman login bersama tanpa hero, ditambahkan role `user`, dan ditambahkan informasi `stock` pada setiap laptop.

| ID | Keputusan | Alasan / catatan |
|---|---|---|
| X-57 | Route `/` menjadi halaman login bersama (`name('login')`, middleware `guest`); halaman hero/landing dihapus; `/admin/login` diarahkan ke `/`. | Permintaan pengguna: `/` langsung halaman login untuk admin dan user |
| X-58 | Role baru `user` ditambahkan lewat kolom `users.role` (`admin` \| `user`, default `user`, tidak mass-assignable); `UserFactory` (`user()`, `admin()`) dan `UserSeeder` diperbarui/ditambahkan. | Pengguna dan admin menggunakan form login yang sama; admin diarahkan ke `/admin`, user ke `/cari` |
| X-59 | Pencarian (`GET /cari`, `name('home')`) dan hasil rekomendasi (`GET /rekomendasi`) diproteksi middleware `auth`; `POST /logout` (`auth`) digunakan bersama oleh admin dan user. | Pencarian rekomendasi laptop memerlukan login |
| X-60 | Kolom `alternatives.stock` (`unsignedInteger`, default `0`) ditambahkan melalui migrasi baru; didukung di `AlternativeFactory`, `AlternativeSeeder` (deteksi header dinamis `Stok`/`Stock` pada XLSX/CSV), form/tabel/detail admin, dan import/export (`AlternativeColumns`). | Stok tidak memengaruhi bobot/kriteria SAW |
| X-61 | `PublicLaptopResource` (koreksi atas X-50) menambahkan kunci daftar putih `stok` (integer) dan menampilkannya pada kartu hasil rekomendasi (`Stok: X unit` / `Stok habis`). | Permintaan pengguna: informasi stok tampil saat user mencari rekomendasi |
# PROJECT_BRIEF — RetroTech SPK Rekomendasi Laptop

> Referensi scope dan aturan bisnis. Bila bertentangan dengan `DECISIONS.md`, yang berlaku adalah `DECISIONS.md`.
> Revisi 2026-11-17: segmen, harga, dan kriteria dikoreksi agar sesuai keputusan pengguna dan data Excel.
> Dokumen ini direkonstruksi dari salinan yang terpotong; periksa terhadap berkas asli bila ada keraguan.

---

## 1. Identitas

| Atribut | Nilai |
|---|---|
| Nama | RetroTech |
| Tagline | Rekomendasi laptop sesuai kebutuhanmu |
| Jenis | Sistem Pendukung Keputusan (SPK) |
| Metode | AHP (bobot kriteria) + SAW (perangkingan alternatif) |
| Stack | Laravel 13, PHP 8.3, MySQL/MariaDB, Blade, Bootstrap 5, Bootstrap Icons, Vanilla JS |
| Lingkungan | Laragon, Nginx, PHP 8.3.7, folder `C:\laragon\www\spklaptop` |
| Bahasa | UI, pesan validasi, dan dokumentasi dalam Bahasa Indonesia |

## 2. Pengguna

- **Admin**: satu akun dari seeder (`.env`: ADMIN_*), login manual. Tanpa manajemen banyak admin.
- **Publik**: tanpa login dan tanpa registrasi.
- Dilarang: Breeze, Jetstream, Laravel UI, atau paket autentikasi siap pakai.

## 3. Lima segmen target (BAKU, satu-satunya sumber: `App\Enums\TargetSegment`)

1. Gamer / High Performance
2. Office / Profesional
3. Pelajar / Mahasiswa
4. Pelajar Entry
5. Profesional / Content Creator

Ejaan dan label identik di form, validasi, database, filter, import/export. Dilarang menambah atau mengganti pilihan tanpa persetujuan pengguna.

## 4. Data

- Sumber awal: Excel 100 alternatif (3 vendor: ACER, ASUS, LENOVO). Lembar 1 = data, lembar 2 = matriks keputusan skala 1-5.
- Kolom alternatif: kode, vendor, nama produk, SKU, prosesor, RAM (GB, numerik), storage (GB, numerik; 1 TB = 1024), GPU, layar, kategori harga, `actual_price` (opsional), segmen target, aktif, `needs_review`, `review_note`.
- **SKU**: disimpan, unik, hanya untuk admin. Tidak pernah dikirim ke publik.
- Tidak ada gambar laptop, field gambar, atau placeholder gambar.
- Data awal hanya punya kategori harga, bukan harga aktual. Dilarang mengarang harga.
- Data yang tampak janggal (A79, A99, A100) diimpor apa adanya dan ditandai `needs_review`; admin yang memperbaiki.

## 5. Kriteria (awal, bisa diubah admin)

| Kode | Nama | Tipe | Sumber | Pemetaan |
|---|---|---|---|---|
| C1 | Kemurahan harga | benefit | kategori harga | teks persis, 5 = Sangat Murah ... 1 = Sangat Mahal |
| C2 | Performa prosesor | benefit | prosesor | teks persis, 1-5 |
| C3 | Kapasitas RAM | benefit | RAM (GB) | ambang minimum: 4/8/16/32 = 1/2/3/4 |
| C4 | Kapasitas storage | benefit | storage (GB) | ambang minimum: 256/512/1024 = 1/2/3 |
| C5 | Performa GPU | benefit | GPU | teks persis, 1-5 (bukan asumsi dedicated selalu lebih baik) |
| C6 | Kualitas layar | benefit | layar | teks persis, 1-5 |

- C1 sudah berskala terbalik (5 = termurah), maka berstatus benefit. Bila dijadikan cost dengan min/x, hasilnya terbalik.
- Vendor, kode, dan SKU adalah identitas, bukan kriteria.
- Nilai tak terpetakan = `null` = alternatif belum lengkap. Dilarang menebak.

## 6. Harga dan filter publik

- Pengguna mengisi harga minimum dan maksimum (Rp, format ribuan), validasi di frontend dan backend (min >= 0, max >= 0, min <= max).
- Kategori harga dipetakan eksplisit di `price_category_maps` dengan interval **[min, max)**. Ujung terbuka: `Sangat Mahal` tanpa batas atas, `Sangat Murah` mulai 0. Interval adalah asumsi dan `is_reviewed = false` sampai admin meninjau.
- Aturan cocok: **rentang pengguna beririsan dengan interval kategori** dan segmen sama persis.
- Publik hanya melihat nama kategori, bukan harga pasti. Bila `actual_price` ada, boleh ditampilkan sebagai harga.
- Contoh: Gamer + Rp10-20 jt menampilkan laptop Gamer (>Rp18 jt). Segmen Gamer pada data awal hanya kategori Sangat Mahal.

## 7. Pencarian rekomendasi publik

1. Validasi input. 2. Ambil hasil SAW terakhir yang valid dan tidak kedaluwarsa. 3. Filter ketat harga **dan** segmen. 4. Urut menurut ranking SAW global. 5. Kirim hanya field whitelist (`PublicLaptopResource`): nama, vendor, spesifikasi, kategori/harga, segmen, label, alasan. **Tanpa SKU, skor, rank numerik, bobot, atau matriks.**
- Label: peringkat 1 = "Rekomendasi Utama", lainnya "Alternatif Sesuai Kebutuhan".
- Alasan dibuat dari data tersimpan, tidak boleh mengklaim hal yang tidak ada di data.
- Form GET (`/rekomendasi?min=&max=&keperluan=`).
- Hasil kosong: tampilkan filter terpilih, penjelasan, tombol ubah filter, input dipertahankan, saran rentang harga **dihitung dari data** (bukan ditulis tetap). Dilarang memperluas rentang atau mengganti segmen diam-diam. Bagian "Alternatif di luar preferensi" ditunda.
- Publik tidak boleh melihat nama metode AHP/SAW, matriks, bobot, normalisasi, rumus, atau skor, baik di tampilan maupun payload.

## 8. AHP

- Halaman "Perhitungan AHP". Matriks dinamis mengikuti kriteria aktif, **maksimal 10** (tabel RI). Diagonal 1; segitiga atas `<select>` skala Saaty (9..1 dan 1/2..1/9); segitiga bawah otomatis `1/a_ij` (server dan JS). Tombol "Simpan & Hitung AHP".
- Langkah yang ditampilkan: matriks + jumlah kolom, normalisasi + bobot prioritas + peringkat, weighted sum vector, consistency vector, lambda max, CI = (lambda max - n)/(n - 1), RI, CR = CI/RI, status.
- RI: n=1 0.00, 2 0.00, 3 0.58, 4 0.90, 5 1.12, 6 1.24, 7 1.32, 8 1.41, 9 1.45, 10 1.49. Konsisten bila CR <= 0,10; n = 1 dan 2 otomatis konsisten.
- Hasil tersimpan sebagai snapshot di `ahp_calculations` (kriteria, matriks, langkah, nilai konsistensi) dan `ahp_weights`. Hasil lama tidak berubah bila kriteria berubah.
- Pilihan awal form: "1" (sama penting) atau nilai perhitungan terakhir yang memakai kriteria yang sama.
- Semua hitungan di backend (`AhpService`).

## 9. Bobot

Tiga hal terpisah: **bobot hasil AHP** (arsip), **bobot aktif** (`weight_sets.is_active`, satu), **bobot manual** (input admin).
- Menghitung AHP tidak mengubah bobot aktif. Penerapan lewat tombol "Terapkan bobot AHP", hanya bila konsisten dan daftar kriterianya sama dengan kriteria aktif sekarang.
- Bobot manual: tidak negatif, setiap kriteria aktif terisi, total 1 (toleransi 0,0001), koma desimal diterima. Tombol "Normalisasi" hanya mengisi ulang form; "Simpan & aktifkan" menyimpan dan mengaktifkan.
- Riwayat bobot = seluruh `weight_sets` (sumber, waktu, pengguna, catatan, status aktif/arsip). Mengaktifkan ulang set lama belum tersedia.
- Bila kriteria aktif berubah, bobot aktif ditandai tidak cocok; perangkingan (Fase 5) harus menolak berjalan sampai bobot diatur ulang.backend (`AHPService`), hasil disimpan sebagai snapshot.



## 10. SAW

- **Satu perhitungan global** atas semua alternatif aktif dengan nilai lengkap. Pencarian publik memfilter hasil global per segmen dan harga (skor tidak dinormalisasi ulang per segmen).
- Benefit: r = x/max; cost: r = min/x; tangani nol, null, negatif. V = jumlah (w x r). Skor sama diberi rank sama dengan satu aturan konsisten.
- Simpan snapshot (bobot, matriks, alternatif), versi, dan fingerprint data untuk mendeteksi kedaluwarsa. Hasil lama tidak boleh tampil sebagai terbaru; publik tanpa hasil valid melihat pesan "rekomendasi sedang diperbarui".
- Hasil historis tidak berubah retroaktif.
## 11. Fitur admin

Login/logout, dashboard, profil, kriteria (+ pemetaan nilai), alternatif (CRUD, preview nilai, filter, sort, halaman), bobot, AHP, SAW, ranking, riwayat, import/export CSV dan XLSX, template import. **PDF tidak termasuk** (ditunda; lihat DECISIONS X-39).

### Import alternatif
- Format CSV (pemisah `;`, `,`, atau tab; UTF-8) dan XLSX; maksimal 2 MB dan 1000 baris. Baris header dicari di 10 baris pertama; nama kolom dikenali lewat alias.
- Alur: unggah -> pratinjau (ringkasan baru/perbarui/lewati/error, error per baris) -> konfirmasi. Tidak ada yang disimpan sebelum konfirmasi; konfirmasi memvalidasi ulang. Satu baris error membatalkan seluruh import (transaksi).
- Validasi: kolom wajib (Kode, Vendor, Nama Produk, SKU, Prosesor, RAM, Storage, GPU, Layar, Kategori Harga, Segmen Target), panjang, kode `[A-Za-z0-9._-]`, RAM/Storage (angka atau "16 GB"/"1 TB"), kategori harga harus ada di `price_category_maps` (nama panjang atau pendek), segmen harus salah satu dari lima, harga aktual angka, Aktif/Perlu Ditinjau Ya/Tidak, teks diawali `=` atau `@` ditolak, kode/SKU ganda dalam berkas, SKU milik kode lain.
- Kebijakan kode yang sudah ada dipilih admin per import: **Tolak** (awalan), **Lewati**, **Perbarui**. Kolom opsional kosong = tidak diubah (atau bawaan: aktif, tidak perlu ditinjau).
- Data janggal diimpor apa adanya; admin dapat menandainya lewat kolom Perlu Ditinjau/Catatan.
- Setelah impor, nilai kriteria dihitung ulang (`AlternativeValueService`; override manual dipertahankan); hasil SAW menjadi "Kedaluwarsa" bila data berubah.

### Export
- Alternatif (kolom sama dengan template, termasuk SKU; dapat diimpor kembali) dan Ranking (SAW terbaru + status). CSV (`;`, UTF-8 BOM) dan XLSX. Hanya admin. Teks berawalan `= + - @` dinetralkan pada CSV.

## 12. Keamanan

Hash facade, session regenerate saat login, invalidate saat logout, CSRF, middleware `admin`, rate limit login (5 percobaan per email+IP per menit, throttle tambahan di route), header keamanan, `Cache-Control: no-store` di halaman admin, `is_admin` tidak mass-assignable, SKU/catatan internal `$hidden` di model, endpoint export dilindungi.

## 13. UI/UX Retro Tech

Palet: Retro Cream #F4EBD0, Warm Paper #FFF8E7, Retro Orange #E07A3F, Burnt Orange #C65D35, Retro Teal #3D7A78, Deep Teal #245C5A, Dark Brown #2D2926, Muted Olive #8B8C55, Soft Gray #D8D0C2. Font: Space Grotesk (teks), JetBrains Mono (kode/metadata). Pusat gaya: `public/css/retro-tech.css`. Komponen `x-retro.*`. Responsif, aksesibel, tanpa animasi mengganggu.

## 14. Fase

1 Desain; 2 Setup + autentikasi + dashboard; 3 Database, kriteria, alternatif, seeder; 4 Bobot + AHP; 5 SAW + ranking + riwayat; 6 Import/export; 7 Landing + rekomendasi publik; 8 Pengujian akhir, keamanan, dokumentasi.

## 15. Kriteria penerimaan

- [ ] Admin dapat login, mengelola data, menjalankan AHP dan SAW, dan export.
- [ ] Pengunjung mencari rekomendasi tanpa login dengan filter harga dan segmen ketat.
- [ ] Hitungan AHP dan SAW sepenuhnya di backend.
- [ ] Bobot/skor internal dan SKU tidak terekspos ke publik.
- [ ] Riwayat perhitungan tidak berubah retroaktif.
- [ ] Tes otomatis mencakup autentikasi, middleware, CRUD, AHP, SAW, rekomendasi publik, import/export.


## 12. Fitur publik (Fase 7)

- Landing `/`: hero, form pencarian, cara menggunakan. Tanpa login. Tanpa istilah metode (AHP/SAW), bobot, skor, atau peringkat.
- Form: harga minimum dan maksimum (opsional, format Rupiah `5.000.000`), keperluan (wajib; lima segmen baku dalam kartu pilihan). Validasi di klien (`public-search.js`) dan server (`RecommendationRequest`): angka valid, min <= max, maksimum Rp 1.000.000.000, keperluan salah satu dari lima.
- Hasil `/rekomendasi`: maksimal 6 laptop (konfigurasi), label "Rekomendasi Utama" (skor tertinggi dalam hasil terfilter; seri keduanya) atau "Alternatif Sesuai Kebutuhan", spesifikasi, kategori harga + rentang, segmen, alasan singkat ("Unggul pada ...") dari data tersimpan.
- Sumber data: hanya run SAW terbaru yang masih valid; selain itu tampil "Rekomendasi sedang diperbarui".
- Filter: segmen sama persis (skor tetap skor global); harga = irisan rentang pengguna dengan interval kategori.
- Hasil kosong: filter terpilih, penjelasan, tombol "Ubah filter" (input dipertahankan), dan saran kategori harga yang benar-benar tersedia untuk keperluan itu (tautan; tidak otomatis).
- Privasi: data ke tampilan hanya lewat `PublicLaptopResource`; SKU, skor, peringkat, bobot, metode, status tinjauan, dan harga aktual tidak pernah dikirim.
- Admin: `/admin/price-categories` untuk meninjau dan mengubah interval (tanpa tumpang tindih; celah diperbolehkan dengan peringatan).
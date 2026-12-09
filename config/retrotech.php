<?php

return [
    'name' => 'SPK Laptop PT. SUMBERMULIA HASILGUNA',
    'tagline' => 'Rekomendasi laptop sesuai kebutuhanmu',

    // Zona waktu untuk TAMPILAN. Data disimpan dalam UTC sesuai konfigurasi Laravel.
    'timezone' => env('RETROTECH_TIMEZONE', 'Asia/Jakarta'),

    'login' => [
        'max_attempts' => 5,
        'decay_seconds' => 60,
    ],

    // Akun admin tunggal yang dibuat oleh AdminSeeder (tanpa manajemen admin).
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Akun pengguna standar yang dibuat oleh UserSeeder.
    'user' => [
        'name' => env('USER_NAME', 'Pengguna'),
        'email' => env('USER_EMAIL', 'user@spk.test'),
        'password' => env('USER_PASSWORD', 'password123'),
    ],
    // Pengaturan halaman publik (Fase 7).
    'public' => [
        'max_results' => 6,            // jumlah laptop maksimum yang ditampilkan per pencarian
        'hide_needs_review' => false,  // true = laptop bertanda "perlu ditinjau" tidak ditampilkan ke publik
        'reason_threshold' => 0.75,    // ambang nilai ternormalisasi untuk kalimat "Unggul pada ..."
    ],
];
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan penting: kategori harga dan kriteria harus ada sebelum alternatif.
        $this->call([
            AdminSeeder::class,
            UserSeeder::class,
            PriceCategorySeeder::class,
            CriteriaSeeder::class,
            AlternativeSeeder::class,
        ]);
    }
}
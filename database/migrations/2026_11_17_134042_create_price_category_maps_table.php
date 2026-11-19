<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_category_maps', function (Blueprint $table) {
            $table->id();
            $table->string('category', 100)->unique(); // teks persis seperti di data alternatif
            $table->string('name', 50);                // nama pendek, mis. "Mahal"
            // Interval [min_price, max_price): min inklusif, max eksklusif. max null = tanpa batas atas.
            $table->unsignedBigInteger('min_price')->default(0);
            $table->unsignedBigInteger('max_price')->nullable();
            $table->boolean('is_reviewed')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_category_maps');
    }
};
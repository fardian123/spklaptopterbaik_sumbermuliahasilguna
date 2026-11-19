<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alternatives', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('vendor', 100)->index();
            $table->string('product_title');
            $table->string('sku', 50)->unique();       // internal; tidak ditampilkan ke publik
            $table->string('processor', 100);
            $table->unsignedSmallInteger('ram_gb');
            $table->unsignedInteger('storage_gb');
            $table->string('gpu', 100);
            $table->string('screen', 100);
            $table->string('price_category', 100)->index();
            $table->unsignedBigInteger('actual_price')->nullable();
            $table->string('target_segment', 40)->index(); // nilai enum TargetSegment
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('needs_review')->default(false);
            $table->string('review_note')->nullable();
            $table->timestamps();

            $table->foreign('price_category')
                ->references('category')->on('price_category_maps')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alternatives');
    }
};
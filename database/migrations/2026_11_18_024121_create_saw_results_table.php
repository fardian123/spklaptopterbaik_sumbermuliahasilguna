<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saw_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saw_run_id')->constrained()->cascadeOnDelete();
            // nullOnDelete: menghapus alternatif tidak boleh merusak riwayat; identitas disalin di bawah (snapshot)
            $table->foreignId('alternative_id')->nullable()->constrained('alternatives')->nullOnDelete();
            $table->string('alternative_code', 30);
            $table->string('vendor');
            $table->string('product_title');
            $table->string('target_segment', 60);
            $table->string('price_category');
            $table->boolean('needs_review')->default(false);
            $table->unsignedInteger('rank');
            $table->decimal('score', 10, 8);
            $table->index(['saw_run_id', 'rank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saw_results');
    }
};
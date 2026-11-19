<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weight_set_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weight_set_id')->constrained()->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('criteria')->restrictOnDelete();
            $table->decimal('weight', 10, 8);
            $table->unique(['weight_set_id', 'criterion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weight_set_items');
    }
};
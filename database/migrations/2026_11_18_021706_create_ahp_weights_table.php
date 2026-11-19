<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ahp_weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ahp_calculation_id')->constrained()->cascadeOnDelete();
            // restrict: kriteria yang dipakai riwayat tidak boleh terhapus
            $table->foreignId('criterion_id')->constrained('criteria')->restrictOnDelete();
            $table->decimal('weight', 10, 8);
            $table->unsignedSmallInteger('rank');
            $table->unique(['ahp_calculation_id', 'criterion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ahp_weights');
    }
};
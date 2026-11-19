<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saw_result_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saw_result_id')->constrained()->cascadeOnDelete();
            // restrict: selaras Criterion::canBeDeleted()
            $table->foreignId('criterion_id')->constrained('criteria')->restrictOnDelete();
            $table->decimal('value', 10, 2);       // x_ij
            $table->decimal('normalized', 10, 8);  // r_ij
            $table->decimal('weighted', 10, 8);    // w_j * r_ij
            $table->unique(['saw_result_id', 'criterion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saw_result_details');
    }
};
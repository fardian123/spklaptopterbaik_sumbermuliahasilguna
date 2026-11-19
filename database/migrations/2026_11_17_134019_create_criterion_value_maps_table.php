<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('criterion_value_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('criterion_id')->constrained('criteria')->cascadeOnDelete();
            $table->string('match_type', 10);              // exact | min
            $table->string('match_text', 150)->nullable(); // untuk exact
            $table->decimal('match_number', 12, 2)->nullable(); // untuk min (ambang)
            $table->decimal('score', 8, 2);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['criterion_id', 'match_text']);
            $table->unique(['criterion_id', 'match_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('criterion_value_maps');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ahp_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('criteria_count');
            $table->json('criteria');   // snapshot [{id, code, name}] sesuai urutan matriks
            $table->json('matrix');     // matriks perbandingan berpasangan n x n
            $table->json('steps');      // jumlah kolom, normalisasi, bobot, weighted sum, consistency vector
            $table->decimal('lambda_max', 12, 8);
            $table->decimal('ci', 12, 8);
            $table->decimal('ri', 5, 2);
            $table->decimal('cr', 12, 8);
            $table->boolean('is_consistent');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ahp_calculations');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saw_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('weight_set_id')->nullable()->constrained('weight_sets')->nullOnDelete();
            $table->char('data_fingerprint', 64)->index();
            $table->unsignedInteger('alternatives_count');
            $table->unsignedInteger('excluded_count')->default(0);
            $table->json('criteria');   // snapshot [{id, code, name, type, weight, max, min}]
            $table->json('excluded');   // alternatif aktif yang dikecualikan [{code, vendor, product_title, missing}]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saw_runs');
    }
};
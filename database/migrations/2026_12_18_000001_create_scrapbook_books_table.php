<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrapbook_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('drama_id')->nullable()->constrained('dramas')->nullOnDelete();
            $table->string('title', 200);
            $table->string('subtitle', 300)->nullable();
            $table->string('cover_theme', 40)->default('rose-linen');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scrapbook_books');
    }
};

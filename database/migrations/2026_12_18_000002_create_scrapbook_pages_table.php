<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrapbook_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scrapbook_book_id')->constrained('scrapbook_books')->cascadeOnDelete();
            $table->unsignedInteger('page_number')->default(1);
            $table->string('title', 200)->nullable();
            $table->string('paper_theme', 40)->default('cream-paper');
            $table->json('items')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scrapbook_pages');
    }
};

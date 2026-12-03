<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('osts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('drama_id')->nullable()->constrained('dramas')->nullOnDelete();
            $table->string('title', 200);
            $table->string('chinese_title', 200)->nullable();
            $table->string('artist', 160);
            $table->string('mood', 80)->nullable();
            $table->text('lyrics_snippet')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('osts');
    }
};

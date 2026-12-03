<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dramas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('english_title', 200);
            $table->string('original_title', 200)->nullable();
            $table->string('chinese_title', 200)->nullable();
            $table->string('poster_path')->nullable();
            $table->string('banner_path')->nullable();
            $table->text('synopsis')->nullable();
            $table->unsignedSmallInteger('release_year')->nullable();
            $table->string('setting', 40)->default('Historical');
            $table->string('director', 160)->nullable();
            $table->string('platform', 100)->nullable();
            $table->unsignedSmallInteger('total_episodes')->nullable();
            $table->json('poster_palette')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dramas');
    }
};

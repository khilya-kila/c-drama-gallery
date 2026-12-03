<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('drama_id')->constrained('dramas')->cascadeOnDelete();
            $table->string('status', 32)->default('plan_to_watch');
            $table->unsignedInteger('watched_episodes')->default(0);
            $table->boolean('is_favorite')->default(false);
            $table->text('personal_notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'drama_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_entries');
    }
};

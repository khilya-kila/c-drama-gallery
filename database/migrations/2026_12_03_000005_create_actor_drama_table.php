<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actor_drama', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->constrained('actors')->cascadeOnDelete();
            $table->foreignId('drama_id')->constrained('dramas')->cascadeOnDelete();
            $table->string('character_name', 160)->nullable();
            $table->string('role_type', 40)->default('lead');
            $table->timestamps();

            $table->unique(['actor_id', 'drama_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actor_drama');
    }
};

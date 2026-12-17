<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actor_photos', function (Blueprint $table) {
            $table->text('path')->change();
        });

        Schema::table('actors', function (Blueprint $table) {
            $table->text('avatar_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('actor_photos', function (Blueprint $table) {
            $table->string('path')->change();
        });

        Schema::table('actors', function (Blueprint $table) {
            $table->string('avatar_path')->nullable()->change();
        });
    }
};

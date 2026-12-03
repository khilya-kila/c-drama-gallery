<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drama_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::table('dramas', function (Blueprint $table) {
            $table->string('setting', 80)->nullable()->default('Historical')->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drama_settings');
    }
};

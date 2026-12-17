<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actor_photos', function (Blueprint $table) {
            $table->string('media_type', 16)->default('image')->after('path');
            $table->string('layout_size', 20)->default('portrait')->after('caption');
        });
    }

    public function down(): void
    {
        Schema::table('actor_photos', function (Blueprint $table) {
            $table->dropColumn(['media_type', 'layout_size']);
        });
    }
};

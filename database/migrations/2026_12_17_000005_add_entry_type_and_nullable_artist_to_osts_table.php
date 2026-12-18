<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('osts', function (Blueprint $table) {
            $table->string('entry_type', 20)->default('track')->after('drama_id');
            $table->string('artist', 160)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('osts')->whereNull('artist')->update(['artist' => 'Various Artists']);

        Schema::table('osts', function (Blueprint $table) {
            $table->dropColumn('entry_type');
            $table->string('artist', 160)->nullable(false)->change();
        });
    }
};

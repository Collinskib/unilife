<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('cover_video')->nullable()->after('gallery_images');
        });

        Schema::table('listings', function (Blueprint $table) {
            $table->string('cover_video')->nullable()->after('images');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('cover_video');
        });

        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn('cover_video');
        });
    }
};

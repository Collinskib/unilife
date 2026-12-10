<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_visits', function (Blueprint $table) {
            $table->unsignedInteger('pageviews')->default(1)->after('landing_path');
            $table->string('last_path', 512)->nullable()->after('pageviews');
        });
    }

    public function down(): void
    {
        Schema::table('seo_visits', function (Blueprint $table) {
            $table->dropColumn(['pageviews', 'last_path']);
        });
    }
};

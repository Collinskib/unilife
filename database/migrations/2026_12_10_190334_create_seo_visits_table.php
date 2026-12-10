<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_visits', function (Blueprint $table) {
            $table->id();
            $table->string('session_hash', 64)->index();
            $table->string('landing_path', 512);
            $table->string('content_type', 60)->index();
            $table->foreignId('university_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 30)->index();
            $table->string('search_engine', 40)->nullable();
            $table->string('referrer_host')->nullable();
            $table->string('utm_source')->nullable();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable();
            $table->foreignId('converted_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('converted_at')->nullable();
            $table->timestamps();

            $table->index(['created_at', 'channel']);
            $table->index(['landing_path', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_visits');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->string('type')->default('product')->index()->after('user_id'); // product|service|housing
            $table->string('price_unit')->nullable()->after('price'); // fixed|hour|session|month|week|semester
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'price_unit']);
        });
    }
};

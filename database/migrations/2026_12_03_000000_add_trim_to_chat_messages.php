<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->float('trim_start')->nullable()->after('view_once');
            $table->float('trim_end')->nullable()->after('trim_start');
        });

        Schema::table('event_messages', function (Blueprint $table) {
            $table->float('trim_start')->nullable()->after('attachment_kind');
            $table->float('trim_end')->nullable()->after('trim_start');
        });
    }

    public function down(): void
    {
        Schema::table('messages', fn (Blueprint $t) => $t->dropColumn(['trim_start', 'trim_end']));
        Schema::table('event_messages', fn (Blueprint $t) => $t->dropColumn(['trim_start', 'trim_end']));
    }
};

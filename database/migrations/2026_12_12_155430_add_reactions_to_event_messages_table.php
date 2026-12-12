<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Same shape as DM reactions: emoji → array of user ids as a JSON map on the
// message itself. Group volume is still tiny, so a separate table would only
// add joins for no gain.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_messages', function (Blueprint $table) {
            $table->json('reactions')->nullable()->after('reply_to');
        });
    }

    public function down(): void
    {
        Schema::table('event_messages', fn (Blueprint $t) => $t->dropColumn('reactions'));
    }
};

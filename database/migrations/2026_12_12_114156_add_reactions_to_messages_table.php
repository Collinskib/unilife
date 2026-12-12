<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// WhatsApp-style reactions: emoji → array of user ids, stored as a JSON map
// on the message itself. Volume is tiny (a handful per message at most) so a
// separate table would only add joins for no gain.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->json('reactions')->nullable()->after('reply_to');
        });
    }

    public function down(): void
    {
        Schema::table('messages', fn (Blueprint $t) => $t->dropColumn('reactions'));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Per-user "delete chat" markers: a DM is hidden from the conversation list
// once chat_deleted_at passes its latest message; an event group chat is
// hidden once hidden_at passes its latest message. New messages resurface it.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversation_user', function (Blueprint $table) {
            $table->timestamp('chat_deleted_at')->nullable()->after('typing_at');
        });
        Schema::table('event_chat_state', function (Blueprint $table) {
            $table->timestamp('hidden_at')->nullable()->after('last_read_id');
        });
    }

    public function down(): void
    {
        Schema::table('conversation_user', fn (Blueprint $t) => $t->dropColumn('chat_deleted_at'));
        Schema::table('event_chat_state', fn (Blueprint $t) => $t->dropColumn('hidden_at'));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('attachment_name')->nullable()->after('attachment');
            $table->string('attachment_kind', 10)->nullable()->after('attachment_name');
            $table->boolean('view_once')->default(false)->after('attachment_kind');
            $table->timestamp('consumed_at')->nullable()->after('view_once');
            $table->timestamp('delivered_at')->nullable()->after('consumed_at');
            $table->timestamp('read_at')->nullable()->after('delivered_at');
            $table->timestamp('edited_at')->nullable()->after('read_at');
            $table->timestamp('deleted_at')->nullable()->after('edited_at');
            $table->string('hidden_for')->nullable()->after('deleted_at');
            $table->foreignId('reply_to')->nullable()->after('hidden_for')->constrained('messages')->nullOnDelete();
            $table->index(['conversation_id', 'id']);
        });

        Schema::table('conversation_user', function (Blueprint $table) {
            $table->timestamp('typing_at')->nullable()->after('last_read_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_seen_at')->nullable()->after('remember_token');
        });

        Schema::create('event_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('body', 1000)->default('');
            $table->string('attachment')->nullable();
            $table->string('attachment_name')->nullable();
            $table->string('attachment_kind', 10)->nullable();
            $table->boolean('pinned')->default(false);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->index(['event_id', 'id']);
        });

        Schema::create('event_chat_state', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('muted')->default(false);
            $table->unsignedBigInteger('last_read_id')->default(0);
            $table->primary(['event_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_chat_state');
        Schema::dropIfExists('event_messages');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('last_seen_at'));
        Schema::table('conversation_user', fn (Blueprint $t) => $t->dropColumn('typing_at'));
        Schema::table('messages', function (Blueprint $t) {
            $t->dropConstrainedForeignId('reply_to');
            $t->dropColumn(['attachment_name', 'attachment_kind', 'view_once', 'consumed_at',
                'delivered_at', 'read_at', 'edited_at', 'deleted_at', 'hidden_for']);
        });
    }
};

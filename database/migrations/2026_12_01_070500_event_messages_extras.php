<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_messages', function (Blueprint $table) {
            $table->timestamp('edited_at')->nullable()->after('deleted_at');
            $table->string('hidden_for')->nullable()->after('edited_at');
            $table->foreignId('reply_to')->nullable()->after('hidden_for')->constrained('event_messages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('event_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reply_to');
            $table->dropColumn(['edited_at', 'hidden_for']);
        });
    }
};

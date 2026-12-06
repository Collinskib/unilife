<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_answers', function (Blueprint $table) {
            $table->unsignedInteger('downvote_count')->default(0)->after('upvote_count');
        });
        Schema::table('study_answer_votes', function (Blueprint $table) {
            $table->tinyInteger('direction')->default(1)->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('study_answers', function (Blueprint $table) {
            $table->dropColumn('downvote_count');
        });
        Schema::table('study_answer_votes', function (Blueprint $table) {
            $table->dropColumn('direction');
        });
    }
};

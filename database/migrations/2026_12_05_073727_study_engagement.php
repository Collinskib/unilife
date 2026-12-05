<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_groups', function (Blueprint $table) {
            $table->string('cover_image')->nullable()->after('description');
        });

        Schema::table('study_questions', function (Blueprint $table) {
            $table->unsignedInteger('like_count')->default(0)->after('subject');
            $table->timestamp('closed_at')->nullable()->after('like_count');
        });

        Schema::table('study_answers', function (Blueprint $table) {
            $table->unsignedInteger('upvote_count')->default(0)->after('body');
        });

        Schema::create('study_question_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['study_question_id', 'user_id']);
        });

        Schema::create('study_answer_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_answer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['study_answer_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_answer_votes');
        Schema::dropIfExists('study_question_likes');

        Schema::table('study_answers', function (Blueprint $table) {
            $table->dropColumn('upvote_count');
        });

        Schema::table('study_questions', function (Blueprint $table) {
            $table->dropColumn(['like_count', 'closed_at']);
        });

        Schema::table('study_groups', function (Blueprint $table) {
            $table->dropColumn('cover_image');
        });
    }
};

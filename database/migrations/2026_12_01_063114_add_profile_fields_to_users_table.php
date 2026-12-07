<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('phone')->nullable()->after('email');
            $table->foreignId('university_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('county_id')->nullable()->constrained()->nullOnDelete();
            $table->string('course')->nullable();
            $table->unsignedTinyInteger('year_of_study')->nullable();
            $table->string('gender')->nullable();
            $table->string('bio', 500)->nullable();
            $table->string('fun_fact')->nullable();
            $table->string('interests')->nullable();
            $table->string('avatar')->nullable();
            $table->string('cover_photo')->nullable();
            $table->string('role')->default('student'); // student|admin
            $table->boolean('is_verified')->default(false);
            $table->string('profile_visibility')->default('public'); // public|university|private
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('university_id');
            $table->dropConstrainedForeignId('campus_id');
            $table->dropConstrainedForeignId('county_id');
            $table->dropColumn(['username', 'phone', 'course', 'year_of_study', 'gender', 'bio', 'fun_fact', 'interests', 'avatar', 'cover_photo', 'role', 'is_verified', 'profile_visibility']);
        });
    }
};

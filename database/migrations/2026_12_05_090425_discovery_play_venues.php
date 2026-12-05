<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('university_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('venue_id')->nullable()->after('venue')->constrained()->nullOnDelete();
            $table->boolean('is_editors_pick')->default(false)->after('status');
        });

        $now = now();
        $venues = [
            ['name' => 'Carnivore Grounds', 'location' => 'Langata, Nairobi', 'description' => 'Kenya\'s famous eat-all-you-can wildlife restaurant — giraffes, zebras and more roam the dining area.', 'is_featured' => true],
            ['name' => 'Two Rivers Mall', 'location' => 'Limuru Road, Nairobi', 'description' => 'East Africa\'s largest mall — dining, movies, bowling and a huge outdoor events space.', 'is_featured' => true],
            ['name' => 'Westlands', 'location' => 'Westlands, Nairobi', 'description' => 'The city\'s nightlife and restaurant strip — rooftop bars, clubs and late-night eats.', 'is_featured' => true],
            ['name' => 'KICC Gardens', 'location' => 'Harambee Avenue, Nairobi', 'description' => 'Kenya\'s iconic convention centre — concerts, expos and public events in the heart of the city.', 'is_featured' => true],
            ['name' => 'Uhuru Park', 'location' => 'City Centre, Nairobi', 'description' => 'The people\'s park — free concerts, picnics and weekend gatherings in the CBD.', 'is_featured' => false],
            ['name' => 'Nairobi National Museum', 'location' => 'Museum Hill, Nairobi', 'description' => 'Culture, history and science exhibitions — great for low-budget educational outings.', 'is_featured' => false],
            ['name' => 'Giraffe Centre', 'location' => 'Langata, Nairobi', 'description' => 'Feed and learn about Rothschild giraffes up close — a classic student trip.', 'is_featured' => false],
            ['name' => 'Nairobi National Park', 'location' => 'Kikuyu, Nairobi', 'description' => 'Wildlife safari minutes from the city — game drives, picnics and camping.', 'is_featured' => false],
        ];
        DB::table('venues')->insert(array_map(fn ($v) => $v + [
            'university_id' => null,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $venues));
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('venue_id');
            $table->dropColumn('is_editors_pick');
        });
        Schema::dropIfExists('venues');
    }
};

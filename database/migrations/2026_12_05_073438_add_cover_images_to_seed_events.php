<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $covers = [
            'Campus Open Mic' => 'images/events/open-mic.jpg',
            'Intercampus Football Tournament' => 'images/events/football.jpg',
            'Tech Career Fair 2026' => 'images/events/career-fair.jpg',
            'MMUST Tamasha Cultural Festival' => 'images/events/tamasha.jpg',
            'Startup Weekend Nairobi' => 'images/events/startup.jpg',
            'Bible Study & Worship Evening' => 'images/events/worship.jpg',
            'Naivasha Road Trip' => 'images/events/naivasha.jpg',
        ];

        foreach ($covers as $title => $cover) {
            DB::table('events')
                ->where('title', $title)
                ->whereNull('cover_image')
                ->update(['cover_image' => $cover]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('events')
            ->whereIn('cover_image', [
                'images/events/open-mic.jpg',
                'images/events/football.jpg',
                'images/events/career-fair.jpg',
                'images/events/tamasha.jpg',
                'images/events/startup.jpg',
                'images/events/worship.jpg',
                'images/events/naivasha.jpg',
            ])
            ->update(['cover_image' => null]);
    }
};

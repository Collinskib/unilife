<?php

use App\Models\Campus;
use App\Models\University;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that carry a nullable university_id foreign key.
     * References are re-pointed before the stale rows are deleted.
     */
    private const UNIVERSITY_REF_TABLES = [
        'users',
        'events',
        'listings',
        'study_groups',
        'venues',
        'seo_visits',
    ];

    public function up(): void
    {
        // "Embu University" was the wrong legal name — the correct row is
        // "University of Embu". Re-point everything, then drop the stale row.
        $this->mergeUniversity('Embu University', 'University of Embu', 'UoEm', 'Embu', [
            'Main Campus' => 'Main Campus',
        ]);

        // "Maseno University Kisumu Campus" was never a separate university —
        // it is the Kisumu City Campus of Maseno University.
        $this->mergeUniversity('Maseno University Kisumu Campus', 'Maseno University', 'Maseno', 'Kisumu', [
            'Kisumu' => 'Kisumu City Campus',
            'Main Campus' => 'Kisumu City Campus',
        ]);

        // "Kenyatta University of Business and Technology" is not a real
        // chartered institution. Nothing to re-point to; the nullOnDelete
        // foreign keys detach dependent rows automatically.
        University::where('name', 'Kenyatta University of Business and Technology')->delete();
    }

    public function down(): void
    {
        // Recreate the removed rows (without their original associations).
        University::firstOrCreate(['name' => 'Embu University'], ['short_name' => 'Embu']);
        University::firstOrCreate(['name' => 'Maseno University Kisumu Campus'], ['short_name' => 'Maseno KSM']);
        University::firstOrCreate(['name' => 'Kenyatta University of Business and Technology'], ['short_name' => 'KUBT']);
    }

    /**
     * Move every reference from a stale university row onto the correct one,
     * remap its campuses by name, then delete the stale row.
     *
     * @param  array<string, string>  $campusMap  old campus name => correct campus name
     */
    private function mergeUniversity(string $staleName, string $correctName, string $correctShort, string $correctCounty, array $campusMap): void
    {
        $stale = University::where('name', $staleName)->first();

        if (! $stale) {
            return;
        }

        $countyId = DB::table('counties')->where('name', $correctCounty)->value('id');
        $correct = University::firstOrCreate(
            ['name' => $correctName],
            ['short_name' => $correctShort, 'county_id' => $countyId]
        );

        foreach (self::UNIVERSITY_REF_TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'university_id')) {
                DB::table($table)->where('university_id', $stale->id)->update(['university_id' => $correct->id]);
            }
        }

        // Remap campuses so users keep a meaningful campus instead of being
        // nulled when the cascade removes the stale university's campuses.
        foreach ($stale->campuses as $staleCampus) {
            $targetName = $campusMap[$staleCampus->name] ?? 'Main Campus';
            $targetCampus = Campus::firstOrCreate(['university_id' => $correct->id, 'name' => $targetName]);

            if (Schema::hasTable('users') && Schema::hasColumn('users', 'campus_id')) {
                DB::table('users')->where('campus_id', $staleCampus->id)->update(['campus_id' => $targetCampus->id]);
            }
        }

        $stale->delete();
    }
};

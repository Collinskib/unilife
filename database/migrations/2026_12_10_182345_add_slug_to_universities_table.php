<?php

use App\Support\UniversitySlugs;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('short_name');
        });

        $used = [];
        foreach (DB::table('universities')->orderBy('id')->get() as $university) {
            $base = UniversitySlugs::base($university->name, $university->short_name);
            $slug = $base;
            $i = 2;
            while (isset($used[$slug])) {
                $slug = $base.'-'.$i++;
            }
            $used[$slug] = true;
            DB::table('universities')->where('id', $university->id)->update(['slug' => $slug]);
        }

        Schema::table('universities', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};

<?php

namespace App\Console\Commands;

use App\Models\SeoVisit;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('seo:report {--days=28 : Number of trailing days to include}')]
#[Description('Report first-party organic traffic, landing pages and registration conversions')]
class SeoReport extends Command
{
    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $since = now()->subDays($days);
        $base = SeoVisit::where('created_at', '>=', $since);

        $this->info("UniLife SEO report: {$since->toDateString()} to ".now()->toDateString());
        $this->line('First-party data only; no IP addresses or user agents are stored.');
        $this->newLine();

        $channels = (clone $base)
            ->select('channel', DB::raw('sum(pageviews) as pageviews'), DB::raw('count(distinct session_hash) as visitors'), DB::raw('count(converted_user_id) as registrations'))
            ->groupBy('channel')
            ->orderByDesc('visitors')
            ->get();
        $this->table(['Channel', 'Visitors', 'Pageviews', 'Registrations', 'Conversion'], $channels->map(fn ($row) => [
            $row->channel,
            $row->visitors,
            $row->pageviews,
            $row->registrations,
            $row->visitors ? number_format($row->registrations / $row->visitors * 100, 1).'%' : '0%',
        ]));

        $organic = (clone $base)->where('channel', 'organic');
        $organicVisitors = (clone $organic)->distinct('session_hash')->count('session_hash');
        $organicRegistrations = (clone $organic)->whereNotNull('converted_user_id')->count();
        $this->info('Organic search summary');
        $this->line('Visitors: '.$organicVisitors);
        $this->line('Registrations: '.$organicRegistrations);
        $this->line('Registration conversion rate: '.($organicVisitors ? number_format($organicRegistrations / $organicVisitors * 100, 2).'%' : '0%'));
        $this->newLine();

        $pages = (clone $organic)
            ->select('landing_path', DB::raw('sum(pageviews) as pageviews'), DB::raw('count(distinct session_hash) as visitors'), DB::raw('count(converted_user_id) as registrations'))
            ->groupBy('landing_path')
            ->orderByDesc('visitors')
            ->limit(20)
            ->get();
        $this->table(['Organic landing page', 'Visitors', 'Pageviews', 'Registrations'], $pages->map(fn ($row) => [
            $row->landing_path,
            $row->visitors,
            $row->pageviews,
            $row->registrations,
        ]));

        $universities = (clone $organic)
            ->whereNotNull('university_id')
            ->select('university_id', DB::raw('count(distinct session_hash) as visitors'), DB::raw('count(converted_user_id) as registrations'))
            ->groupBy('university_id')
            ->orderByDesc('visitors')
            ->with('university')
            ->limit(20)
            ->get();
        if ($universities->isNotEmpty()) {
            $this->table(['University landing page', 'Organic visitors', 'Registrations'], $universities->map(fn ($row) => [
                $row->university?->name ?? 'Unknown',
                $row->visitors,
                $row->registrations,
            ]));
        }

        $this->line('Non-branded query traffic requires Google Search Console. Use scripts/google-seo.sh gsc after granting the service account access.');

        return self::SUCCESS;
    }
}

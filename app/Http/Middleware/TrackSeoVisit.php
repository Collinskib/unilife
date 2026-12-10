<?php

namespace App\Http\Middleware;

use App\Models\SeoVisit;
use App\Models\University;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackSeoVisit
{
    private const SEARCH_ENGINES = [
        'google.' => 'Google',
        'bing.com' => 'Bing',
        'duckduckgo.com' => 'DuckDuckGo',
        'yahoo.' => 'Yahoo',
        'ecosia.org' => 'Ecosia',
        'search.brave.com' => 'Brave Search',
    ];

    private const SOCIAL_HOSTS = [
        'facebook.com', 'instagram.com', 'twitter.com', 'x.com', 'tiktok.com',
        'linkedin.com', 'whatsapp.com', 't.me', 'youtube.com',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldTrack($request, $response)) {
            $this->record($request);
        }

        return $response;
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true) || $response->getStatusCode() !== 200) {
            return false;
        }
        if (! str_contains((string) $response->headers->get('content-type'), 'text/html')) {
            return false;
        }

        $agent = Str::lower((string) $request->userAgent());

        return ! preg_match('/bot|crawler|spider|slurp|facebookexternalhit|headlesschrome|lighthouse|pagespeed|pingdom|uptime|curl|wget|python-requests|httpie/i', $agent);
    }

    private function record(Request $request): void
    {
        $referrerHost = $this->referrerHost($request);
        [$channel, $searchEngine] = $this->channel($request, $referrerHost);
        [$contentType, $universityId] = $this->contentType($request);
        $sessionId = $request->hasSession() ? $request->session()->getId() : '';

        if ($sessionId === '') {
            return;
        }

        try {
            $currentPath = '/'.ltrim($request->path(), '/');
            $existingVisitId = $request->session()->get('seo_visit_id');
            if ($existingVisitId && $visit = SeoVisit::find($existingVisitId)) {
                $visit->increment('pageviews');
                $visit->forceFill(['last_path' => $currentPath])->save();

                return;
            }

            $visit = SeoVisit::create([
                'session_hash' => hash_hmac('sha256', $sessionId, (string) config('app.key')),
                'landing_path' => $currentPath,
                'last_path' => $currentPath,
                'content_type' => $contentType,
                'university_id' => $universityId,
                'channel' => $channel,
                'search_engine' => $searchEngine,
                'referrer_host' => $referrerHost,
                'utm_source' => Str::limit((string) $request->query('utm_source', ''), 120, ''),
                'utm_medium' => Str::limit((string) $request->query('utm_medium', ''), 120, ''),
                'utm_campaign' => Str::limit((string) $request->query('utm_campaign', ''), 120, ''),
            ]);
        } catch (\Throwable) {
            return;
        }

        $request->session()->put('seo_visit_id', $visit->id);
    }

    private function referrerHost(Request $request): ?string
    {
        $referrer = (string) $request->headers->get('referer', '');
        if ($referrer === '') {
            return null;
        }
        $host = parse_url($referrer, PHP_URL_HOST);

        return $host ? Str::lower($host) : null;
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function channel(Request $request, ?string $host): array
    {
        $utmMedium = Str::lower((string) $request->query('utm_medium', ''));
        $utmSource = Str::lower((string) $request->query('utm_source', ''));
        $engine = $this->searchEngine($host) ?: $this->searchEngine($utmSource);

        if ($engine || in_array($utmMedium, ['organic', 'organicsearch'], true)) {
            return ['organic', $engine ?: 'Unknown search'];
        }
        if (! $host || $host === $request->getHost() || Str::endsWith($host, '.unilife.co.ke') || $host === 'unilife.co.ke') {
            return [$host ? 'internal' : 'direct', null];
        }
        foreach (self::SOCIAL_HOSTS as $social) {
            if ($host === $social || Str::endsWith($host, '.'.$social)) {
                return ['social', null];
            }
        }

        return ['referral', null];
    }

    private function searchEngine(?string $host): ?string
    {
        if (! $host) {
            return null;
        }
        foreach (self::SEARCH_ENGINES as $needle => $name) {
            if (str_contains($host, $needle)) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @return array{0: string, 1: ?int}
     */
    private function contentType(Request $request): array
    {
        $path = '/'.ltrim($request->path(), '/');
        if ($path === '/') {
            return ['home', null];
        }
        if (preg_match('#^/universities/([^/]+)/events$#', $path, $match)) {
            return ['university_events', $this->universityId($match[1])];
        }
        if (preg_match('#^/universities/([^/]+)/marketplace$#', $path, $match)) {
            return ['university_marketplace', $this->universityId($match[1])];
        }
        if (preg_match('#^/universities/([^/]+)$#', $path, $match)) {
            return ['university', $this->universityId($match[1])];
        }
        if ($path === '/universities') {
            return ['universities_index', null];
        }
        if (str_starts_with($path, '/student-guides/')) {
            return ['guide', null];
        }
        if ($path === '/student-guides') {
            return ['guides_index', null];
        }
        if (str_starts_with($path, '/campus-events/')) {
            return ['event', null];
        }
        if ($path === '/campus-events') {
            return ['events_index', null];
        }
        if (str_starts_with($path, '/marketplace/category/')) {
            return ['marketplace_category', null];
        }
        if (str_starts_with($path, '/marketplace/')) {
            return ['listing', null];
        }
        if ($path === '/marketplace') {
            return ['marketplace_index', null];
        }
        if (str_starts_with($path, '/tools/')) {
            return ['tool', null];
        }
        if ($path === '/tools') {
            return ['tools_index', null];
        }

        return ['other_public', null];
    }

    private function universityId(string $slug): ?int
    {
        return University::where('slug', $slug)->value('id');
    }
}

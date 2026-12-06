<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class LinkPreviewController extends Controller
{
    /**
     * GET /api/link-preview?url=…
     * Fetches Open Graph metadata for a chat link so clients can render a
     * preview card. Cached for a day; SSRF-guarded to public http(s) hosts.
     */
    public function show(Request $request): JsonResponse
    {
        $url = (string) $request->query('url', '');
        abort_unless($this->isSafeUrl($url), 422);

        $key = 'linkprev:'.sha1($url);
        $data = Cache::remember($key, now()->addDay(), fn () => $this->fetch($url));

        return response()->json($data ?? ['url' => $url]);
    }

    private function isSafeUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return false;
        }
        $host = $parts['host'] ?? '';
        if ($host === '' || Str::endsWith(strtolower($host), '.local') || strtolower($host) === 'localhost') {
            return false;
        }
        // Resolve and reject private/reserved targets (SSRF guard).
        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        } else {
            $resolved = @gethostbynamel($host);
            if ($resolved === false) {
                return false;
            }
            $ips = $resolved;
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }

    private function fetch(string $url): ?array
    {
        $ctx = stream_context_create(['http' => [
            'timeout' => 6, 'follow_location' => 3, 'max_redirects' => 3,
            'user_agent' => 'UniLifeBot/1.0 (+https://unilife.co.ke)',
            'header' => "Accept: text/html\r\n",
        ], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);

        $html = @file_get_contents($url, false, $ctx, 0, 512 * 1024);
        if ($html === false || strlen($html) < 50) {
            return null;
        }

        $meta = $this->parseMeta($html);
        $title = $meta['og:title'] ?? $this->titleTag($html) ?? parse_url($url, PHP_URL_HOST);
        if (! $title) {
            return null;
        }

        $image = $meta['og:image'] ?? null;
        if ($image && ! str_starts_with($image, 'http')) {
            $image = rtrim((string) parse_url($url, PHP_URL_SCHEME).'://'.parse_url($url, PHP_URL_HOST), '/').'/'.ltrim($image, '/');
        }

        return [
            'url' => $url,
            'title' => Str::limit(html_entity_decode($title, ENT_QUOTES), 120),
            'description' => isset($meta['og:description']) ? Str::limit(html_entity_decode($meta['og:description'], ENT_QUOTES), 200) : null,
            'image' => $image,
            'site' => parse_url($url, PHP_URL_HOST),
        ];
    }

    private function parseMeta(string $html): array
    {
        $out = [];
        if (preg_match_all('/<meta\s+[^>]*>/i', $html, $tags)) {
            foreach ($tags[0] as $tag) {
                $prop = $this->attr($tag, 'property') ?? $this->attr($tag, 'name') ?? $this->attr($tag, 'itemprop');
                $content = $this->attr($tag, 'content');
                if ($prop && $content !== null) {
                    $key = strtolower($prop);
                    if (in_array($key, ['og:title', 'og:description', 'og:image', 'twitter:title', 'twitter:description', 'twitter:image', 'description'], true) && ! isset($out[$key])) {
                        $out[$key] = html_entity_decode($content, ENT_QUOTES);
                    }
                }
            }
        }
        // twitter:* fall back to og:*
        foreach (['title' => 'twitter:title', 'description' => 'twitter:description', 'image' => 'twitter:image'] as $og => $tw) {
            if (! isset($out["og:$og"]) && isset($out[$tw])) {
                $out["og:$og"] = $out[$tw];
            }
        }

        return $out;
    }

    private function attr(string $tag, string $name): ?string
    {
        return preg_match('/'.$name.'\s*=\s*["\']([^"\']*)["\']/i', $tag, $m) ? $m[1] : null;
    }

    private function titleTag(string $html): ?string
    {
        return preg_match('/<title[^>]*>([^<]+)<\/title>/i', $html, $m) ? trim($m[1]) : null;
    }
}

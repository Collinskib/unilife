<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UpdateLastSeen
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && (! $user->last_seen_at || $user->last_seen_at < now()->subSeconds(45))) {
            $user->last_seen_at = now();
            $user->saveQuietly();
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class TrackUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && Schema::hasColumn('users', 'last_seen_at')) {
            $lastSeenAt = $user->last_seen_at;

            if (! $lastSeenAt || $lastSeenAt->lt(now()->subSeconds(60))) {
                $seenAt = now();

                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['last_seen_at' => $seenAt]);

                $user->forceFill(['last_seen_at' => $seenAt]);
            }
        }

        return $next($request);
    }
}

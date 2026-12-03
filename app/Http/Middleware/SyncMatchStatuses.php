<?php

namespace App\Http\Middleware;

use App\Models\MatchSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SyncMatchStatuses
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            MatchSession::syncStatuses();
        }

        return $next($request);
    }
}

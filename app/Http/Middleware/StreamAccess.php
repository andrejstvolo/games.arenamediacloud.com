<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StreamAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $game = $request->route('game');

        // Check if user can view the stream
        if (!$request->user()->can('viewStream', $game)) {
            return redirect()->route('games.show', $game)
                ->with('error', 'You do not have access to this stream. Please subscribe or purchase access.');
        }

        // Check if game is currently streaming
        if (!$game->isStreaming()) {
            return redirect()->route('games.show', $game)
                ->with('error', 'This game is not currently streaming.');
        }

        // Check if user has valid access (subscription or pay-per-view)
        if (!$game->hasUserAccess($request->user())) {
            return redirect()->route('games.show', $game)
                ->with('error', 'Your access to this stream has expired. Please renew your subscription or purchase access.');
        }

        return $next($request);
    }
} 
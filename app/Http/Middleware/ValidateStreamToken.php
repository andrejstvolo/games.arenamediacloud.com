<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ValidateStreamToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->query('token');
        
        if (!$token) {
            return response()->json([
                'error' => 'Missing stream token',
                'message' => 'A valid streaming token is required'
            ], 401);
        }

        $cacheKey = config('streaming.cache.token_prefix') . $token;
        $tokenData = Cache::get($cacheKey);

        if (!$tokenData) {
            return response()->json([
                'error' => 'Invalid stream token',
                'message' => 'The streaming token is invalid or has expired'
            ], 401);
        }

        // Check token expiration
        $tokenLifetime = config('streaming.token_lifetime', 3600);
        if (now()->timestamp - $tokenData['created_at'] > $tokenLifetime) {
            Cache::forget($cacheKey);
            return response()->json([
                'error' => 'Expired stream token',
                'message' => 'The streaming token has expired'
            ], 401);
        }

        // Check if the token matches the requested game
        $gameId = $request->route('game');
        if ($tokenData['game_id'] != $gameId) {
            return response()->json([
                'error' => 'Invalid stream token',
                'message' => 'The streaming token does not match the requested game'
            ], 401);
        }

        // Check if the token matches the authenticated user
        if ($tokenData['user_id'] != $request->user()->id) {
            return response()->json([
                'error' => 'Invalid stream token',
                'message' => 'The streaming token does not match the authenticated user'
            ], 401);
        }

        // Check concurrent streams limit
        $concurrentStreams = Cache::get("user_streams:{$request->user()->id}", 0);
        $maxStreams = config('streaming.max_connections_per_user', 2);
        
        if ($concurrentStreams >= $maxStreams) {
            return response()->json([
                'error' => 'Stream limit exceeded',
                'message' => 'You have reached the maximum number of concurrent streams'
            ], 429);
        }

        // Increment concurrent streams counter
        Cache::increment("user_streams:{$request->user()->id}");

        // Add cleanup callback
        $response = $next($request);
        
        $response->headers->set('Connection', 'close');
        $response->cleanup = function() use ($request) {
            Cache::decrement("user_streams:{$request->user()->id}");
        };

        return $response;
    }
} 
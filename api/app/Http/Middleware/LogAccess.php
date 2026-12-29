<?php

namespace App\Http\Middleware;

use App\Models\AccessLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($request->user()) {
                $route = $request->route();
                AccessLog::create([
                    'user_id' => $request->user()->id,
                    'profile_id' => app('current_profile_id'),
                    'action' => $request->method() . ' ' . ($route ? $route->uri() : $request->path()),
                    'resource_type' => $route ? ($route->parameter('profile') ? 'profile' : null) : null,
                    'resource_id' => $route ? $route->parameter('profile') : null,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }
        } catch (\Throwable $e) {
            // Registro de acesso é best-effort: nunca derruba a requisição principal.
        }

        return $response;
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $response;
        }

        /** @var User|null $user */
        $user = $request->user();
        if ($user === null) {
            return $response;
        }

        $routeName = $request->route()?->getName();
        if ($routeName !== null && str_starts_with($routeName, 'notifications.')) {
            return $response;
        }

        ActivityLog::query()->create([
            'user_id' => $user->id,
            'role_name' => $user->role?->display_name ?? $user->role?->role_name,
            'action' => $this->resolveAction($request),
            'route_name' => $routeName,
            'http_method' => $request->method(),
            'request_path' => $request->path(),
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'payload' => $this->sanitizePayload($request->all()),
            'created_at' => now(),
        ]);

        return $response;
    }

    private function resolveAction(Request $request): string
    {
        $routeName = $request->route()?->getName() ?? $request->path();

        return trim($request->method().' '.$routeName);
    }

    private function sanitizePayload(array $payload): array
    {
        $maskedKeys = ['password', 'password_confirmation', 'current_password', 'token', '_token'];

        foreach ($maskedKeys as $key) {
            if (array_key_exists($key, $payload)) {
                $payload[$key] = '***';
            }
        }

        return $payload;
    }
}


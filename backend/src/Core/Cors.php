<?php
declare(strict_types=1);

namespace App\Core;

final class Cors
{
    public static function handle(Request $request): void
    {
        $rawOrigins = Env::get('CORS_ALLOWED_ORIGINS', '');
        $allowed = array_values(array_filter(array_map('trim', explode(',', $rawOrigins))));
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        if ($origin !== '' && in_array($origin, $allowed, true)) {
            header("Access-Control-Allow-Origin: {$origin}");
            header('Vary: Origin');
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
            header('Access-Control-Max-Age: 86400');
        }

        if ($request->method() === 'OPTIONS') {
            if ($origin !== '' && !in_array($origin, $allowed, true)) {
                Response::error('Origin not allowed.', 403);
            }
            http_response_code(204);
            exit;
        }
    }
}


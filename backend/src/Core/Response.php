<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function json(
        bool $success,
        string $message,
        mixed $data = null,
        int $status = 200,
        ?array $meta = null,
        ?array $errors = null
    ): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        $payload = [
            'success' => $success,
            'message' => $message,
        ];

        if ($data !== null) {
            $payload['data'] = $data;
        }
        if ($meta !== null) {
            $payload['meta'] = $meta;
        }
        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(mixed $data = null, string $message = 'Request completed.', int $status = 200, ?array $meta = null): never
    {
        self::json(true, $message, $data, $status, $meta);
    }

    public static function error(string $message, int $status = 400, ?array $errors = null): never
    {
        self::json(false, $message, null, $status, null, $errors);
    }
}


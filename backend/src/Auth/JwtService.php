<?php
declare(strict_types=1);

namespace App\Auth;

use App\Core\Env;

final class JwtService
{
    private static function secret(): string
    {
        $secret = Env::require('AUTH_SECRET');
        if (strlen($secret) < 32) {
            throw new \RuntimeException('AUTH_SECRET must be at least 32 characters.');
        }
        return $secret;
    }

    private static function b64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function b64UrlDecode(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded === false ? '' : $decoded;
    }

    public static function issueAccessToken(array $claims, int $ttlSeconds = 900): string
    {
        $now = time();
        $header = self::b64UrlEncode((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = self::b64UrlEncode((string) json_encode(array_merge($claims, [
            'iat' => $now,
            'exp' => $now + $ttlSeconds,
        ])));
        $sig = self::b64UrlEncode(hash_hmac('sha256', "{$header}.{$payload}", self::secret(), true));
        return "{$header}.{$payload}.{$sig}";
    }

    public static function verifyAccessToken(?string $token): ?array
    {
        if ($token === null || $token === '') {
            return null;
        }
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$header, $payload, $sig] = $parts;
        $expected = self::b64UrlEncode(hash_hmac('sha256', "{$header}.{$payload}", self::secret(), true));
        if (!hash_equals($expected, $sig)) {
            return null;
        }
        $data = json_decode(self::b64UrlDecode($payload), true);
        if (!is_array($data) || !isset($data['exp']) || time() > (int) $data['exp']) {
            return null;
        }
        return $data;
    }
}


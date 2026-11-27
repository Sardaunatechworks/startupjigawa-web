<?php
declare(strict_types=1);

namespace App\Core;

final class RateLimiter
{
    public static function enforce(string $bucket, string $identifier, int $maxAttempts, int $windowSeconds): void
    {
        $key = hash('sha256', "{$bucket}:{$identifier}");
        $pdo = Database::connection();

        $stmt = $pdo->prepare('SELECT attempts, UNIX_TIMESTAMP(window_start) AS ws FROM rate_limits WHERE rate_key = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch();

        $now = time();
        if (!$row || ($now - (int) $row['ws']) >= $windowSeconds) {
            $up = $pdo->prepare(
                'INSERT INTO rate_limits (rate_key, attempts, window_start) VALUES (?, 1, NOW())
                 ON DUPLICATE KEY UPDATE attempts = 1, window_start = NOW()'
            );
            $up->execute([$key]);
            return;
        }

        if ((int) $row['attempts'] >= $maxAttempts) {
            Response::error('Too many requests. Please wait before trying again.', 429);
        }

        $upd = $pdo->prepare('UPDATE rate_limits SET attempts = attempts + 1 WHERE rate_key = ?');
        $upd->execute([$key]);
    }
}


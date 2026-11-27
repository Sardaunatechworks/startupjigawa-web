<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Response;

final class HealthController
{
    public static function check(): never
    {
        try {
            $pdo = Database::connection();
            $pdo->query('SELECT 1');
            Response::success(['status' => 'ok', 'database' => 'connected'], 'API is healthy.');
        } catch (\Throwable $e) {
            Response::error('Database health check failed.', 503);
        }
    }
}


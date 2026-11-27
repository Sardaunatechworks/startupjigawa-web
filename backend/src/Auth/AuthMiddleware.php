<?php
declare(strict_types=1);

namespace App\Auth;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class AuthMiddleware
{
    public static function requireUser(Request $request): array
    {
        $token = $request->bearerToken();
        $claims = JwtService::verifyAccessToken($token);
        if ($claims === null || empty($claims['sub'])) {
            Response::error('Authentication required.', 401);
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT u.id, u.email, u.name, u.is_active, r.name AS role_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([$claims['sub']]);
        $user = $stmt->fetch();

        if (!$user || (int) $user['is_active'] !== 1) {
            Response::error('Account is inactive or not found.', 401);
        }

        $permStmt = $pdo->prepare(
            'SELECT p.name
             FROM permissions p
             JOIN role_permissions rp ON rp.permission_id = p.id
             JOIN roles r ON r.id = rp.role_id
             WHERE r.name = ?'
        );
        $permStmt->execute([$user['role_name']]);
        $permissions = $permStmt->fetchAll(\PDO::FETCH_COLUMN);

        return [
            'id' => $user['id'],
            'email' => $user['email'],
            'name' => $user['name'],
            'role' => $user['role_name'],
            'permissions' => $permissions,
        ];
    }
}


<?php
declare(strict_types=1);

namespace App\Auth;

use App\Core\Response;

final class Rbac
{
    public static function requirePermission(array $user, string $permission): void
    {
        $perms = $user['permissions'] ?? [];
        if (($user['role'] ?? '') === 'SUPER_ADMIN') {
            return;
        }
        if (!in_array($permission, $perms, true)) {
            Response::error('You do not have permission to perform this action.', 403);
        }
    }
}


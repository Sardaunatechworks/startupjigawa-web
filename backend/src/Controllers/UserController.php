<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth\AuthMiddleware;
use App\Auth\Rbac;
use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;

final class UserController
{
    public static function listUsers(Request $request): never
    {
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'users.manage');

        $pdo = Database::connection();
        $stmt = $pdo->query(
            'SELECT u.id, u.email, u.name, u.is_active AS isActive, u.last_login_at AS lastLoginAt,
                    u.created_at AS createdAt, r.name AS role
             FROM users u JOIN roles r ON r.id = u.role_id
             ORDER BY u.created_at DESC'
        );
        Response::success($stmt->fetchAll(), 'Users retrieved.');
    }

    public static function createUser(Request $request): never
    {
        $admin = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($admin, 'users.manage');

        $body = $request->json();
        $errors = Validator::requireFields($body, ['email', 'name', 'password', 'role']);
        if ($errors !== []) {
            Response::error('Validation failed.', 422, $errors);
        }

        $email = strtolower(trim((string) $body['email']));
        if (!Validator::validEmail($email)) {
            Response::error('Invalid email address.', 422);
        }
        $password = (string) $body['password'];
        if (strlen($password) < 12) {
            Response::error('Password must be at least 12 characters.', 422);
        }

        $pdo = Database::connection();
        $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE name = ? LIMIT 1');
        $roleStmt->execute([strtoupper((string) $body['role'])]);
        $roleId = $roleStmt->fetchColumn();
        if (!$roleId) {
            Response::error('Invalid role specified.', 422);
        }

        $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $chk->execute([$email]);
        if ((int) $chk->fetchColumn() > 0) {
            Response::error('A user with this email already exists.', 409);
        }

        $id = Database::uuid();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare(
            'INSERT INTO users (id, email, name, password_hash, role_id, is_active) VALUES (?, ?, ?, ?, ?, 1)'
        )->execute([$id, $email, Validator::sanitizeString((string) $body['name'], 150), $hash, $roleId]);

        AuditLogger::log($admin['id'], $admin['email'], 'USER_CREATED', 'user', $id, ['role' => $body['role']], $request->ip());
        Response::success(['id' => $id, 'email' => $email], 'User created.', 201);
    }

    public static function auditLogs(Request $request): never
    {
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'audit.read');

        $page = $request->queryInt('page', 1);
        $perPage = $request->queryInt('per_page', 50);
        $offset = ($page - 1) * $perPage;

        $pdo = Database::connection();
        $total = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
        $stmt = $pdo->query(
            "SELECT id, user_id AS userId, user_email AS userEmail, action, entity_type AS entityType,
                    entity_id AS entityId, details_json AS details, ip_address AS ipAddress, created_at AS createdAt
             FROM audit_logs ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}"
        );

        Response::success($stmt->fetchAll(), 'Audit logs retrieved.', 200, [
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
        ]);
    }
}


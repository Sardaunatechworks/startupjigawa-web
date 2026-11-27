<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth\AuthMiddleware;
use App\Auth\JwtService;
use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Env;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;

final class AuthController
{
    private const REFRESH_COOKIE = 'sj_refresh_token';

    public static function login(Request $request): never
    {
        $body = $request->json();
        $errors = Validator::requireFields($body, ['email', 'password']);
        if ($errors !== []) {
            Response::error('Email and password are required.', 422, $errors);
        }

        $email = strtolower(trim((string) $body['email']));
        $password = (string) $body['password'];
        $rememberMe = (bool) ($body['rememberMe'] ?? false);

        RateLimiter::enforce('auth_login', $request->ip() . '|' . $email, 10, 900);

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT u.id, u.email, u.name, u.password_hash, u.is_active, r.name AS role_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            AuditLogger::log(null, $email, 'AUTH_LOGIN_FAILED', 'auth', null, [], $request->ip());
            Response::error('Invalid email or password.', 401);
        }

        if ((int) $user['is_active'] !== 1) {
            Response::error('This account has been deactivated.', 403);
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

        $accessToken = JwtService::issueAccessToken([
            'sub' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role_name'],
        ], 900);

        $refreshRaw = bin2hex(random_bytes(32));
        $refreshHash = hash('sha256', $refreshRaw);
        $days = $rememberMe ? 30 : 7;
        $expiresAt = date('Y-m-d H:i:s', time() + $days * 86400);

        $rtStmt = $pdo->prepare(
            'INSERT INTO refresh_tokens (id, user_id, token_hash, expires_at, user_agent, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $rtStmt->execute([
            Database::uuid(),
            $user['id'],
            $refreshHash,
            $expiresAt,
            $request->userAgent(),
            $request->ip(),
        ]);

        $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
        AuditLogger::log($user['id'], $user['email'], 'AUTH_LOGIN_SUCCESS', 'auth', $user['id'], [], $request->ip());

        self::setRefreshCookie($refreshRaw, $days * 86400);

        Response::success([
            'accessToken' => $accessToken,
            'expiresIn' => 900,
            'user' => [
                'id' => $user['id'],
                'email' => $user['email'],
                'name' => $user['name'],
                'role' => $user['role_name'],
                'permissions' => $permissions,
            ],
        ], 'Authentication successful.');
    }

    public static function refresh(Request $request): never
    {
        $raw = $request->cookie(self::REFRESH_COOKIE);
        if (!$raw) {
            Response::error('Refresh token missing.', 401);
        }

        $hash = hash('sha256', $raw);
        $pdo = Database::connection();

        $stmt = $pdo->prepare(
            'SELECT rt.id AS token_id, rt.user_id, rt.expires_at, rt.revoked_at,
                    u.email, u.name, u.is_active, r.name AS role_name
             FROM refresh_tokens rt
             JOIN users u ON u.id = rt.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE rt.token_hash = ? LIMIT 1'
        );
        $stmt->execute([$hash]);
        $row = $stmt->fetch();

        if (!$row || $row['revoked_at'] !== null || strtotime($row['expires_at']) < time() || (int) $row['is_active'] !== 1) {
            self::clearRefreshCookie();
            Response::error('Session expired or invalid.', 401);
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE refresh_tokens SET revoked_at = NOW() WHERE id = ?')->execute([$row['token_id']]);

            $newRaw = bin2hex(random_bytes(32));
            $newHash = hash('sha256', $newRaw);
            $expiresAt = date('Y-m-d H:i:s', time() + 7 * 86400);

            $pdo->prepare(
                'INSERT INTO refresh_tokens (id, user_id, token_hash, expires_at, user_agent, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([
                Database::uuid(),
                $row['user_id'],
                $newHash,
                $expiresAt,
                $request->userAgent(),
                $request->ip(),
            ]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            Response::error('Could not refresh session.', 500);
        }

        $permStmt = $pdo->prepare(
            'SELECT p.name FROM permissions p
             JOIN role_permissions rp ON rp.permission_id = p.id
             JOIN roles r ON r.id = rp.role_id WHERE r.name = ?'
        );
        $permStmt->execute([$row['role_name']]);
        $permissions = $permStmt->fetchAll(\PDO::FETCH_COLUMN);

        $accessToken = JwtService::issueAccessToken([
            'sub' => $row['user_id'],
            'email' => $row['email'],
            'role' => $row['role_name'],
        ], 900);

        self::setRefreshCookie($newRaw, 7 * 86400);

        Response::success([
            'accessToken' => $accessToken,
            'expiresIn' => 900,
            'user' => [
                'id' => $row['user_id'],
                'email' => $row['email'],
                'name' => $row['name'],
                'role' => $row['role_name'],
                'permissions' => $permissions,
            ],
        ], 'Session refreshed.');
    }

    public static function logout(Request $request): never
    {
        $raw = $request->cookie(self::REFRESH_COOKIE);
        if ($raw) {
            $hash = hash('sha256', $raw);
            $pdo = Database::connection();
            $pdo->prepare('UPDATE refresh_tokens SET revoked_at = NOW() WHERE token_hash = ?')->execute([$hash]);
        }
        self::clearRefreshCookie();
        Response::success(null, 'Logged out successfully.');
    }

    public static function me(Request $request): never
    {
        $user = AuthMiddleware::requireUser($request);
        Response::success(['user' => $user], 'Authenticated session.');
    }

    private static function setRefreshCookie(string $value, int $maxAge): void
    {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || Env::get('APP_ENV', 'production') === 'production';
        $sameSite = Env::get('COOKIE_SAMESITE', $isHttps ? 'None' : 'Lax');

        setcookie(self::REFRESH_COOKIE, $value, [
            'expires' => time() + $maxAge,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);
    }

    private static function clearRefreshCookie(): void
    {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || Env::get('APP_ENV', 'production') === 'production';
        $sameSite = Env::get('COOKIE_SAMESITE', $isHttps ? 'None' : 'Lax');

        setcookie(self::REFRESH_COOKIE, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);
    }
}


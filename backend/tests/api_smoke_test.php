<?php
declare(strict_types=1);

/**
 * Automated Core, Security & RBAC Smoke Test Suite
 * Run: php backend/tests/api_smoke_test.php
 */

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) return;
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require_once $file;
});

use App\Auth\JwtService;
use App\Core\Validator;

$passed = 0;
$failed = 0;

function check(string $name, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$name}\n";
    } else {
        $failed++;
        echo "[FAIL] {$name}\n";
    }
}

// 1. JWT issuance, verification, tampering & expiry
putenv('AUTH_SECRET=0123456789abcdef0123456789abcdef0123456789abcdef');
$token = JwtService::issueAccessToken(['sub' => 'usr-1', 'role' => 'CONTENT_MANAGER'], 60);
$claims = JwtService::verifyAccessToken($token);
check('JWT valid token verifies', $claims !== null && $claims['sub'] === 'usr-1');
check('JWT tampered signature rejected', JwtService::verifyAccessToken($token . 'tamper') === null);

$expiredToken = JwtService::issueAccessToken(['sub' => 'usr-1'], -10);
check('JWT expired token rejected', JwtService::verifyAccessToken($expiredToken) === null);

// 2. Input validation & slug sanitization
check('Validator slugify strips special chars', Validator::slugify('Startup Jigawa 2026!@#') === 'startup-jigawa-2026');
check('Validator accepts valid email', Validator::validEmail('info@startupjigawa.com') === true);
check('Validator rejects invalid email', Validator::validEmail('invalid-email') === false);
check('Validator enum allowlist', Validator::validEnum('PUBLISHED', ['DRAFT', 'REVIEW', 'APPROVED', 'PUBLISHED', 'ARCHIVED']) === true);
check('Validator enum rejects unknown value', Validator::validEnum('HACKED', ['DRAFT', 'PUBLISHED']) === false);

// 3. Static security assertions
$root = dirname(__DIR__, 2);
$uploadsHtaccess = file_get_contents($root . '/backend/public/uploads/.htaccess') ?: '';
check('Uploads .htaccess disables PHP engine', str_contains($uploadsHtaccess, 'php_flag engine off'));

$corsFile = file_get_contents($root . '/backend/src/Core/Cors.php') ?: '';
check('CORS does not use wildcard * origin', !str_contains($corsFile, 'Access-Control-Allow-Origin: *'));

$backendHtaccess = file_get_contents($root . '/backend/.htaccess') ?: '';
check('Backend root .htaccess denies direct HTTP access', str_contains($backendHtaccess, 'Require all denied'));

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);


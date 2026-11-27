<?php
declare(strict_types=1);

/**
 * One-time secure Super Admin provisioning script (CLI only).
 * Usage:
 *   php backend/scripts/provision_admin.php --email=admin@startupjigawa.com --name="System Admin" --password="YourStrongPassword123!"
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: CLI only.\n");
}

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) return;
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require_once $file;
});

use App\Core\Database;
use App\Core\Env;
use App\Core\Validator;

Env::load();

$options = getopt('', ['email:', 'name:', 'password:']);
$email = strtolower(trim((string) ($options['email'] ?? '')));
$name = trim((string) ($options['name'] ?? ''));
$password = (string) ($options['password'] ?? '');

if (!Validator::validEmail($email) || $name === '' || strlen($password) < 12) {
    fwrite(STDERR, "Usage: php provision_admin.php --email=admin@example.com --name=\"Admin Name\" --password=\"Min12Chars!\"\n");
    exit(1);
}

$pdo = Database::connection();
$roleStmt = $pdo->prepare('SELECT id FROM roles WHERE name = "SUPER_ADMIN" LIMIT 1');
$roleStmt->execute();
$roleId = $roleStmt->fetchColumn();
if (!$roleId) {
    fwrite(STDERR, "Error: SUPER_ADMIN role not found. Run 001_initial_schema.sql and 002_seed_system_defaults.sql first.\n");
    exit(1);
}

$chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$chk->execute([$email]);
if ($chk->fetchColumn()) {
    fwrite(STDERR, "Error: User with email {$email} already exists.\n");
    exit(1);
}

$id = Database::uuid();
$hash = password_hash($password, PASSWORD_DEFAULT);
$pdo->prepare('INSERT INTO users (id, email, name, password_hash, role_id, is_active) VALUES (?, ?, ?, ?, ?, 1)')
    ->execute([$id, $email, $name, $hash, $roleId]);

echo "Provisioned SUPER_ADMIN user {$email} (ID: {$id}).\n";


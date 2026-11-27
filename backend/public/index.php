<?php
declare(strict_types=1);

// PSR-4 style autoloader (zero Composer dependency for cPanel compatibility)
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = dirname(__DIR__) . '/src/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use App\Controllers\AdminCrudController;
use App\Controllers\AuthController;
use App\Controllers\ContactController;
use App\Controllers\HealthController;
use App\Controllers\MediaController;
use App\Controllers\PublicController;
use App\Controllers\UserController;
use App\Core\Cors;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;

set_exception_handler(function (\Throwable $e): void {
    error_log('Unhandled exception: ' . $e->getMessage());
    Response::error('An internal server error occurred.', 500);
});

Env::load();
$request = new Request();
Cors::handle($request);

$method = $request->method();
$path = $request->path();

// ---------------------------------------------------------------------------
// Health & Public Endpoints
// ---------------------------------------------------------------------------
if ($method === 'GET' && $path === '/health') {
    HealthController::check();
}

if ($method === 'GET' && $path === '/settings') {
    PublicController::settings();
}
if ($method === 'GET' && $path === '/programs') {
    PublicController::programs($request);
}
if ($method === 'GET' && preg_match('#^/programs/([a-z0-9-]+)$#', $path, $m)) {
    PublicController::programBySlug($m[1]);
}
if ($method === 'GET' && $path === '/opportunities') {
    PublicController::opportunities($request);
}
if ($method === 'GET' && $path === '/labs') {
    PublicController::labs();
}
if ($method === 'GET' && $path === '/products') {
    PublicController::products();
}
if ($method === 'GET' && $path === '/sectors') {
    PublicController::sectors();
}
if ($method === 'GET' && preg_match('#^/sectors/([a-z0-9-]+)$#', $path, $m)) {
    PublicController::sectorBySlug($m[1]);
}
if ($method === 'GET' && $path === '/impact/metrics') {
    PublicController::impactMetrics();
}
if ($method === 'GET' && $path === '/impact/stories') {
    PublicController::impactStories();
}
if ($method === 'GET' && $path === '/partners') {
    PublicController::partners();
}
if ($method === 'GET' && $path === '/publications') {
    PublicController::publications($request);
}
if ($method === 'GET' && $path === '/posts') {
    PublicController::posts($request);
}
if ($method === 'GET' && $path === '/events') {
    PublicController::events();
}
if ($method === 'GET' && $path === '/team') {
    PublicController::team();
}
if ($method === 'GET' && preg_match('#^/pages/([a-z0-9-]+)$#', $path, $m)) {
    PublicController::pages($m[1]);
}

if ($method === 'POST' && $path === '/contact') {
    ContactController::submitContact($request);
}
if ($method === 'POST' && $path === '/newsletter') {
    ContactController::subscribeNewsletter($request);
}

// ---------------------------------------------------------------------------
// Authentication Endpoints
// ---------------------------------------------------------------------------
if ($method === 'POST' && $path === '/auth/login') {
    AuthController::login($request);
}
if ($method === 'POST' && $path === '/auth/refresh') {
    AuthController::refresh($request);
}
if ($method === 'POST' && $path === '/auth/logout') {
    AuthController::logout($request);
}
if ($method === 'GET' && $path === '/auth/me') {
    AuthController::me($request);
}

// ---------------------------------------------------------------------------
// Admin CMS Endpoints (Authenticated + RBAC Enforced)
// ---------------------------------------------------------------------------
if ($method === 'GET' && $path === '/admin/dashboard') {
    AdminCrudController::dashboard($request);
}
if ($method === 'GET' && $path === '/admin/settings') {
    AdminCrudController::getSettings($request);
}
if ($method === 'PUT' && $path === '/admin/settings') {
    AdminCrudController::updateSettings($request);
}

if ($method === 'GET' && $path === '/admin/inquiries') {
    ContactController::listInquiries($request);
}
if ($method === 'PATCH' && preg_match('#^/admin/inquiries/([a-f0-9-]+)$#i', $path, $m)) {
    ContactController::updateInquiry($request, $m[1]);
}

if ($method === 'GET' && $path === '/admin/media') {
    MediaController::list($request);
}
if ($method === 'POST' && $path === '/admin/media') {
    MediaController::upload($request);
}
if ($method === 'DELETE' && preg_match('#^/admin/media/([a-f0-9-]+)$#i', $path, $m)) {
    MediaController::delete($request, $m[1]);
}

if ($method === 'GET' && $path === '/admin/users') {
    UserController::listUsers($request);
}
if ($method === 'POST' && $path === '/admin/users') {
    UserController::createUser($request);
}
if ($method === 'GET' && $path === '/admin/audit-logs') {
    UserController::auditLogs($request);
}

// Generic Admin CRUD routes for CMS resources
if (preg_match('#^/admin/([a-z-]+)$#', $path, $m)) {
    if ($method === 'GET') {
        AdminCrudController::list($request, $m[1]);
    }
    if ($method === 'POST') {
        AdminCrudController::create($request, $m[1]);
    }
}
if (preg_match('#^/admin/([a-z-]+)/([a-f0-9-]+)$#i', $path, $m)) {
    if ($method === 'PUT' || $method === 'PATCH') {
        AdminCrudController::update($request, $m[1], $m[2]);
    }
    if ($method === 'DELETE') {
        AdminCrudController::archive($request, $m[1], $m[2]);
    }
}

Response::error('Endpoint not found.', 404);


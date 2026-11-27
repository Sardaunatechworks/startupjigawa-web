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

final class AdminCrudController
{
    private const RESOURCES = [
        'programs' => [
            'table' => 'programs',
            'perm' => 'programs.manage',
            'required' => ['title', 'summary', 'category'],
            'slugField' => 'title',
            'statusCol' => 'editorial_status',
            'orderBy' => 'created_at DESC',
        ],
        'opportunities' => [
            'table' => 'opportunities',
            'perm' => 'programs.manage',
            'required' => ['title', 'summary', 'type'],
            'slugField' => 'title',
            'statusCol' => 'editorial_status',
            'orderBy' => 'created_at DESC',
        ],
        'labs' => [
            'table' => 'labs',
            'perm' => 'programs.manage',
            'required' => ['name', 'tagline', 'description'],
            'slugField' => 'name',
            'statusCol' => 'editorial_status',
            'orderBy' => 'display_order ASC',
        ],
        'products' => [
            'table' => 'products',
            'perm' => 'programs.manage',
            'required' => ['name', 'tagline', 'description'],
            'slugField' => 'name',
            'statusCol' => 'editorial_status',
            'orderBy' => 'created_at DESC',
        ],
        'sectors' => [
            'table' => 'sectors',
            'perm' => 'content.update',
            'required' => ['name', 'tagline', 'overview'],
            'slugField' => 'name',
            'statusCol' => 'editorial_status',
            'orderBy' => 'display_order ASC',
        ],
        'impact-metrics' => [
            'table' => 'impact_metrics',
            'perm' => 'impact.verify',
            'required' => ['name', 'category', 'display_value', 'unit'],
            'slugField' => null,
            'statusCol' => 'verification_status',
            'orderBy' => 'display_order ASC',
        ],
        'impact-stories' => [
            'table' => 'impact_stories',
            'perm' => 'content.update',
            'required' => ['title', 'summary', 'challenge', 'intervention', 'participants', 'solution', 'outcome'],
            'slugField' => 'title',
            'statusCol' => 'editorial_status',
            'orderBy' => 'created_at DESC',
        ],
        'partners' => [
            'table' => 'partners',
            'perm' => 'partners.manage',
            'required' => ['name', 'category', 'public_relationship_label'],
            'slugField' => 'name',
            'statusCol' => 'editorial_status',
            'orderBy' => 'display_order ASC',
        ],
        'publications' => [
            'table' => 'publications',
            'perm' => 'content.update',
            'required' => ['title', 'summary', 'category'],
            'slugField' => 'title',
            'statusCol' => 'editorial_status',
            'orderBy' => 'created_at DESC',
        ],
        'posts' => [
            'table' => 'posts',
            'perm' => 'content.update',
            'required' => ['title', 'excerpt', 'content', 'category', 'author_name'],
            'slugField' => 'title',
            'statusCol' => 'editorial_status',
            'orderBy' => 'created_at DESC',
        ],
        'events' => [
            'table' => 'events',
            'perm' => 'content.update',
            'required' => ['title', 'summary', 'type', 'start_date_time'],
            'slugField' => 'title',
            'statusCol' => 'editorial_status',
            'orderBy' => 'start_date_time DESC',
        ],
        'team' => [
            'table' => 'team_members',
            'perm' => 'content.update',
            'required' => ['name', 'role', 'bio'],
            'slugField' => null,
            'statusCol' => 'editorial_status',
            'orderBy' => 'display_order ASC',
        ],
        'pages' => [
            'table' => 'pages',
            'perm' => 'content.update',
            'required' => ['title'],
            'slugField' => 'title',
            'statusCol' => 'status',
            'orderBy' => 'updated_at DESC',
        ],
    ];

    public static function dashboard(Request $request): never
    {
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'content.read');

        $pdo = Database::connection();
        $counts = [
            'programs' => (int) $pdo->query('SELECT COUNT(*) FROM programs')->fetchColumn(),
            'opportunities' => (int) $pdo->query('SELECT COUNT(*) FROM opportunities')->fetchColumn(),
            'partners' => (int) $pdo->query('SELECT COUNT(*) FROM partners')->fetchColumn(),
            'team' => (int) $pdo->query('SELECT COUNT(*) FROM team_members')->fetchColumn(),
            'publications' => (int) $pdo->query('SELECT COUNT(*) FROM publications')->fetchColumn(),
            'posts' => (int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn(),
            'events' => (int) $pdo->query('SELECT COUNT(*) FROM events')->fetchColumn(),
            'inquiriesNew' => (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE status = "NEW"')->fetchColumn(),
            'mediaAssets' => (int) $pdo->query('SELECT COUNT(*) FROM media')->fetchColumn(),
        ];

        Response::success($counts, 'Dashboard metrics retrieved.');
    }

    public static function getSettings(Request $request): never
    {
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'content.read');

        $pdo = Database::connection();
        $stmt = $pdo->query('SELECT setting_key, setting_value, is_public, updated_at FROM site_settings');
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[$row['setting_key']] = json_decode((string) $row['setting_value'], true);
        }
        Response::success($out, 'Settings retrieved.');
    }

    public static function updateSettings(Request $request): never
    {
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'settings.manage');

        $body = $request->json();
        $key = Validator::sanitizeString($body['key'] ?? 'organization', 100) ?? 'organization';
        $value = $body['value'] ?? $body;
        $isPublic = isset($body['isPublic']) ? (int) (bool) $body['isPublic'] : 1;

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value, is_public, updated_by)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), is_public = VALUES(is_public), updated_by = VALUES(updated_by)'
        );
        $stmt->execute([$key, json_encode($value, JSON_UNESCAPED_UNICODE), $isPublic, $user['id']]);

        AuditLogger::log($user['id'], $user['email'], 'SETTINGS_UPDATED', 'site_settings', $key, [], $request->ip());
        Response::success(['key' => $key, 'value' => $value], 'Settings saved.');
    }

    public static function list(Request $request, string $resource): never
    {
        $cfg = self::config($resource);
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'content.read');

        $page = $request->queryInt('page', 1);
        $perPage = $request->queryInt('per_page', 50);
        $offset = ($page - 1) * $perPage;

        $pdo = Database::connection();
        $total = (int) $pdo->query("SELECT COUNT(*) FROM `{$cfg['table']}`")->fetchColumn();
        $stmt = $pdo->query("SELECT * FROM `{$cfg['table']}` ORDER BY {$cfg['orderBy']} LIMIT {$perPage} OFFSET {$offset}");

        Response::success($stmt->fetchAll(), 'Records retrieved.', 200, [
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
        ]);
    }

    public static function create(Request $request, string $resource): never
    {
        $cfg = self::config($resource);
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'content.create');

        $body = $request->json();
        $errors = Validator::requireFields($body, $cfg['required']);
        if ($errors !== []) {
            Response::error('Validation failed.', 422, $errors);
        }

        $pdo = Database::connection();
        $columns = self::tableColumns($pdo, $cfg['table']);
        $id = Database::uuid();

        $data = ['id' => $id];
        if ($cfg['slugField'] !== null) {
            $rawSlug = (string) ($body['slug'] ?? $body[$cfg['slugField']]);
            $slug = Validator::slugify($rawSlug);
            if ($slug === '') {
                Response::error('Valid slug could not be generated.', 422);
            }
            $chk = $pdo->prepare("SELECT COUNT(*) FROM `{$cfg['table']}` WHERE slug = ?");
            $chk->execute([$slug]);
            if ((int) $chk->fetchColumn() > 0) {
                Response::error("Slug '{$slug}' already exists.", 409);
            }
            $data['slug'] = $slug;
        }

        // Enforce approval permission if attempting to publish/verify directly
        $statusCol = $cfg['statusCol'];
        $requestedStatus = strtoupper((string) ($body[$statusCol] ?? 'DRAFT'));
        if (in_array($requestedStatus, ['APPROVED', 'PUBLISHED', 'VERIFIED'], true)) {
            Rbac::requirePermission($user, $resource === 'impact-metrics' ? 'impact.verify' : 'content.approve');
        }
        $data[$statusCol] = $requestedStatus;

        if (in_array('author_id', $columns, true)) {
            $data['author_id'] = $user['id'];
        }
        if ($requestedStatus === 'PUBLISHED' && in_array('published_at', $columns, true)) {
            $data['published_at'] = date('Y-m-d H:i:s');
        }

        foreach ($columns as $col) {
            if (in_array($col, ['id', 'slug', $statusCol, 'author_id', 'created_at', 'updated_at'], true)) {
                continue;
            }
            if (array_key_exists($col, $body)) {
                $val = $body[$col];
                if (str_ends_with($col, '_json') && !is_string($val)) {
                    $val = json_encode($val, JSON_UNESCAPED_UNICODE);
                } elseif (is_bool($val)) {
                    $val = $val ? 1 : 0;
                }
                $data[$col] = $val;
            }
        }

        $colsSql = implode(', ', array_map(fn($c) => "`{$c}`", array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $stmt = $pdo->prepare("INSERT INTO `{$cfg['table']}` ({$colsSql}) VALUES ({$placeholders})");
        $stmt->execute(array_values($data));

        AuditLogger::log($user['id'], $user['email'], 'CMS_CREATED', $resource, $id, ['status' => $requestedStatus], $request->ip());
        Response::success($data, ucfirst($resource) . ' created.', 201);
    }

    public static function update(Request $request, string $resource, string $id): never
    {
        $cfg = self::config($resource);
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, $cfg['perm']);

        $pdo = Database::connection();
        $exists = $pdo->prepare("SELECT * FROM `{$cfg['table']}` WHERE id = ? LIMIT 1");
        $exists->execute([$id]);
        $current = $exists->fetch();
        if (!$current) {
            Response::error('Record not found.', 404);
        }

        $body = $request->json();
        $columns = self::tableColumns($pdo, $cfg['table']);
        $statusCol = $cfg['statusCol'];

        $updates = [];
        if (isset($body['slug']) && in_array('slug', $columns, true)) {
            $slug = Validator::slugify((string) $body['slug']);
            $chk = $pdo->prepare("SELECT COUNT(*) FROM `{$cfg['table']}` WHERE slug = ? AND id <> ?");
            $chk->execute([$slug, $id]);
            if ((int) $chk->fetchColumn() > 0) {
                Response::error("Slug '{$slug}' already exists.", 409);
            }
            $updates['slug'] = $slug;
        }

        if (isset($body[$statusCol])) {
            $newStatus = strtoupper((string) $body[$statusCol]);
            if (in_array($newStatus, ['APPROVED', 'PUBLISHED', 'VERIFIED'], true)) {
                Rbac::requirePermission($user, $resource === 'impact-metrics' ? 'impact.verify' : 'content.approve');
            }
            if ($newStatus === 'ARCHIVED') {
                Rbac::requirePermission($user, 'content.archive');
            }
            $updates[$statusCol] = $newStatus;
            if ($newStatus === 'PUBLISHED' && in_array('published_at', $columns, true) && empty($current['published_at'])) {
                $updates['published_at'] = date('Y-m-d H:i:s');
            }
        }

        foreach ($columns as $col) {
            if (in_array($col, ['id', 'slug', $statusCol, 'author_id', 'created_at', 'updated_at'], true)) {
                continue;
            }
            if (array_key_exists($col, $body)) {
                $val = $body[$col];
                if (str_ends_with($col, '_json') && !is_string($val)) {
                    $val = json_encode($val, JSON_UNESCAPED_UNICODE);
                } elseif (is_bool($val)) {
                    $val = $val ? 1 : 0;
                }
                $updates[$col] = $val;
            }
        }

        if ($updates === []) {
            Response::error('No valid fields provided for update.', 400);
        }

        $setSql = implode(', ', array_map(fn($c) => "`{$c}` = ?", array_keys($updates)));
        $stmt = $pdo->prepare("UPDATE `{$cfg['table']}` SET {$setSql} WHERE id = ?");
        $stmt->execute([...array_values($updates), $id]);

        AuditLogger::log($user['id'], $user['email'], 'CMS_UPDATED', $resource, $id, ['fields' => array_keys($updates)], $request->ip());
        Response::success(['id' => $id], ucfirst($resource) . ' updated.');
    }

    public static function archive(Request $request, string $resource, string $id): never
    {
        $cfg = self::config($resource);
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'content.archive');

        $pdo = Database::connection();
        $statusCol = $cfg['statusCol'];
        $archiveVal = $statusCol === 'verification_status' ? 'SUPERSEDED' : 'ARCHIVED';

        $stmt = $pdo->prepare("UPDATE `{$cfg['table']}` SET `{$statusCol}` = ? WHERE id = ?");
        $stmt->execute([$archiveVal, $id]);

        if ($stmt->rowCount() === 0) {
            Response::error('Record not found.', 404);
        }

        AuditLogger::log($user['id'], $user['email'], 'CMS_ARCHIVED', $resource, $id, [], $request->ip());
        Response::success(['id' => $id, 'status' => $archiveVal], 'Record archived.');
    }

    private static function config(string $resource): array
    {
        if (!isset(self::RESOURCES[$resource])) {
            Response::error("Unknown resource '{$resource}'.", 404);
        }
        return self::RESOURCES[$resource];
    }

    private static function tableColumns(\PDO $pdo, string $table): array
    {
        $stmt = $pdo->query("DESCRIBE `{$table}`");
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }
}


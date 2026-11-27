<?php
declare(strict_types=1);

/**
 * Repeatable migration helper to inspect & import legacy data/cms_store.json into MySQL.
 * Records are imported as DRAFT by default so Startup Jigawa leadership can verify
 * before public publication.
 *
 * Usage:
 *   php backend/scripts/import_legacy_json.php [--file=data/cms_store.json] [--dry-run]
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

$options = getopt('', ['file::', 'dry-run']);
$dryRun = isset($options['dry-run']);
$file = (string) ($options['file'] ?? dirname(__DIR__, 2) . '/data/cms_store.json');

if (!is_file($file)) {
    fwrite(STDERR, "Legacy file not found: {$file}\n");
    exit(1);
}

$data = json_decode((string) file_get_contents($file), true);
if (!is_array($data)) {
    fwrite(STDERR, "Invalid JSON in {$file}\n");
    exit(1);
}

$summary = [
    'programs' => count($data['programs'] ?? []),
    'opportunities' => count($data['opportunities'] ?? []),
    'partners' => count($data['partners'] ?? []),
    'team' => count($data['team'] ?? []),
    'inquiries' => count($data['inquiries'] ?? []),
];

echo "Legacy JSON summary:\n" . json_encode($summary, JSON_PRETTY_PRINT) . "\n";

if ($dryRun) {
    echo "Dry run complete. No database changes made.\n";
    exit(0);
}

$pdo = Database::connection();
$pdo->beginTransaction();
try {
    foreach ($data['programs'] ?? [] as $p) {
        $slug = Validator::slugify((string) ($p['slug'] ?? $p['title'] ?? ''));
        if ($slug === '') continue;
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO programs (id, title, slug, summary, description, category, delivery_mode, location, start_date, end_date, deadline, program_status, editorial_status, featured)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "DRAFT", ?)'
        );
        $stmt->execute([
            Database::uuid(),
            $p['title'] ?? 'Untitled',
            $slug,
            $p['summary'] ?? '',
            $p['description'] ?? '',
            $p['category'] ?? 'General',
            strtoupper((string) ($p['deliveryMode'] ?? 'HYBRID')),
            $p['location'] ?? null,
            $p['startDate'] ?? null,
            $p['endDate'] ?? null,
            $p['deadline'] ?? null,
            strtoupper((string) ($p['status'] ?? 'UPCOMING')),
            !empty($p['featured']) ? 1 : 0,
        ]);
    }

    foreach ($data['opportunities'] ?? [] as $o) {
        $slug = Validator::slugify((string) ($o['slug'] ?? $o['title'] ?? ''));
        if ($slug === '') continue;
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO opportunities (id, title, slug, summary, type, opportunity_status, editorial_status, deadline, start_date, location, application_url, featured, eligibility)
             VALUES (?, ?, ?, ?, ?, ?, "DRAFT", ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            Database::uuid(),
            $o['title'] ?? 'Untitled',
            $slug,
            $o['summary'] ?? '',
            strtoupper((string) ($o['type'] ?? 'TRAINING')),
            strtoupper((string) ($o['status'] ?? 'UPCOMING')),
            $o['deadline'] ?? null,
            $o['startDate'] ?? null,
            $o['location'] ?? null,
            $o['applicationUrl'] ?? null,
            !empty($o['featured']) ? 1 : 0,
            $o['eligibility'] ?? null,
        ]);
    }

    $pdo->commit();
    echo "Migration complete. Imported records are in DRAFT status pending editorial verification.\n";
} catch (\Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
    exit(1);
}


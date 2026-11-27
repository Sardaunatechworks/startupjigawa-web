<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth\AuthMiddleware;
use App\Auth\Rbac;
use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;

final class MediaController
{
    private const ALLOWED_MIME_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'application/pdf' => 'pdf',
    ];

    private const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

    public static function upload(Request $request): never
    {
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'media.upload');

        if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
            Response::error('No file provided.', 400);
        }

        $file = $_FILES['file'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Response::error('File upload failed with error code ' . (int) $file['error'], 400);
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            Response::error('File size must be between 1 byte and 5 MB.', 400);
        }

        $tmpPath = (string) $file['tmp_name'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($tmpPath);

        if (!isset(self::ALLOWED_MIME_EXT[$detectedMime])) {
            Response::error('Unsupported file type. Allowed: JPG, PNG, WEBP, GIF, PDF.', 415);
        }

        $ext = self::ALLOWED_MIME_EXT[$detectedMime];
        $folderRaw = preg_replace('/[^a-z0-9_-]/i', '', (string) ($_POST['folder'] ?? 'general')) ?: 'general';
        $folder = substr($folderRaw, 0, 40);

        $id = Database::uuid();
        $safeName = $id . '.' . $ext;

        $uploadRoot = dirname(__DIR__, 2) . '/public/uploads';
        $targetDir = $uploadRoot . '/' . $folder;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            Response::error('Unable to prepare upload directory.', 500);
        }

        $destPath = $targetDir . '/' . $safeName;
        if (!move_uploaded_file($tmpPath, $destPath)) {
            Response::error('Failed to store uploaded file.', 500);
        }

        $baseUrl = rtrim((string) Env::get('APP_PUBLIC_URL', ''), '/');
        $relativeUrl = "/uploads/{$folder}/{$safeName}";
        $publicUrl = $baseUrl !== '' ? $baseUrl . $relativeUrl : $relativeUrl;

        $altText = Validator::sanitizeString($_POST['altText'] ?? null, 255);
        $caption = Validator::sanitizeString($_POST['caption'] ?? null, 500);
        $originalName = Validator::sanitizeString((string) ($file['name'] ?? $safeName), 255) ?? $safeName;

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO media (id, file_name, original_name, folder, mime_type, size_bytes, storage_path, public_url, alt_text, caption, uploaded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $id,
            $safeName,
            $originalName,
            $folder,
            $detectedMime,
            $size,
            "{$folder}/{$safeName}",
            $publicUrl,
            $altText,
            $caption,
            $user['id'],
        ]);

        AuditLogger::log($user['id'], $user['email'], 'MEDIA_UPLOADED', 'media', $id, ['folder' => $folder, 'mime' => $detectedMime], $request->ip());

        Response::success([
            'id' => $id,
            'fileName' => $safeName,
            'originalName' => $originalName,
            'mimeType' => $detectedMime,
            'sizeBytes' => $size,
            'url' => $publicUrl,
        ], 'Media uploaded.', 201);
    }

    public static function list(Request $request): never
    {
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'content.read');

        $page = $request->queryInt('page', 1);
        $perPage = $request->queryInt('per_page', 30);
        $offset = ($page - 1) * $perPage;

        $pdo = Database::connection();
        $total = (int) $pdo->query('SELECT COUNT(*) FROM media')->fetchColumn();
        $stmt = $pdo->query(
            "SELECT id, file_name, original_name, folder, mime_type, size_bytes, public_url, alt_text, caption, created_at
             FROM media ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );

        Response::success($stmt->fetchAll(), 'Media assets retrieved.', 200, [
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
        ]);
    }

    public static function delete(Request $request, string $id): never
    {
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'media.delete');

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT storage_path FROM media WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row) {
            Response::error('Media asset not found.', 404);
        }

        $pdo->prepare('DELETE FROM media WHERE id = ?')->execute([$id]);

        $fullPath = dirname(__DIR__, 2) . '/public/uploads/' . ltrim((string) $row['storage_path'], '/');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }

        AuditLogger::log($user['id'], $user['email'], 'MEDIA_DELETED', 'media', $id, [], $request->ip());
        Response::success(null, 'Media deleted.');
    }
}


<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth\AuthMiddleware;
use App\Auth\Rbac;
use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Env;
use App\Core\Mailer;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;

final class ContactController
{
    public static function submitContact(Request $request): never
    {
        RateLimiter::enforce('public_contact', $request->ip(), 10, 600);

        $body = $request->json();
        $errors = Validator::requireFields($body, ['name', 'email', 'message']);
        if ($errors !== []) {
            Response::error('Please fill in all required fields.', 422, $errors);
        }

        $email = strtolower(trim((string) $body['email']));
        if (!Validator::validEmail($email)) {
            Response::error('Please provide a valid email address.', 422, ['email' => 'Invalid email format.']);
        }

        $type = strtoupper((string) ($body['type'] ?? 'GENERAL'));
        if (!Validator::validEnum($type, ['GENERAL', 'PARTNERSHIP', 'PROGRAM', 'MEDIA', 'TECHNOLOGY'])) {
            $type = 'GENERAL';
        }

        $id = Database::uuid();
        $name = Validator::sanitizeString((string) $body['name'], 150) ?? '';
        $phone = Validator::sanitizeString($body['phone'] ?? null, 40);
        $org = Validator::sanitizeString($body['organization'] ?? null, 200);
        $subject = Validator::sanitizeString($body['subject'] ?? 'Website Enquiry', 255) ?? 'Website Enquiry';
        $message = Validator::sanitizeString((string) $body['message'], 5000) ?? '';
        $consent = isset($body['consentGiven']) ? (int) (bool) $body['consentGiven'] : 1;

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (id, type, name, email, phone, organization, subject, message, consent_given, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$id, $type, $name, $email, $phone, $org, $subject, $message, $consent, 'NEW']);

        $notifyTo = Env::get('CONTACT_NOTIFY_EMAIL', 'info@startupjigawa.com');
        $mailSent = false;
        if ($notifyTo) {
            $mailBody = "New {$type} enquiry from {$name} ({$email})\nSubject: {$subject}\n\n{$message}";
            $mailSent = Mailer::send($notifyTo, "[Startup Jigawa Enquiry] {$subject}", $mailBody);
        }

        Response::success([
            'id' => $id,
            'stored' => true,
            'emailNotificationSent' => $mailSent,
        ], 'Your enquiry has been recorded.', 201);
    }

    public static function subscribeNewsletter(Request $request): never
    {
        RateLimiter::enforce('public_newsletter', $request->ip(), 10, 600);

        $body = $request->json();
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        if (!Validator::validEmail($email)) {
            Response::error('A valid email address is required.', 422, ['email' => 'Invalid email format.']);
        }

        $pdo = Database::connection();
        $id = Database::uuid();
        $stmt = $pdo->prepare(
            'INSERT INTO newsletter_subscribers (id, email, consent_given, status)
             VALUES (?, ?, 1, "ACTIVE")
             ON DUPLICATE KEY UPDATE status = "ACTIVE", consent_given = 1'
        );
        $stmt->execute([$id, $email]);

        Response::success(['email' => $email, 'status' => 'ACTIVE'], 'Subscribed to updates.', 201);
    }

    public static function listInquiries(Request $request): never
    {
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'inquiries.read');

        $page = $request->queryInt('page', 1);
        $perPage = $request->queryInt('per_page', 25);
        $offset = ($page - 1) * $perPage;
        $status = $request->query('status');

        $pdo = Database::connection();
        $where = '';
        $params = [];
        if ($status && Validator::validEnum($status, ['NEW', 'IN_REVIEW', 'REPLIED', 'ARCHIVED'])) {
            $where = 'WHERE status = ?';
            $params[] = $status;
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM contact_messages {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT id, type, name, email, phone, organization, subject, message, status, notes, created_at, updated_at
             FROM contact_messages {$where}
             ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        Response::success($stmt->fetchAll(), 'Inquiries retrieved.', 200, [
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
        ]);
    }

    public static function updateInquiry(Request $request, string $id): never
    {
        $user = AuthMiddleware::requireUser($request);
        Rbac::requirePermission($user, 'inquiries.manage');

        $body = $request->json();
        $status = strtoupper((string) ($body['status'] ?? ''));
        if (!Validator::validEnum($status, ['NEW', 'IN_REVIEW', 'REPLIED', 'ARCHIVED'])) {
            Response::error('Invalid inquiry status.', 422);
        }

        $notes = Validator::sanitizeString($body['notes'] ?? null, 2000);
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE contact_messages SET status = ?, notes = COALESCE(?, notes) WHERE id = ?');
        $stmt->execute([$status, $notes, $id]);

        if ($stmt->rowCount() === 0) {
            Response::error('Inquiry not found.', 404);
        }

        AuditLogger::log($user['id'], $user['email'], 'INQUIRY_UPDATED', 'contact_message', $id, ['status' => $status], $request->ip());
        Response::success(['id' => $id, 'status' => $status], 'Inquiry updated.');
    }
}


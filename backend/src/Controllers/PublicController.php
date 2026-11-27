<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class PublicController
{
    public static function settings(): never
    {
        $pdo = Database::connection();
        $stmt = $pdo->query('SELECT setting_key, setting_value FROM site_settings WHERE is_public = 1');
        $rows = $stmt->fetchAll();
        $result = [];
        foreach ($rows as $row) {
            $result[$row['setting_key']] = json_decode((string) $row['setting_value'], true);
        }
        Response::success($result, 'Public settings retrieved.');
    }

    public static function programs(Request $request): never
    {
        $page = $request->queryInt('page', 1);
        $perPage = $request->queryInt('per_page', 20);
        $offset = ($page - 1) * $perPage;
        $category = $request->query('category');
        $status = $request->query('status');
        $featured = $request->query('featured');

        $where = ['editorial_status = "PUBLISHED"'];
        $params = [];
        if ($category) {
            $where[] = 'category = ?';
            $params[] = $category;
        }
        if ($status) {
            $where[] = 'program_status = ?';
            $params[] = strtoupper($status);
        }
        if ($featured === 'true' || $featured === '1') {
            $where[] = 'featured = 1';
        }
        $whereSql = implode(' AND ', $where);

        $pdo = Database::connection();
        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM programs WHERE {$whereSql}");
        $cStmt->execute($params);
        $total = (int) $cStmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT id, title, slug, summary, description, category, delivery_mode AS deliveryMode,
                    location, start_date AS startDate, end_date AS endDate, deadline,
                    program_status AS status, featured, target_audience AS targetAudience,
                    eligibility, cover_image_url AS coverImage, application_url AS applicationUrl,
                    outcomes_json AS outcomes, published_at AS publishedAt, created_at AS createdAt, updated_at AS updatedAt
             FROM programs WHERE {$whereSql}
             ORDER BY featured DESC, created_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['featured'] = (bool) $r['featured'];
            $r['outcomes'] = $r['outcomes'] ? json_decode((string) $r['outcomes'], true) : [];
        }

        Response::success($rows, 'Programs retrieved.', 200, ['page' => $page, 'perPage' => $perPage, 'total' => $total]);
    }

    public static function programBySlug(string $slug): never
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id, title, slug, summary, description, category, delivery_mode AS deliveryMode,
                    location, start_date AS startDate, end_date AS endDate, deadline,
                    program_status AS status, featured, target_audience AS targetAudience,
                    eligibility, cover_image_url AS coverImage, application_url AS applicationUrl,
                    outcomes_json AS outcomes, published_at AS publishedAt, created_at AS createdAt, updated_at AS updatedAt
             FROM programs WHERE slug = ? AND editorial_status = "PUBLISHED" LIMIT 1'
        );
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        if (!$row) {
            Response::error('Program not found.', 404);
        }
        $row['featured'] = (bool) $row['featured'];
        $row['outcomes'] = $row['outcomes'] ? json_decode((string) $row['outcomes'], true) : [];
        Response::success($row, 'Program retrieved.');
    }

    public static function opportunities(Request $request): never
    {
        $page = $request->queryInt('page', 1);
        $perPage = $request->queryInt('per_page', 20);
        $offset = ($page - 1) * $perPage;
        $status = $request->query('status');
        $type = $request->query('type');

        $where = ['editorial_status = "PUBLISHED"'];
        $params = [];
        if ($status) {
            $where[] = 'opportunity_status = ?';
            $params[] = strtoupper($status);
        }
        if ($type) {
            $where[] = 'type = ?';
            $params[] = strtoupper($type);
        }
        $whereSql = implode(' AND ', $where);

        $pdo = Database::connection();
        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM opportunities WHERE {$whereSql}");
        $cStmt->execute($params);
        $total = (int) $cStmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT id, title, slug, summary, type, opportunity_status AS status, deadline,
                    start_date AS startDate, end_date AS endDate, location,
                    application_url AS applicationUrl, program_id AS programId,
                    featured, eligibility, published_at AS publishedAt
             FROM opportunities WHERE {$whereSql}
             ORDER BY featured DESC, deadline ASC LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['featured'] = (bool) $r['featured'];
        }

        Response::success($rows, 'Opportunities retrieved.', 200, ['page' => $page, 'perPage' => $perPage, 'total' => $total]);
    }

    public static function labs(): never
    {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            'SELECT id, name, slug, tagline, description, focus_areas_json AS focusAreas,
                    capabilities_json AS capabilities, lead_name AS leadName, lead_title AS leadTitle,
                    icon_name AS iconName
             FROM labs WHERE editorial_status = "PUBLISHED" ORDER BY display_order ASC'
        );
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['focusAreas'] = $r['focusAreas'] ? json_decode((string) $r['focusAreas'], true) : [];
            $r['capabilities'] = $r['capabilities'] ? json_decode((string) $r['capabilities'], true) : [];
        }
        Response::success($rows, 'Labs retrieved.');
    }

    public static function products(): never
    {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            'SELECT p.id, p.name, p.slug, p.tagline, p.description, p.product_status AS status,
                    p.target_users AS targetUsers, l.slug AS labSlug, p.external_url AS externalUrl, p.featured
             FROM products p
             LEFT JOIN labs l ON l.id = p.lab_id
             WHERE p.editorial_status = "PUBLISHED"
             ORDER BY p.featured DESC, p.created_at DESC'
        );
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['featured'] = (bool) $r['featured'];
        }
        Response::success($rows, 'Products retrieved.');
    }

    public static function sectors(): never
    {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            'SELECT id, name, slug, tagline, overview, challenges_json AS challengesAddressed,
                    initiatives_json AS keyInitiatives, beneficiaries_json AS beneficiaryGroups, icon_name AS iconName
             FROM sectors WHERE editorial_status = "PUBLISHED" ORDER BY display_order ASC'
        );
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['challengesAddressed'] = $r['challengesAddressed'] ? json_decode((string) $r['challengesAddressed'], true) : [];
            $r['keyInitiatives'] = $r['keyInitiatives'] ? json_decode((string) $r['keyInitiatives'], true) : [];
            $r['beneficiaryGroups'] = $r['beneficiaryGroups'] ? json_decode((string) $r['beneficiaryGroups'], true) : [];
        }
        Response::success($rows, 'Sectors retrieved.');
    }

    public static function sectorBySlug(string $slug): never
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id, name, slug, tagline, overview, challenges_json AS challengesAddressed,
                    initiatives_json AS keyInitiatives, beneficiaries_json AS beneficiaryGroups, icon_name AS iconName
             FROM sectors WHERE slug = ? AND editorial_status = "PUBLISHED" LIMIT 1'
        );
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        if (!$row) {
            Response::error('Sector not found.', 404);
        }
        $row['challengesAddressed'] = $row['challengesAddressed'] ? json_decode((string) $row['challengesAddressed'], true) : [];
        $row['keyInitiatives'] = $row['keyInitiatives'] ? json_decode((string) $row['keyInitiatives'], true) : [];
        $row['beneficiaryGroups'] = $row['beneficiaryGroups'] ? json_decode((string) $row['beneficiaryGroups'], true) : [];
        Response::success($row, 'Sector retrieved.');
    }

    public static function impactMetrics(): never
    {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            'SELECT id, name, category, numeric_value AS numericValue, display_value AS displayValue,
                    unit, definition, reporting_period_start AS reportingPeriodStart,
                    reporting_period_end AS reportingPeriodEnd, source_reference AS sourceReference,
                    verification_status AS verificationStatus, public_visibility AS publicVisibility,
                    display_order AS displayOrder
             FROM impact_metrics
             WHERE verification_status = "VERIFIED" AND public_visibility = 1
             ORDER BY display_order ASC'
        );
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['publicVisibility'] = (bool) $r['publicVisibility'];
        }
        Response::success($rows, 'Verified impact metrics retrieved.');
    }

    public static function impactStories(): never
    {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            'SELECT id, title, slug, summary, challenge, intervention, participants, solution, outcome,
                    evidence_reference AS evidenceReference, program_name AS programName,
                    cover_image_url AS coverImage, featured, published_at AS publishedAt
             FROM impact_stories
             WHERE editorial_status = "PUBLISHED" AND consent_verified = 1
             ORDER BY featured DESC, published_at DESC'
        );
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['featured'] = (bool) $r['featured'];
        }
        Response::success($rows, 'Impact stories retrieved.');
    }

    public static function partners(): never
    {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            'SELECT id, name, slug, logo_url AS logoUrl, website_url AS websiteUrl, category,
                    public_relationship_label AS publicRelationshipLabel, description,
                    public_visibility AS publicVisibility, featured
             FROM partners
             WHERE editorial_status = "PUBLISHED" AND public_visibility = 1
             ORDER BY display_order ASC, name ASC'
        );
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['publicVisibility'] = (bool) $r['publicVisibility'];
            $r['featured'] = (bool) $r['featured'];
        }
        Response::success($rows, 'Partners retrieved.');
    }

    public static function publications(Request $request): never
    {
        $page = $request->queryInt('page', 1);
        $perPage = $request->queryInt('per_page', 20);
        $offset = ($page - 1) * $perPage;

        $pdo = Database::connection();
        $total = (int) $pdo->query('SELECT COUNT(*) FROM publications WHERE editorial_status = "PUBLISHED"')->fetchColumn();
        $stmt = $pdo->query(
            "SELECT id, title, slug, summary, category, authors_json AS authors,
                    published_date AS publishedDate, cover_image_url AS coverImageUrl,
                    file_url AS fileUrl, file_size_bytes AS fileSizeBytes, download_count AS downloadCount
             FROM publications WHERE editorial_status = \"PUBLISHED\"
             ORDER BY published_date DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['authors'] = $r['authors'] ? json_decode((string) $r['authors'], true) : [];
        }
        Response::success($rows, 'Publications retrieved.', 200, ['page' => $page, 'perPage' => $perPage, 'total' => $total]);
    }

    public static function posts(Request $request): never
    {
        $page = $request->queryInt('page', 1);
        $perPage = $request->queryInt('per_page', 12);
        $offset = ($page - 1) * $perPage;

        $pdo = Database::connection();
        $total = (int) $pdo->query('SELECT COUNT(*) FROM posts WHERE editorial_status = "PUBLISHED"')->fetchColumn();
        $stmt = $pdo->query(
            "SELECT id, title, slug, excerpt, content, category, cover_image_url AS coverImageUrl,
                    author_name AS authorName, editorial_status AS status, published_at AS publishedAt,
                    read_time_minutes AS readTimeMinutes
             FROM posts WHERE editorial_status = \"PUBLISHED\"
             ORDER BY published_at DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        Response::success($stmt->fetchAll(), 'Posts retrieved.', 200, ['page' => $page, 'perPage' => $perPage, 'total' => $total]);
    }

    public static function events(): never
    {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            'SELECT id, title, slug, summary, description, type, venue, mode,
                    start_date_time AS startDateTime, end_date_time AS endDateTime,
                    registration_url AS registrationUrl, capacity, event_status AS status,
                    speakers_json AS speakers
             FROM events WHERE editorial_status = "PUBLISHED"
             ORDER BY start_date_time ASC'
        );
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['speakers'] = $r['speakers'] ? json_decode((string) $r['speakers'], true) : [];
        }
        Response::success($rows, 'Events retrieved.');
    }

    public static function team(): never
    {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            'SELECT id, name, role, department, bio, profile_pic_url AS profilePic,
                    contact_email AS contactEmail, linkedin_url AS linkedinUrl,
                    twitter_url AS twitterUrl, display_order AS displayOrder
             FROM team_members WHERE editorial_status = "PUBLISHED"
             ORDER BY display_order ASC, name ASC'
        );
        Response::success($stmt->fetchAll(), 'Team members retrieved.');
    }

    public static function pages(string $slug): never
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id, title, slug, meta_title AS metaTitle, meta_description AS metaDescription,
                    published_at AS publishedAt
             FROM pages WHERE slug = ? AND status = "PUBLISHED" LIMIT 1'
        );
        $stmt->execute([$slug]);
        $page = $stmt->fetch();
        if (!$page) {
            Response::error('Page not found.', 404);
        }

        $secStmt = $pdo->prepare(
            'SELECT section_key AS sectionKey, heading, subheading, body, data_json AS data
             FROM page_sections WHERE page_id = ? AND is_visible = 1 ORDER BY display_order ASC'
        );
        $secStmt->execute([$page['id']]);
        $sections = $secStmt->fetchAll();
        foreach ($sections as &$s) {
            $s['data'] = $s['data'] ? json_decode((string) $s['data'], true) : null;
        }
        $page['sections'] = $sections;

        Response::success($page, 'Page retrieved.');
    }
}


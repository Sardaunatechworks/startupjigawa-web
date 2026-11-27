# Phase 4 — Technical QA & Launch Preparation Checklist

Use this checklist before merging `feature/website-revamp-implementation` into `main` and deploying to production.

---

## 1. Frontend Build & Code Quality (Run on Local/CI with npm registry access)
- [ ] `npm install` completes cleanly (no `@supabase/supabase-js` in `package.json`).
- [ ] `npx tsc --noEmit` passes with 0 TypeScript errors.
- [ ] `npm run lint` passes with 0 ESLint errors.
- [ ] `npm run build` succeeds for production.

## 2. PHP REST API & MySQL Verification
- [x] `php -l` passes on all PHP files in `backend/`.
- [x] `php backend/tests/api_smoke_test.php` passes all security, JWT, and validator checks.
- [ ] `001_initial_schema.sql` and `002_seed_system_defaults.sql` executed on clean WhoGoHost MySQL database.
- [ ] `php backend/scripts/provision_admin.php` executed to create the initial `SUPER_ADMIN` account.
- [ ] `GET /api/v1/health` returns `{"success": true, "data": {"status": "ok", "database": "connected"}}`.

## 3. Security & Access Control
- [x] Zero fallback secrets or default admin credentials in source code.
- [x] Zero Supabase dependencies or runtime JSON/memory/tmp persistence.
- [x] `backend/.htaccess` blocks direct access to `.env`, `src/`, and `migrations/`.
- [x] `backend/public/uploads/.htaccess` disables PHP/script execution.
- [ ] Verified in browser: `POST /api/v1/auth/login` sets `HttpOnly; Secure` cookie, `POST /api/v1/auth/refresh` rotates token, `POST /api/v1/auth/logout` revokes session.
- [ ] Verified: unauthenticated requests to `/api/v1/admin/*` return `401`; unauthorized role actions return `403`.

## 4. Public Website, Forms & SEO
- [ ] Main navigation and `/what-we-do`, `/programs`, `/opportunities`, `/innovation`, `/sectors`, `/impact`, `/research`, `/news-events`, `/partners`, `/contact`, `/privacy`, `/terms` render cleanly on mobile, tablet, and desktop.
- [ ] `/sitemap.xml` and `/robots.txt` return valid responses.
- [ ] Contact form (`POST /api/v1/contact`) stores records in `contact_messages` and appears in `/admin/inquiries`.
- [ ] Newsletter form (`POST /api/v1/newsletter`) stores records in `newsletter_subscribers`.
- [ ] Media upload (`POST /api/v1/admin/media`) stores file in `backend/public/uploads/` and metadata in `media` table.

## 5. Content Governance & Sign-Off
- [ ] Any imported records from `import_legacy_json.php` reviewed and verified by Startup Jigawa leadership before transitioning from `DRAFT` to `PUBLISHED`.
- [ ] Partner names, relationship labels, and logo permissions confirmed.
- [ ] Impact metrics verified with source reference and reporting period.


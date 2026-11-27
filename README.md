# Startup Jigawa Ltd — Digital Innovation Center Platform

Official web platform and Content Management System for **Startup Jigawa Ltd** (`RC 7256149`), Dutse, Jigawa State, Nigeria.

---

## Architecture Overview

- **Frontend (Vercel):** Next.js 16 (App Router, React 19, TypeScript, Tailwind CSS v4) consuming the backend via `NEXT_PUBLIC_API_BASE_URL`.
- **Backend (WhoGoHost / cPanel):** Modular PHP 8.x REST API (`/api/v1`) with PDO prepared statements, server-enforced RBAC, audit logging, rate limiting, and persistent media uploads.
- **Database (WhoGoHost):** Normalized MySQL relational schema (`backend/migrations/001_initial_schema.sql`).
- **Editorial Governance:** Content supports `DRAFT → REVIEW → APPROVED → PUBLISHED → ARCHIVED` workflows, and impact metrics require `VERIFIED` status before public visibility.

---

## Public Routes

- `/` — Institutional Homepage
- `/about` — Institutional Profile, RC 7256149, Leadership & Governance
- `/what-we-do` — Six Core Practice Areas
- `/programs` — Digital Skills Academy & Training Programmes
- `/opportunities` — Open Calls, Bootcamps, Fellowships & Internships
- `/innovation` — Innovation Labs, Product Portfolio & Community-to-Policy Pathway
- `/sectors` & `/sectors/[slug]` — AgriTech, HealthTech, EduTech, GovTech & Commerce
- `/impact` — Verified Impact Metrics, MEL Protocol & Stories
- `/research` — Research Publications & Policy Briefs
- `/news-events` — Newsroom & Events
- `/partners` — Institutional & Development Partners
- `/contact` — Categorized Enquiry Forms
- `/privacy` & `/terms` — Privacy Notice (NDPA 2023) & Terms of Use

---

## Local Development

### Frontend
1. Copy `.env.example` to `.env.local` and set `NEXT_PUBLIC_API_BASE_URL`.
2. Install and run:
   ```bash
   npm install
   npm run dev
   ```

### Backend (PHP + MySQL)
1. Import `backend/migrations/001_initial_schema.sql` and `backend/migrations/002_seed_system_defaults.sql` into MySQL.
2. Copy `backend/.env.example` to `backend/.env` and configure database & `AUTH_SECRET`.
3. Provision an initial Super Admin:
   ```bash
   php backend/scripts/provision_admin.php --email="admin@startupjigawa.com" --name="Admin" --password="YourStrongPassword123!"
   ```
4. Start local PHP server:
   ```bash
   php -S localhost:8000 -t backend/public
   ```

---

## Documentation
- [System Documentation](docs/SYSTEM_DOCUMENTATION.md)
- [API Documentation (`/api/v1`)](docs/API_DOCUMENTATION.md)
- [Deployment & Migration Guide](docs/DEPLOYMENT_AND_MIGRATION_GUIDE.md)

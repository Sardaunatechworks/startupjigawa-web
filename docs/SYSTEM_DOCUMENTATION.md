# System Documentation — Startup Jigawa Web Platform

**Project:** `startup-jigawa-web` (`v0.1.0`)  
**Organization:** Startup Jigawa Ltd (CAC `RC 7256149`), Dutse, Jigawa State, Nigeria  
**Document Purpose:** Technical and architectural reference for the public institutional web platform, Staff CMS portal, API layer, authentication, and data persistence architecture.

---

## 1. System Overview & Tech Stack

The Startup Jigawa Digital Innovation Center platform is a full-stack Next.js application serving two primary surfaces:
1. **Public Institutional Portal:** Showcases Startup Jigawa's digital skills programs, open opportunities, innovation labs, homegrown products, development sectors, verified impact metrics, research publications, news/events, partners, and contact channels.
2. **Staff CMS Portal (`/admin`):** Password-protected internal dashboard for managing team members, partners, programs, opportunities, contact inquiries, hero/site settings, and media uploads.

### Core Dependencies
| Layer | Technology | Version / Notes |
|---|---|---|
| Framework | Next.js (App Router) | `16.3.8` |
| UI Runtime | React / React DOM | `19.2.8` |
| Language | TypeScript | `^5` |
| Styling | Tailwind CSS + PostCSS | `^4` (`@tailwindcss/postcss`) |
| Icons & Typography | `lucide-react`, `Plus_Jakarta_Sans` (`next/font/google`) | `lucide-react ^1.51.0` |
| Cloud Backend | Supabase JS Client | `@supabase/supabase-js ^2.117.2` |
| ORM / Schema | Prisma Schema & SQL DDL | `prisma/schema.prisma`, `prisma/schema.sql` |
| Linting | ESLint + `eslint-config-next` | `^9` / `16.3.8` |

---

## 2. Project Directory Structure

```text
startupjigawa-web/
├── data/
│   └── cms_store.json              # Local JSON CMS persistence store
├── docs/                           # Product, technical & organizational docs
│   ├── PRD.md
│   ├── TRD.md
│   ├── organizationalProfile.md
│   ├── updatedUIUXplan.md
│   └── SYSTEM_DOCUMENTATION.md
├── prisma/
│   ├── schema.prisma               # Full PostgreSQL relational schema
│   └── schema.sql                  # SQL DDL mirror
├── public/
│   ├── images/                     # Static visual assets
│   └── uploads/                    # Local fallback directory for CMS uploads
├── src/
│   ├── app/                        # Next.js App Router pages & API routes
│   │   ├── admin/                  # Protected Staff CMS pages
│   │   ├── api/                    # RESTful Route Handlers
│   │   ├── (public pages)/         # /, /about, /programs, /opportunities, etc.
│   │   ├── globals.css             # Tailwind v4 import & institutional CSS tokens
│   │   └── layout.tsx              # Root layout, fonts & SEO metadata
│   ├── components/
│   │   ├── admin/                  # AdminLayoutClient, AdminSidebar, AdminTopbar
│   │   ├── contact/                # ContactClient
│   │   ├── home/                   # 15 homepage section components
│   │   ├── layout/                 # PublicLayout, Header, Footer, MobileMenu, PageHeader
│   │   └── ui/                     # Reusable cards, badges, buttons, ImageUpload, EmptyState
│   ├── config/
│   │   ├── navigation.ts           # Main header & footer navigation trees
│   │   └── site.ts                 # Official org metadata, contact info & stats
│   ├── lib/
│   │   ├── auth.ts                 # Web Crypto HMAC-SHA256 session & credential utils
│   │   ├── cms-store.ts            # Hybrid in-memory / JSON / Supabase CMS store
│   │   ├── data.ts                 # Server-side data fetchers for public pages
│   │   ├── prisma.ts               # Safe dynamic PrismaClient initializer
│   │   ├── supabase.ts             # Safe Supabase client initializer
│   │   └── utils.ts                # Shared utility helpers
│   ├── types/
│   │   └── index.ts                # Shared TypeScript interfaces & domain enums
│   └── proxy.ts                    # Next.js 16 edge/request proxy protecting /admin
├── .env.example                    # Environment variable template
├── next.config.ts                  # Next.js configuration
├── package.json
└── tsconfig.json
```

---

## 3. Architecture & Data Persistence

### 3.1 Hybrid CMS Store (`src/lib/cms-store.ts`)
Core CMS collections (`team`, `partners`, `programs`, `opportunities`, `inquiries`, and `settings`) use a multi-tier resilient persistence strategy so the app functions both locally without a database and in production with Supabase or serverless filesystems:

1. **In-Memory Global Cache (`globalThis.__CMS_STORE_DATA__`):** Instant reads/writes within a warm runtime.
2. **Temporary Filesystem (`/tmp/startup_jigawa_cms_store.json`):** Writable fallback for serverless environments (e.g., Vercel) where the project root is read-only.
3. **Local Project Store (`data/cms_store.json`):** Persisted JSON file used in local development.
4. **Supabase Cloud Sync (`site_settings` table):** When Supabase is configured, writes perform non-blocking upserts to the `site_settings` table under keys `cms_store`, `cms_team`, `cms_partners`, `cms_programs`, `cms_opportunities`, and `cms_settings`. Reads for team, partners, programs, opportunities, and settings attempt Supabase first and fall back to the local/in-memory store.
5. **Initial Seed (`INITIAL_STORE_DATA`):** Embedded default dataset if no store file exists yet.

### 3.2 Public Data Access Layer (`src/lib/data.ts`)
Public Server Components fetch data via `src/lib/data.ts`:
- **Backed by `cms-store.ts`:** `getAllPrograms()`, `getFeaturedPrograms()`, `getOpenOpportunities()`, `getPublicPartners()`, `getTeamMembers()`, `getOrganizationSettings()`.
- **Backed by Supabase tables (returning `[]` when unconfigured):**
  - `getVerifiedImpactMetrics()` → queries `impact_metrics` filtered by `verification_status = "VERIFIED"` and `public_visibility = true`.
  - `getLatestPosts()` → queries `posts` (published).
  - `getUpcomingEvents()` → queries `events`.
  - `getProducts()` → queries `products`.
  - `getFeaturedImpactStories()` → queries `impact_stories`.

### 3.3 Supabase & Prisma Clients
- **`src/lib/supabase.ts`:** Initializes `@supabase/supabase-js` with `persistSession: false` and `autoRefreshToken: false`. On the server, it prefers `SUPABASE_SERVICE_ROLE_KEY` (bypassing RLS for administrative operations) and falls back to `NEXT_PUBLIC_SUPABASE_ANON_KEY`. Placeholder URLs/keys are detected and safely return `null`.
- **`src/lib/prisma.ts`:** Dynamically requires `@prisma/client` inside a `try/catch` block so compilation succeeds even if `prisma generate` has not been run.

### 3.4 Relational Database Schema (`prisma/schema.prisma`)
The PostgreSQL schema defines the full institutional data model:
- **Access Control & Auditing:** `User`, `Role`, `Permission`, `AuditLog`
- **Programs & Opportunities:** `ProgramCategory`, `Program`, `Opportunity`, `Application` (enums: `ProgramStatus`, `DeliveryMode`, `ContentStatus`, `OpportunityType`, `ApplicationStatus`)
- **Labs, Products & Sectors:** `Lab`, `Product`, `Sector` (enum: `ProductStatus`)
- **Impact & M&E:** `ImpactMetric`, `ImpactStory` (enums: `VerificationStatus`, `ImpactCategory`)
- **Partners & Content:** `PartnershipCategory`, `Partner`, `PublicationCategory`, `Publication`, `PostCategory`, `Post`, `Event` (enums: `PartnerRelationshipStatus`, `EventMode`, `EventStatus`)
- **Communications & Site Config:** `ContactMessage`, `NewsletterSubscriber`, `Media`, `SiteSetting`, `NavigationItem`, `Page`, `PageSection` (enums: `MessageType`, `MessageStatus`)

---

## 4. Authentication & Security (`src/lib/auth.ts` & `src/proxy.ts`)

Staff CMS authentication is implemented using stateless, signed cookies compatible with both Edge and Node.js runtimes via the Web Crypto API (`crypto.subtle`):

- **Cookie Name:** `sj_admin_session` (`httpOnly: true`, `sameSite: "lax"`, `secure: true` in production).
- **Token Format:** `<base64url(payload)>.<base64url(HMAC-SHA256(payload, AUTH_SECRET))>`.
- **Payload:** `{ email, role: "SUPER_ADMIN", exp }`. Default expiration is 7 days (or 30 days when `rememberMe` is enabled).
- **Credential Verification:** Compares submitted credentials against `ADMIN_EMAIL` and `ADMIN_PASSWORD` environment variables (with development fallbacks).
- **Route Protection (`src/proxy.ts`):**
  - Matches `/admin` and `/admin/:path*`.
  - Unauthenticated requests to any `/admin/*` route (except `/admin/login`) are redirected to `/admin/login`, preserving the target path in `?from=`.
  - Authenticated requests to `/admin/login` are redirected to `/admin/dashboard`.

---

## 5. Routing & API Reference

### 5.1 Public Pages (`src/app/`)
| Route | Description |
|---|---|
| `/` | Institutional homepage (Hero, Impact Banner, Core Focus, Dual Portal Showcase, Sectors, Partners, Team, News & Events, CTA) |
| `/about` | Organization profile (`RC 7256149`), history, leadership team, vision/mission, governance |
| `/programs` | Digital Skills Academy & training programs |
| `/opportunities` | Open calls, bootcamps, fellowships, internships |
| `/innovation` | 4 Innovation Labs, homegrown products, Community-to-Policy pathway |
| `/sectors` & `/sectors/[slug]` | Core development sectors and sector deep-dives |
| `/impact` | Verified impact metrics, M&E protocol, impact stories |
| `/research` | Publications, policy briefs, and baseline studies |
| `/news-events` | Newsroom, press statements, and events |
| `/partners` | Government, development, academic, and civil society partners |
| `/contact` | Categorized inquiry forms (`GENERAL`, `PARTNERSHIP`, `PROGRAM`, `MEDIA`, `TECHNOLOGY`) |
| `/privacy` & `/terms` | NDPA 2023 privacy policy and institutional terms of use |

### 5.2 Admin CMS Pages (`src/app/admin/`)
- `/admin` & `/admin/dashboard`: Operational overview and quick metrics
- `/admin/login`: Staff authentication portal
- `/admin/programs`: Create, edit, and manage programs
- `/admin/opportunities`: Manage open calls, fellowships, and bootcamps
- `/admin/partners`: Manage partner organizations and visibility
- `/admin/team`: Manage leadership and unit leads
- `/admin/inquiries`: View and update status (`NEW` / `REPLIED`) of contact submissions
- `/admin/settings`: Organization details, feature toggles (`applicationsEnabled`, `emailAlerts`, `maintenanceMode`), and hero configuration

### 5.3 API Route Handlers (`src/app/api/`)

#### Authentication
- `POST /api/auth/login` — Validates credentials and sets `sj_admin_session` cookie.
- `POST | GET /api/auth/logout` — Clears `sj_admin_session` cookie.
- `GET /api/auth/session` — Verifies current session cookie; returns `{ authenticated, user }` (`401` if unauthenticated).

#### CMS Management (Triggers `revalidatePath` on affected routes)
- `GET | POST /api/cms/programs` — Reads/replaces programs list; revalidates `/programs`, `/`, `/admin/programs`, `/admin/dashboard`.
- `GET | POST /api/cms/opportunities` — Reads/updates opportunities list.
- `GET | POST /api/cms/partners` — Reads/updates partners list.
- `GET | POST /api/cms/team` — Reads/updates team members list.
- `GET | POST /api/cms/inquiries` — Reads/updates inquiries list; revalidates `/admin/inquiries`, `/admin/dashboard`.
- `GET | POST /api/cms/settings` — Reads/merges settings; revalidates `/`, `/about`, `/contact`, `/admin/settings`.

#### Public Submissions & Media
- `POST /api/contact` — Validates `name`, `email`, `message`, appends a `NEW` inquiry to `cms-store.ts`, and revalidates admin inquiry views.
- `POST /api/newsletter` — Accepts JSON or form-encoded `email`, records active subscriber in Supabase `newsletter_subscribers` (if configured), and redirects to `/?subscribed=true`.
- `POST /api/upload` — Accepts `multipart/form-data` (`file`, optional `folder`). Enforces 5 MB max size and `image/jpeg`, `image/png`, `image/webp`, `image/svg+xml`, `image/gif`. Uses a 3-tier storage fallback:
  1. Supabase Storage bucket `startup-jigawa-assets` (`storage: "supabase"`)
  2. Local filesystem `public/uploads/<folder>` (`storage: "local"`)
  3. Base64 Data URL (`storage: "base64"`) for read-only serverless environments.

---

## 6. Design System & Configuration

### Design Tokens (`src/app/globals.css`)
- **Primary Green:** `#265728` (`--color-primary`), Hover `#1b411d`, Dark `#143216`, Light `#eaf4eb`, Subtle `#f3f9f4`
- **Accent Gold:** `#c28829` (`--color-accent-gold`), Amber `#fef3c7`
- **Neutrals:** Dark `#0f172a`, Charcoal `#1e293b`, Body `#334155`, Muted `#64748b`, Light `#f8fafc`, Border `#e2e8f0`
- **Typography:** `Plus Jakarta Sans` loaded via `next/font/google` (`--font-sans`).

### Site & Navigation Config
- `src/config/site.ts`: Canonical `siteConfig` (legal name, RC number `7256149`, Dutse address, contact emails/phone, social links, headline stats, operating principles).
- `src/config/navigation.ts`: `mainNavigation` (dropdown structure) and `footerNavigation` (4 column groups).

---

## 7. Environment Variables & Operations

Copy `.env.example` to `.env.local` and configure:

| Variable | Purpose |
|---|---|
| `ADMIN_EMAIL`, `ADMIN_PASSWORD`, `AUTH_SECRET` | Staff CMS login credentials & HMAC signing secret |
| `NEXT_PUBLIC_SITE_URL`, `NEXT_PUBLIC_SITE_NAME` | Canonical URL & site metadata |
| `NEXT_PUBLIC_SUPABASE_URL`, `NEXT_PUBLIC_SUPABASE_ANON_KEY`, `SUPABASE_SERVICE_ROLE_KEY` | Supabase project URL, anon key, and server service role key |
| `DATABASE_URL`, `DIRECT_URL` | PostgreSQL connection strings for Prisma |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD`, `SMTP_FROM` | Outbound email configuration |

### Common Commands
```bash
npm run dev     # Start Next.js development server
npm run build   # Build production bundle
npm run start   # Start production server
npm run lint    # Run ESLint across the codebase
```


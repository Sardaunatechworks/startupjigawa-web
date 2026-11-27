# Startup Jigawa Website Revamp
## Master Implementation Prompt for the Coding Agent

**Project:** Startup Jigawa website revamp and backend migration  
**Repository:** https://github.com/Sardaunatechworks/startupjigawa-web  
**Implementation branch:** `feature/website-revamp-implementation`  
**Source of truth:** `STARTUP JIGAWA | WEBSITE REVAMP & CONTENT BLUEPRINT` (20-page document, prepared 15 November 2026), together with the existing architecture documentation and the current repository.

---

# 1. Your role and mission

Act as a senior full-stack engineer, software architect, security-conscious backend developer, UI/UX implementer, and technical QA lead.

Your task is to inspect, revamp, migrate, test, and document the existing Startup Jigawa website. This is an implementation task, not merely a design proposal or a planning exercise.

Work directly in the existing repository. Preserve useful existing functionality and content structures where they are sound. Improve and consolidate the current platform rather than rebuilding blindly or assuming that every required section is missing.

The finished website must present Startup Jigawa clearly as a digital innovation, entrepreneurship, and civic technology organisation headquartered in Dutse, working with young people, businesses, communities, and institutions to develop practical skills, homegrown solutions, and evidence-informed development outcomes.

The website must help visitors:
- Understand Startup Jigawa, its purpose, approach, and governance.
- Discover programmes, opportunities, innovation work, products, and community activities.
- Explore verified impact, research, publications, and stories.
- Understand how to partner or collaborate with the organisation.
- Contact the organisation through reliable forms and contact channels.

Do not stop after producing an audit or implementation plan. Complete the implementation, validate it, and provide a clear handover report.

# 2. Mandatory project architecture

Use this approved architecture throughout the final system.

## Frontend
- Next.js with React and TypeScript.
- Tailwind CSS, following the version and conventions already established in the repository where practical.
- Deploy the frontend on Vercel.
- Build responsive, accessible, mobile-first pages.
- Consume backend data through a documented HTTPS JSON REST API.

## Backend
- PHP REST API hosted on WhoGoHost/cPanel.
- Use a maintainable, modular PHP structure and secure server-side configuration.
- Use MySQL as the primary relational database hosted on WhoGoHost.
- Implement server-side validation, authentication, authorisation, logging, and error handling.

## Media and uploads
- Store uploaded media in persistent server-managed storage on the WhoGoHost hosting environment, subject to the hosting plan's available storage and permissions.
- Store media metadata and file paths in MySQL.
- Do not rely on Vercel's local filesystem, `/tmp`, or in-memory storage for persistent application data or uploaded files.

## API configuration
- The frontend must use a configurable environment variable such as `NEXT_PUBLIC_API_BASE_URL`.
- Keep private keys, database credentials, session secrets, mail credentials, and other secrets exclusively on the server.
- Document the expected production API base URL. A suitable target is `https://api.startupjigawa.com/api/v1`, subject to confirmation that the domain and hosting configuration are available.

## Explicitly prohibited
- Do not use Supabase in the final implementation.
- Remove Supabase client dependencies, environment variables, storage integration, authentication dependencies, database assumptions, and sync logic.
- Do not replace Supabase with another hosted backend-as-a-service.
- Do not use local JSON files, `/tmp`, or in-memory stores as production persistence.
- Do not leave fake data, demo credentials, insecure fallback secrets, or placeholder success responses in production code.

Before assuming exact PHP, MySQL, or MariaDB versions, inspect the available WhoGoHost environment or document the minimum supported versions and verify them during deployment preparation.

# 3. Required agent execution protocol

Follow this sequence.

1. Inspect the repository, current branch, package scripts, dependencies, routes, components, API routes, authentication implementation, database files, CMS structures, and deployment configuration.
2. Read the supplied website blueprint and architecture documents. Treat the blueprint as the primary source for information architecture, governance, content requirements, and acceptance criteria.
3. Produce a concise initial audit identifying existing functionality to retain, defects to fix, Supabase dependencies to remove, and migration risks.
4. Implement the approved architecture and website revamp in logical, reviewable phases.
5. Run relevant checks after each phase. Fix failures before proceeding.
6. Add or update tests, migrations, API documentation, environment examples, and deployment instructions.
7. Review the completed work against the acceptance checklist in this prompt and the source blueprint.
8. Summarise completed work, outstanding external configuration, test results, deployment steps, and any items requiring Startup Jigawa approval.

Do not silently skip requirements. Maintain a checklist and mark each item as complete, blocked, or deferred with a reason. Do not invent organisational facts to make a page look complete. Do not ask the user questions for information that can be established from the repository or supplied documents. If a genuine blocker requires a decision or external credential, record it clearly and continue with independent work.

Use small, meaningful commits where repository access permits. Keep all work on the implementation branch. Do not deploy to production or merge into the production branch without explicit approval.

# 4. Repository inspection and existing-system audit

Inspect the current codebase before making architectural changes.

Pay particular attention to the following known areas and risks, and verify their current state rather than assuming they remain unchanged:

- `package.json` and installed dependencies.
- Next.js routes, layouts, components, and styling.
- Existing API routes for authentication, CMS, contact, newsletter, and uploads.
- `src/lib/auth.ts`, `src/proxy.ts`, `src/lib/cms-store.ts`, `src/lib/data.ts`, and `src/lib/supabase.ts`, if still present.
- Existing SQL and Prisma schema files.
- Admin dashboard and CMS modules.
- Vercel configuration and environment variables.
- Existing content models and relationships.

The previous audit identified potential problems that must be checked and resolved if still present:

- Hardcoded or fallback authentication secrets.
- Default administrator credentials embedded in source code.
- Session or role checks that protect only page routes while leaving API routes unprotected.
- CMS data stored in local JSON, `/tmp`, or process memory.
- Supabase storage or sync logic.
- Fake or unverified initial content, including programme, team, partner, and impact claims.
- Upload endpoints without adequate authentication, authorisation, validation, or path-traversal protection.
- Newsletter or contact endpoints reporting success when no message was actually delivered or stored.
- Demo programmes reappearing when the CMS returns an empty dataset.
- Hardcoded impact figures or partner counts displayed on the dashboard or public pages.
- Inconsistent or incomplete database schemas and unused Prisma runtime code.

Remove or fix these issues. Do not merely hide them in the UI.

# 5. Website information architecture and sitemap

Use the following sitemap as the target information architecture. Reuse and improve existing routes where appropriate. Avoid creating duplicate pages for content that already has a suitable route.

## 5.1 Home
Create a clear homepage that communicates:
- Who Startup Jigawa is.
- Its mission and organisational positioning.
- Its key areas of work.
- Current programmes and opportunities, when verified.
- Innovation labs and products.
- Evidence-backed impact and stories.
- Partners, where relationships and logo use are approved.
- Clear calls to action for learners, entrepreneurs, partners, and community members.

## 5.2 About Us
Include:
- Who We Are.
- Our Journey.
- Vision, Mission, and Values.
- Leadership and Governance.
- Our Approach.
- Policies and Accountability.

## 5.3 What We Do
Present the organisation's work in clear, understandable categories, including:
- Digital Skills and Learning.
- Entrepreneurship and Startup Development.
- Civic Technology and Innovation.
- Research, Data, and Evidence.
- Ecosystem Development.
- Inclusion and Community Development.

## 5.4 Programmes
Support programme discovery and filtering by relevant categories, such as:
- Digital Skills Academy.
- National initiatives.
- Startup incubation and entrepreneurship.
- Women and girls in technology.
- Civic innovation.
- Community programmes.
- Past and completed programmes.

Each programme should have a clear status, description, target audience, eligibility where applicable, dates, location or delivery mode, application details, and relevant links. Only publish verified information.

## 5.5 Innovation
Include:
- Innovation Labs.
- Product Portfolio.
- Startup Directory, where approved and populated.
- Challenges and innovation activities.
- Community-to-policy pathway.

## 5.6 Impact and Knowledge
Include:
- Impact dashboard.
- Impact stories.
- Reports.
- Research and publications.
- Case studies.
- Toolkits and learning resources.
- Monitoring, Evaluation, and Learning (MEL) information.

## 5.7 Community and Opportunities
Include:
- Community.
- Alumni, where verified.
- Mentors.
- Volunteers.
- Jobs.
- Scholarships.
- Fellowships.
- Grants.
- Events.

An opportunity portal, startup directory, alumni network, and ecosystem map may be delivered in later phases if they are not part of the agreed minimum viable revamp. Do not create empty or misleading modules merely to make the sitemap appear complete.

## 5.8 Partners
Explain partnership opportunities and display only approved partner names, logos, descriptions, and relationship claims.

## 5.9 News and Media
Support:
- News and announcements.
- Events.
- Stories.
- Media resources and approved downloads.

## 5.10 Contact
Provide accurate contact information and reliable enquiry forms with appropriate privacy information.

## 5.11 Policies
Maintain relevant policy pages, including privacy and terms, and add other approved accountability or safeguarding policies where supplied.

# 6. Content accuracy and editorial governance

The supplied blueprint is the source of truth for the website's structure and governance. It is not permission to invent facts that the source does not verify.

The following must be confirmed by Startup Jigawa before public publication:
- Organisational facts and historical milestones.
- Impact figures and their definitions, time periods, and sources.
- Programme names, status, dates, eligibility, and application deadlines.
- Partner relationships and permission to display partner logos.
- Leadership, team titles, biographies, and governance claims.
- Product descriptions, ownership, and current status.
- Testimonials, photographs, and participant stories.
- Institutional statements and policy documents.

Where information is missing or unverified:
- Do not fabricate it.
- Do not convert estimates into facts.
- Do not publish invented names, dates, statistics, partnerships, or testimonials.
- Use an appropriate CMS draft or pending-verification status.
- If a public page needs a section before content is approved, use concise neutral copy that does not make unsupported claims, or omit the claim until verified.

Do not treat old demo content as genuine organisational information.

## 6.1 Editorial ownership model

Support the following publishing responsibilities in the CMS and documented workflow:

- Executive Director or designated approver: final approval for sensitive institutional claims, partner references, and official statements.
- Programme Lead: verifies programme details, status, eligibility, and dates.
- Communications/Content Editor: checks language, accessibility, consistency, and links.
- Monitoring, Evaluation, and Research Lead: verifies impact figures, reports, and evidence.
- Partnerships Lead: verifies partner names, relationships, and logo permissions.
- Web Administrator/Developer: publishes approved content and checks the live result.

## 6.2 Publishing workflow

Implement or document a workflow equivalent to:

1. Content owner submits a draft and supporting evidence.
2. Relevant lead verifies factual accuracy.
3. Communications editor checks language, accessibility, brand consistency, and links.
4. Designated approver signs off sensitive claims, partner references, and institutional statements.
5. Web administrator publishes and checks the live page.
6. Content owner is responsible for review at the next scheduled review date.

The CMS should support draft, review, approved, published, and archived states where relevant. Record author, reviewer/approver, timestamps, and status changes.

## 6.3 Publishing rhythm

Document the following recommended rhythm:
- News and programme updates: at least twice per month when there is substantive activity.
- Events: update promptly.
- Opportunities: publish and update only when verified.
- Impact stories: monthly or at meaningful programme milestones.
- Research and publications: publish when approved.
- Impact dashboard: quarterly or whenever verified data changes.
- Institutional pages: review every six months and after organisational changes.

## 6.4 Content quality checklist

Before publication, verify:
- Figures have a traceable source, definition, and reporting period.
- Programme status and deadlines are current.
- Partner descriptions and relationships are accurate and approved.
- Images, testimonials, and participant stories have appropriate approval and consent.
- Names, titles, dates, and locations are correct.
- The content has a clear audience and call to action.
- Links, downloads, and forms work.
- The page works on mobile and meets accessibility requirements.
- A content owner and next review date are recorded.

# 7. CMS and administration

Build a secure, usable admin experience that allows authorised staff to manage the website without editing code.

The CMS should cover the content types that are required by the existing site and approved blueprint, including:

- Pages and page sections.
- Programmes.
- Opportunities.
- Innovation labs.
- Products.
- Development sectors.
- Impact metrics.
- Impact stories.
- Partners.
- Publications and reports.
- News posts.
- Events.
- Team members.
- Contact submissions.
- Media assets.
- Site settings and navigation.

Reuse and refine existing data models where appropriate. Avoid unnecessary duplication.

## 7.1 CMS requirements

- Create, read, update, and archive content.
- Support draft, review, approval, publication, and archival states as appropriate.
- Validate required fields.
- Support slugs and prevent duplicate slugs.
- Support featured images and media metadata.
- Support publication and expiry dates where relevant.
- Support sorting and ordering.
- Provide search and filtering for large content lists.
- Provide pagination for list views.
- Display useful empty states without inserting demo content.
- Confirm destructive actions.
- Record created and updated timestamps and relevant user attribution.
- Provide clear validation and error messages.

## 7.2 Role-based access control

Implement server-enforced role-based access control. Existing role concepts may include:

- `SUPER_ADMIN`
- `ADMIN`
- `CONTENT_MANAGER`
- `PROGRAM_MANAGER`
- `RESEARCH_EDITOR`
- `COMMUNICATIONS_OFFICER`
- `REVIEWER`

Map permissions to actual CMS actions. Do not rely on hiding buttons or restricting frontend pages as the only access control. Every protected API endpoint must verify authentication and permission on the server.

Document the permission matrix. Apply least privilege.

# 8. PHP REST API

Build a versioned REST API using PHP.

Suggested base path:

`/api/v1`

Suggested production base URL:

`https://api.startupjigawa.com/api/v1`

This is a target example, not confirmation that the subdomain has already been provisioned.

## 8.1 API design

- Use HTTPS in production.
- Use JSON request and response bodies except for binary file delivery.
- Use consistent HTTP status codes.
- Validate all inputs server-side.
- Use prepared statements or a well-maintained database abstraction to prevent SQL injection.
- Centralise error handling.
- Avoid exposing stack traces, database errors, secrets, or internal paths to clients.
- Add pagination, filtering, and sorting where appropriate.
- Add request size limits and rate limits to sensitive endpoints.
- Document endpoints, parameters, authentication requirements, permissions, and response structures.

Use a consistent response format, for example:

```json
{
  "success": true,
  "message": "Request completed.",
  "data": {},
  "meta": {}
}
```

For errors, return a safe, consistent structure with a useful message and, where appropriate, field-level validation errors. Do not expose internal exception details.

## 8.2 API resource groups

Provide endpoints for the required resources, including:
- Authentication and session management.
- Public site settings and navigation.
- Pages.
- Programmes.
- Opportunities.
- Innovation labs.
- Products.
- Sectors.
- Impact metrics and stories.
- Partners.
- Publications.
- News and events.
- Team members.
- Contact submissions.
- Newsletter subscriptions, if the feature is retained.
- Media uploads and media management.

Separate public read access from authenticated administrative operations.

## 8.3 Public and admin API rules

- Public endpoints must expose only content approved for public visibility and publication.
- Draft, pending-review, archived, private, and unpublished content must not leak through public API responses.
- Admin endpoints must authenticate the user and enforce the relevant permission.
- Do not trust role values or user IDs sent by the browser.
- Do not expose private contact submissions or personal information through public endpoints.
- Do not report that an email or newsletter subscription succeeded unless it was actually stored or successfully handed to the configured delivery service.

# 9. Authentication and security

Replace the existing authentication implementation with secure server-side authentication appropriate to the approved PHP/MySQL architecture.

Requirements:
- No hardcoded default admin password.
- No hardcoded or fallback production secret.
- Generate and configure secrets through server environment/configuration.
- Hash passwords using PHP's secure password hashing functions.
- Verify passwords securely.
- Use secure session handling.
- Regenerate session identifiers after login and privilege changes.
- Enforce session expiry and logout.
- Protect against brute-force attempts with rate limiting or progressive delays.
- Record relevant security events without logging passwords, tokens, or other secrets.
- Validate and authorise every protected API request.
- Protect state-changing requests against CSRF where cookie-based authentication is used.
- Use secure, HttpOnly cookies and appropriate SameSite settings.
- Configure CORS with an explicit allowlist of trusted frontend origins. Never use wildcard origins with credentialed requests.
- Validate content types, payload sizes, and uploaded file types.
- Apply output encoding and safe rendering to reduce XSS risk.
- Use prepared database statements.
- Protect against path traversal and unsafe file names.
- Keep secrets out of source control and client-side bundles.
- Provide secure initial administrator provisioning through a one-time setup or controlled server-side process. Do not ship working default credentials.

## 9.1 Cross-origin authentication and domain strategy

The frontend and API will be hosted separately. Design authentication deliberately rather than assuming browser cookies will work across unrelated domains.

Preferred production arrangement:
- Frontend: `www.startupjigawa.com`
- API: `api.startupjigawa.com`

These should be configured under the same registrable domain where possible. Confirm the actual domain setup before deployment.

If cookie-based sessions are used:
- Set `Secure` and `HttpOnly`.
- Choose `SameSite` deliberately based on the final domain arrangement.
- Configure credentialed CORS for the exact frontend origin.
- Implement CSRF protection.
- Test login, session persistence, refresh, logout, and protected requests in supported browsers.

If the actual deployment domains require cross-site cookies, test browser third-party-cookie restrictions. Do not assume that `SameSite=None; Secure` guarantees reliable sessions in every browser.

If cookie sessions cannot be made reliable in the confirmed hosting arrangement, use a carefully designed token-based approach with short-lived access credentials, refresh-token rotation, revocation, and secure storage. Do not put long-lived sensitive tokens in `localStorage`.

Document the chosen authentication model and its security trade-offs.

# 10. MySQL database

Use MySQL as the system of record.

Inspect the existing schema and data models before designing migrations. Reuse valid structures and create normalised relational tables for the actual content types. Do not store the entire CMS as one generic JSON blob.

The database should support, where required by the approved scope:
- Users.
- Roles and permissions.
- Sessions or refresh-token records, depending on the authentication design.
- Pages and page sections.
- Programmes.
- Opportunities.
- Innovation labs.
- Products.
- Sectors.
- Impact metrics.
- Impact stories.
- Partners.
- Publications.
- Posts/news.
- Events.
- Team members.
- Contact submissions.
- Newsletter subscriptions, if retained.
- Media assets.
- Site settings.
- Audit logs and content approval history.

Requirements:
- Use appropriate primary and foreign keys.
- Add indexes for frequently queried fields.
- Enforce uniqueness for emails and slugs where appropriate.
- Use suitable data types and constraints.
- Store timestamps consistently.
- Use transactions for multi-step operations.
- Avoid destructive schema changes without a migration and backup plan.
- Provide versioned, repeatable SQL migrations.
- Provide a documented seed process that creates only safe system defaults and no fabricated public organisational claims.

# 11. Data migration and Supabase removal

Migrate the application from Supabase and any temporary local storage to the PHP/MySQL architecture.

Perform a complete dependency and reference audit for:
- Supabase JavaScript packages.
- Supabase client initialisation.
- Supabase environment variables.
- Supabase authentication.
- Supabase database queries.
- Supabase Storage.
- Supabase sync or realtime functionality.
- Supabase-specific SQL or schema assumptions.
- Documentation and deployment instructions that mention Supabase as a runtime dependency.

Replace each required function with the PHP API/MySQL/media implementation.

Do not simply delete dependencies while leaving broken imports or dead features.

## 11.1 Migration safety

- Inspect whether real content exists in the current Supabase project or local CMS store.
- Identify what data is genuine, what is demo content, and what is unverified.
- Export and back up relevant data before migration if access is available.
- Map source fields to the new MySQL schema.
- Preserve valid content and relationships.
- Do not migrate fake demo data as genuine public content.
- Do not silently discard real submissions, users, or approved content.
- Provide migration scripts or a documented repeatable procedure.
- Validate record counts and relationships after migration.
- Keep a rollback and backup procedure for production cutover.

If access to the Supabase project is unavailable, do not pretend that data migration has been completed. Prepare the migration tooling and clearly document the external export/import step that remains.

# 12. Media upload and file management

Implement secure, persistent media handling on the PHP backend.

Requirements:
- Restrict uploads to approved file types.
- Validate MIME type and file extension.
- Set file-size limits.
- Generate safe, unique file names.
- Never trust user-supplied file paths.
- Prevent executable uploads from being served or run.
- Store media metadata in MySQL.
- Support authorised upload, listing, and deletion operations.
- Support image alt text and captions where appropriate.
- Use a predictable media URL strategy.
- Handle failed uploads without reporting success.
- Ensure uploaded media persists across deployments.
- Document storage paths, permissions, backups, and capacity considerations.

If image processing or thumbnail generation is added, ensure it is compatible with the actual WhoGoHost PHP environment and document required extensions.

# 13. Frontend implementation and visual direction

Revamp the frontend into a polished, credible, modern organisational website.

The visual direction should be:
- Professional and institutional, while remaining welcoming to young people and entrepreneurs.
- Clean, contemporary, and easy to navigate.
- Mobile-first and responsive.
- Content-led, with clear hierarchy and readable typography.
- Consistent across pages and reusable components.
- Fast on low-bandwidth connections.
- Accessible and usable without unnecessary animation.

Avoid:
- Excessive gradients, glowing effects, and decorative animation.
- Generic AI-generated-looking layouts.
- Overuse of carousels.
- Dense blocks of text without hierarchy.
- Fake statistics and fabricated testimonials.
- Empty sections and dead buttons.
- Unnecessary visual complexity.

Build a coherent design system covering:
- Colour tokens.
- Typography.
- Spacing.
- Buttons and links.
- Cards.
- Form controls.
- Navigation.
- Page headers.
- Content sections.
- Alerts and status labels.
- Loading, empty, error, and success states.

Use authentic, approved organisational imagery where available. Do not invent photos of real staff, participants, events, or partners. If assets are missing, use neutral visual treatment until approved assets are supplied.

## 13.1 User experience

- Make the primary navigation clear on desktop and mobile.
- Ensure all calls to action have real destinations or working actions.
- Provide breadcrumbs where they improve orientation.
- Provide useful loading, empty, error, and success states.
- Use accessible form labels and validation messages.
- Avoid layout shifts where possible.
- Ensure long pages have clear section navigation where useful.
- Make the site usable on small screens and touch devices.

# 14. SEO, accessibility, privacy, and performance

## 14.1 SEO
Implement:
- Unique page titles and meta descriptions.
- Canonical URLs.
- Open Graph metadata.
- Descriptive URLs and slugs.
- XML sitemap.
- Robots configuration.
- Appropriate redirects from legacy routes where needed.
- Structured data only where the organisation and content genuinely qualify.
- Descriptive internal links and image alt text.

Do not add fabricated ratings, reviews, addresses, events, or other structured data.

## 14.2 Accessibility
Target WCAG 2.2 AA where practical.

Check:
- Keyboard navigation.
- Visible focus indicators.
- Colour contrast.
- Semantic headings and landmarks.
- Form labels and error announcements.
- Alternative text for meaningful images.
- Accessible menus and dialogs.
- Reduced-motion preferences.
- Responsive text and zoom behaviour.

## 14.3 Privacy and data protection
- Provide an accurate privacy notice.
- Collect only information needed for the stated purpose.
- Explain why contact or application data is collected.
- Avoid exposing personal data in public API responses.
- Apply appropriate access controls and retention practices.
- Include consent and safeguarding checks for participant stories, photographs, and testimonials.
- Align implementation with applicable Nigerian data protection requirements, including the Nigeria Data Protection Act, and obtain organisational/legal review of policy wording.

Do not claim legal compliance solely because a privacy page exists.

## 14.4 Performance
- Optimise images and fonts.
- Avoid unnecessary client-side JavaScript.
- Use server rendering or static generation where appropriate.
- Cache public content safely.
- Paginate large datasets.
- Avoid unnecessary API calls.
- Test on mobile-sized viewports and constrained network conditions.

# 15. Forms, enquiries, and notifications

Review and implement the forms that are actually part of the approved website scope, including contact and newsletter forms if retained.

Requirements:
- Validate fields on both client and server.
- Include spam and abuse protection appropriate to the hosting environment.
- Store submissions securely in MySQL.
- Provide clear success and failure feedback.
- Do not claim an email was sent unless the configured mail service confirms delivery or acceptance.
- Configure SMTP or the approved email delivery mechanism using server-side secrets.
- Do not print sensitive submission contents to production logs.
- Restrict administrative access to submissions.
- Document notification configuration and test delivery.

# 16. Testing and quality assurance

Implement a practical test strategy covering the frontend, API, database, security, and deployment configuration.

## 16.1 Frontend checks
- Production build succeeds.
- TypeScript checks pass.
- Linting passes.
- Main routes render.
- Navigation and calls to action work.
- Forms validate and submit correctly.
- Loading, empty, error, and success states work.
- Responsive layouts work on mobile, tablet, and desktop.
- No obvious console errors or broken assets.

## 16.2 API and backend checks
- Public endpoints return only public content.
- Protected endpoints reject unauthenticated requests.
- Role and permission enforcement works server-side.
- Validation rejects malformed and invalid inputs.
- SQL injection protections are in place.
- Upload restrictions work.
- Contact and newsletter submissions are handled honestly.
- Pagination and filtering work.
- Error responses do not expose secrets or internal stack traces.

## 16.3 Database checks
- Migrations run on a clean database.
- Foreign keys and constraints behave correctly.
- Seed process is safe and repeatable.
- Transactions protect multi-step operations.
- Backup and restore procedures are documented and tested where environment access permits.

## 16.4 Security checks
- No default credentials remain.
- No fallback production secrets remain.
- No secrets are committed or exposed to client bundles.
- API authorisation is enforced independently of the frontend.
- CORS is restricted.
- CSRF protection is tested where applicable.
- Uploads cannot execute server-side.
- Rate limits protect sensitive endpoints.
- Public APIs do not disclose private records.

## 16.5 Accessibility and SEO checks
- Keyboard-only navigation is usable.
- Focus states are visible.
- Form controls have labels.
- Heading hierarchy is logical.
- Images have suitable alt text.
- Metadata and canonical URLs are present.
- Sitemap and robots configuration are valid.
- Redirects are tested.

# 17. Deployment and environment configuration

## 17.1 Vercel frontend
Prepare:
- Production build configuration.
- Vercel environment variables.
- API base URL configuration.
- Domain configuration instructions.
- Preview deployment guidance.
- Cache and revalidation behaviour.

Only public configuration values may use `NEXT_PUBLIC_` variables.

## 17.2 WhoGoHost backend
Prepare:
- PHP application deployment structure suitable for cPanel.
- API entry point and routing.
- MySQL database and user setup instructions.
- Secure configuration outside the public web root where supported.
- File storage directory and permissions.
- HTTPS configuration requirements.
- Cron jobs only if the implemented features require them.
- PHP extension and version requirements.
- Error logging and backup guidance.

Do not assume SSH, Composer, shell access, or a particular PHP version is available. Verify hosting capabilities and provide a compatible deployment path. If Composer is used, document how dependencies are installed or deployed in the actual hosting environment.

## 17.3 Environment example
Provide a safe `.env.example` or equivalent configuration template with placeholder values only. Never commit actual credentials.

Document all required variables, their purpose, and whether they belong on Vercel or WhoGoHost.

# 18. Minimum viable revamp and phased delivery

Use the blueprint's phased approach. Prioritise a complete, reliable core website before optional ecosystem features.

## Phase 0: Validation and audit
- Inspect the repository and source documents.
- Confirm current routes, content, data models, integrations, and deployment setup.
- Identify content requiring organisational verification.
- Confirm hosting constraints and migration dependencies.
- Produce the audit and implementation checklist.

## Phase 1: Foundation
- Establish the PHP API and MySQL architecture.
- Create database migrations.
- Implement secure authentication and server-side RBAC.
- Implement core API infrastructure.
- Remove Supabase dependencies from the core application.
- Connect the Next.js frontend to the API.
- Establish the design system and shared layout.

## Phase 2: Core website and evidence-backed portfolio
- Revamp the homepage.
- Implement About and leadership structures.
- Implement What We Do.
- Implement programmes and opportunities.
- Implement innovation labs and product portfolio.
- Implement partners.
- Implement impact methodology and approved metrics.
- Implement news and stories.
- Implement contact and privacy pages.
- Populate only verified content.

## Phase 3: Knowledge and engagement
- Implement reports and publications.
- Improve community and opportunity discovery.
- Add approved stories and case studies.
- Add additional directory or alumni functionality only if it is approved and supported by available data.

## Phase 4: Technical QA and launch preparation
- Complete security, accessibility, SEO, performance, and responsive checks.
- Test forms, notifications, media uploads, and admin workflows.
- Validate database migrations and backups.
- Prepare deployment and rollback instructions.
- Obtain organisational content approval.

## Phase 5: Continuous improvement
- Document monthly content maintenance.
- Review impact data quarterly or when it changes.
- Review institutional pages every six months and after organisational changes.
- Track defects and improvements through the repository's issue or project workflow.

# 19. Acceptance criteria

The implementation is not complete until the following are satisfied or explicitly recorded as blocked by an external dependency.

## Website and content
- Main navigation links resolve correctly.
- Priority pages are complete and contain no unintended placeholders or empty sections.
- Public content is based on verified information.
- Impact figures include definitions, reporting periods, and sources.
- Active opportunities have accurate details, deadlines, and working links.
- Expired opportunities are closed or archived.
- Partner logos and descriptions are approved.
- Forms deliver or store submissions correctly and include suitable privacy information.
- The website works on mobile, tablet, and desktop.

## CMS and permissions
- Authorised staff can manage required content types.
- Draft, review, approval, publication, and archive states work as designed.
- Role permissions are enforced by the backend.
- Public endpoints never expose unpublished or private content.
- Audit history is available for important content and administrative actions.

## Architecture and migration
- Frontend is deployed or prepared for Vercel.
- PHP REST API is deployed or prepared for WhoGoHost.
- MySQL is the persistent database.
- Media uploads use persistent backend storage.
- Supabase is no longer a runtime dependency.
- Production persistence does not depend on local JSON, `/tmp`, or process memory.
- Data migration and rollback steps are documented.
- No credentials or production secrets are committed.

## Quality and operations
- Production build and relevant automated checks pass.
- Security checks are completed.
- Accessibility and SEO checks are completed.
- Backups and restore instructions are documented.
- Admin access is provisioned securely.
- Leadership/content approval is obtained before public launch.

# 20. Required deliverables

At completion, provide:

1. Updated Next.js frontend in the existing repository.
2. PHP REST API implementation.
3. MySQL schema and versioned migration scripts.
4. Secure authentication and role-based access control.
5. CMS/admin functionality for the approved content modules.
6. Persistent media upload and management.
7. Supabase removal and migration work.
8. API documentation.
9. `.env.example` and environment configuration documentation.
10. Deployment guide for Vercel and WhoGoHost/cPanel.
11. Database backup, restore, and migration instructions.
12. Test coverage or documented test procedures.
13. Updated README.
14. A final implementation report listing:
    - What was implemented.
    - Important files and architectural decisions.
    - Tests run and their results.
    - Migration status.
    - Deployment steps.
    - External credentials or hosting configuration still required.
    - Content requiring Startup Jigawa verification or approval.
    - Known limitations and deferred items.

# 21. Final operating rules

- Work in the existing repository and preserve valid functionality.
- Follow the supplied blueprint and approved architecture.
- Do not use Supabase in the final system.
- Do not invent organisational facts, statistics, people, programmes, partners, or testimonials.
- Do not leave fake data or demo credentials in production.
- Do not claim a migration, test, email delivery, or deployment succeeded unless it actually did.
- Do not use insecure shortcuts to make authentication or uploads appear functional.
- Do not replace real content with generic filler.
- Do not leave dead buttons, broken links, or misleading success messages.
- Keep code maintainable, typed where applicable, documented, and consistent with the repository.
- Record blockers honestly and continue with work that is not blocked.
- Do not deploy to production or merge to the production branch without approval.

**Begin by inspecting the repository and the supplied source documents. Then execute the implementation phases through completion.**

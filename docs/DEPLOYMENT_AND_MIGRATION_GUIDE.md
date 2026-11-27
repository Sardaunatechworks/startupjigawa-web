# Deployment, Migration & Operations Guide

This guide covers deploying the **Next.js Frontend (Vercel)** and the **PHP 8.x REST API + MySQL Database (WhoGoHost / cPanel)** without Composer or SSH dependencies.

---

## 1. WhoGoHost / cPanel Backend & MySQL Setup

### 1.1 Minimum Hosting Requirements
- PHP `8.1` or higher (tested on PHP `8.5.9`) with extensions: `pdo_mysql`, `fileinfo`, `json`, `openssl`, `mbstring`.
- MySQL `8.0+` or MariaDB `10.6+`.
- Apache with `mod_rewrite` and `mod_headers` enabled.
- HTTPS enabled (AutoSSL / Let's Encrypt in cPanel) on `api.startupjigawa.com`.

### 1.2 MySQL Database & Schema Setup
1. In cPanel → **MySQL Databases**, create a database (e.g., `startupj_cms`) and a dedicated user (e.g., `startupj_api`) with a strong password. Grant **ALL PRIVILEGES** on `startupj_cms` to `startupj_api`.
2. Open **phpMyAdmin**, select `startupj_cms`, and import in order:
   - `backend/migrations/001_initial_schema.sql`
   - `backend/migrations/002_seed_system_defaults.sql`

### 1.3 Deploying PHP Files Safely
1. Upload the `backend/` folder outside `public_html` (e.g., `/home/<cpanel_user>/startupjigawa-api/`).
2. Point the subdomain `api.startupjigawa.com` DocumentRoot to `/home/<cpanel_user>/startupjigawa-api/public` (or symlink/copy `backend/public/*` into `public_html/api/` while keeping `src/`, `config/`, `migrations/`, and `.env` outside `public_html`).
3. Create `/home/<cpanel_user>/startupjigawa-api/.env` from `backend/.env.example` and populate real credentials:
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
   - `AUTH_SECRET` (generate a 64-char random hex string)
   - `CORS_ALLOWED_ORIGINS="https://www.startupjigawa.com,https://startupjigawa.com"`
   - `APP_PUBLIC_URL="https://api.startupjigawa.com"`
4. Ensure `backend/public/uploads/` is writable (`chmod 755`) and verify `backend/public/uploads/.htaccess` is present so PHP execution is disabled inside `uploads/`.

### 1.4 Provisioning the Initial Super Admin
Run once via cPanel Terminal (or local tunnel):
```bash
php backend/scripts/provision_admin.php \
  --email="admin@startupjigawa.com" \
  --name="Startup Jigawa Admin" \
  --password="YOUR_STRONG_PASSWORD_12+_CHARS"
```

---

## 2. Vercel Frontend Setup

1. Connect the GitHub repository to Vercel (branch: `main` after PR review).
2. Configure **Environment Variables** in Vercel Project Settings (only public values use `NEXT_PUBLIC_`):
   - `NEXT_PUBLIC_API_BASE_URL` = `https://api.startupjigawa.com/api/v1`
   - `NEXT_PUBLIC_SITE_URL` = `https://www.startupjigawa.com`
   - `NEXT_PUBLIC_SITE_NAME` = `Startup Jigawa Digital Innovation Center`
3. Build command: `npm run build` (Next.js App Router).
4. Configure custom domain `www.startupjigawa.com` with HTTPS enforced.

---

## 3. Data Migration & Rollback

### Importing Legacy JSON Data (Optional)
Legacy records from `data/cms_store.json` are **not** used at runtime. To inspect or import them into MySQL as `DRAFT` records for editorial verification:
```bash
php backend/scripts/import_legacy_json.php --dry-run
php backend/scripts/import_legacy_json.php
```
All imported records remain in `DRAFT` status until reviewed and approved by authorized staff.

### Backup & Restore
- **Backup (MySQL):** Use cPanel Backup Wizard or `mysqldump`:
  ```bash
  mysqldump -u startupj_api -p startupj_cms > backup_$(date +%F).sql
  ```
- **Backup (Media):** Archive `/home/<cpanel_user>/startupjigawa-api/public/uploads/`.
- **Restore / Rollback:** Restore the `.sql` dump into `startupj_cms`, restore `uploads/`, and redeploy the previous Git commit on Vercel.


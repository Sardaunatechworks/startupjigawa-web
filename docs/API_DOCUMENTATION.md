# Startup Jigawa REST API Documentation (`/api/v1`)

**Target Production Base URL:** `https://api.startupjigawa.com/api/v1`  
**Runtime:** PHP 8.1+ (PDO MySQL, `fileinfo`, `json`, `openssl`)  
**Content Type:** `application/json; charset=utf-8` (except `POST /admin/media` which accepts `multipart/form-data`)

---

## 1. Standard Response Envelope

### Success
```json
{
  "success": true,
  "message": "Request completed.",
  "data": {},
  "meta": {
    "page": 1,
    "perPage": 20,
    "total": 42
  }
}
```

### Error
```json
{
  "success": false,
  "message": "Validation failed.",
  "errors": {
    "email": "Invalid email format."
  }
}
```

---

## 2. Authentication & Cross-Origin Model

- **Access Token:** Short-lived (`900s` / 15 min) HMAC-SHA256 JWT sent via `Authorization: Bearer <token>` (stored in frontend memory only, never `localStorage`).
- **Refresh Token:** Cryptographically random token stored as an `HttpOnly`, `Secure` (`SameSite=None` for cross-origin / `Lax` for same-site) cookie named `sj_refresh_token`, rotated on every `POST /auth/refresh` and hashed (`SHA-256`) in MySQL `refresh_tokens`.
- **Rate Limiting:** `POST /auth/login` is rate-limited to 10 attempts per 15 minutes per `IP + email`. Public `POST /contact` and `POST /newsletter` are rate-limited to 10 requests per 10 minutes per IP.

### Auth Endpoints
| Method | Path | Auth | Description |
|---|---|---|---|
| `POST` | `/auth/login` | Public | Authenticates staff email/password; returns `accessToken`, `user`, and sets `sj_refresh_token` cookie |
| `POST` | `/auth/refresh` | Cookie | Rotates `sj_refresh_token` and issues a fresh `accessToken` |
| `POST` | `/auth/logout` | Cookie | Revokes refresh token in MySQL and clears cookie |
| `GET` | `/auth/me` | Bearer | Returns authenticated user profile and server-resolved permissions |

---

## 3. Server-Enforced RBAC Matrix

| Role | Permissions |
|---|---|
| `SUPER_ADMIN` | All permissions including `users.manage` and `audit.read` |
| `ADMIN` | All operational & publishing permissions except `users.manage` |
| `CONTENT_MANAGER` | `content.read`, `content.create`, `content.update`, `content.review`, `media.upload` |
| `PROGRAM_MANAGER` | `content.read`, `content.create`, `content.update`, `programs.manage`, `media.upload` |
| `RESEARCH_EDITOR` | `content.read`, `content.create`, `content.update`, `impact.verify`, `media.upload` |
| `COMMUNICATIONS_OFFICER` | `content.read`, `content.create`, `content.update`, `media.upload`, `inquiries.read`, `inquiries.manage` |
| `REVIEWER` | `content.read`, `content.review`, `content.approve`, `impact.verify`, `audit.read` |

---

## 4. Public Endpoints (Published & Verified Only)

All public endpoints strictly filter out `DRAFT`, `REVIEW`, `ARCHIVED`, `UNVERIFIED`, and `public_visibility = 0` records.

| Method | Path | Query Params | Description |
|---|---|---|---|
| `GET` | `/health` | — | Database connectivity health check |
| `GET` | `/settings` | — | Public organization settings |
| `GET` | `/programs` | `page`, `per_page`, `category`, `status`, `featured` | Published programmes |
| `GET` | `/programs/{slug}` | — | Single published programme |
| `GET` | `/opportunities` | `page`, `per_page`, `status`, `type` | Published opportunities |
| `GET` | `/labs` | — | Published innovation labs |
| `GET` | `/products` | — | Published products with lifecycle status |
| `GET` | `/sectors` | — | Published development sectors |
| `GET` | `/sectors/{slug}` | — | Single published sector |
| `GET` | `/impact/metrics` | — | Only `VERIFIED` & `public_visibility = 1` metrics |
| `GET` | `/impact/stories` | — | Published & consent-verified stories |
| `GET` | `/partners` | — | Published & publicly visible partners |
| `GET` | `/publications` | `page`, `per_page` | Published research & publications |
| `GET` | `/posts` | `page`, `per_page` | Published news & announcements |
| `GET` | `/events` | — | Published events |
| `GET` | `/team` | — | Published team profiles ordered by `display_order` |
| `GET` | `/pages/{slug}` | — | Published CMS page and visible sections |
| `POST` | `/contact` | — | Stores enquiry in `contact_messages` and triggers mail if enabled |
| `POST` | `/newsletter` | — | Upserts active subscriber in `newsletter_subscribers` |

---

## 5. Admin Endpoints (Bearer Token + Permission Required)

### CMS Resources
Supported `{resource}` values: `programs`, `opportunities`, `labs`, `products`, `sectors`, `impact-metrics`, `impact-stories`, `partners`, `publications`, `posts`, `events`, `team`, `pages`.

| Method | Path | Permission | Description |
|---|---|---|---|
| `GET` | `/admin/dashboard` | `content.read` | Live record counts across modules |
| `GET` | `/admin/{resource}` | `content.read` | Paginated list including drafts/archived |
| `POST` | `/admin/{resource}` | `content.create` (+ `content.approve` if publishing) | Creates record with unique slug & audit log |
| `PUT` | `/admin/{resource}/{id}` | Resource permission (+ `content.approve` / `impact.verify`) | Updates fields or transitions workflow status |
| `DELETE` | `/admin/{resource}/{id}` | `content.archive` | Archives record (`ARCHIVED` / `SUPERSEDED`) |
| `GET` | `/admin/settings` | `content.read` | Reads all site settings |
| `PUT` | `/admin/settings` | `settings.manage` | Updates site settings |
| `GET` | `/admin/inquiries` | `inquiries.read` | Lists contact submissions |
| `PATCH` | `/admin/inquiries/{id}` | `inquiries.manage` | Updates status (`NEW`, `IN_REVIEW`, `REPLIED`, `ARCHIVED`) and notes |
| `GET` | `/admin/media` | `content.read` | Lists uploaded media metadata |
| `POST` | `/admin/media` | `media.upload` | Multipart upload (JPG, PNG, WEBP, GIF, PDF; max 5 MB; `finfo` verified) |
| `DELETE` | `/admin/media/{id}` | `media.delete` | Deletes file and MySQL metadata |
| `GET` | `/admin/users` | `users.manage` | Lists staff accounts |
| `POST` | `/admin/users` | `users.manage` | Creates staff account (min 12-char password) |
| `GET` | `/admin/audit-logs` | `audit.read` | Paginated security & editorial audit log |


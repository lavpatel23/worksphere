# WorkSphere REST API v1 Documentation

WorkSphere provides a versioned, stateless JSON REST API under `/api/v1`, secured with **Laravel Sanctum** bearer tokens, strict multi-tenant workspace scoping, policy authorization, and per-user rate limiting.

## Base URL & Headers

- **Base URL:** `https://your-domain.example/api/v1`
- **Required Headers:**
  - `Accept: application/json`
  - `Content-Type: application/json` (for JSON request bodies)
  - `Authorization: Bearer <token>` (for all authenticated endpoints)

## Authentication & Security

1. Register (`POST /auth/register`) or log in (`POST /auth/login`) to obtain a Sanctum `Bearer` token.
2. Suspended user accounts receive `403 Forbidden` both during login and on subsequent authenticated API calls (`active` middleware).
3. Calling `POST /auth/logout` revokes only the current access token.
4. Login attempts are throttled at **5 failed attempts per minute** per `email|ip`.

## Rate Limiting

All `/api/v1/*` routes use the `throttle:api` limiter:
- **60 requests per minute** keyed by authenticated `user_id` (or client IP when unauthenticated).
- Exceeding the limit returns `429 Too Many Requests` with standard `X-RateLimit-Limit`, `X-RateLimit-Remaining`, and `Retry-After` headers.

## Pagination & Error Responses

Paginated endpoints return Laravel's standard JSON resource pagination envelope:

```json
{
  "data": [...],
  "links": {
    "first": "...",
    "last": "...",
    "prev": null,
    "next": "..."
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 3,
    "per_page": 15,
    "to": 15,
    "total": 42
  }
}
```

Errors always return JSON (never HTML redirects):
- `401 Unauthorized` — Missing or invalid Sanctum token.
- `403 Forbidden` — Insufficient workspace/project/task permission, suspended account/workspace, or subscription plan quota reached.
- `404 Not Found` — Resource does not exist or does not belong to the requested parent workspace/project/task.
- `422 Unprocessable Entity` — Validation error or blocking task dependency violation (`{"message": "...", "errors": {...}}`).
- `429 Too Many Requests` — Rate limit exceeded.

---

## 1. Authentication

### Register
`POST /api/v1/auth/register`

```bash
curl -X POST https://worksphere.test/api/v1/auth/register \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Jane Doe",
    "email": "jane@acme.test",
    "password": "Password123!",
    "password_confirmation": "Password123!",
    "timezone": "UTC",
    "device_name": "cli-client"
  }'
```

**Response (`201 Created`):**
```json
{
  "message": "Registration successful. Please verify your email address.",
  "token": "1|xYz...",
  "token_type": "Bearer",
  "user": {
    "id": 12,
    "name": "Jane Doe",
    "email": "jane@acme.test",
    "job_title": null,
    "timezone": "UTC",
    "avatar_url": null,
    "is_active": true,
    "email_verified_at": null
  }
}
```

### Login
`POST /api/v1/auth/login`

```json
{
  "email": "jane@acme.test",
  "password": "Password123!",
  "device_name": "mobile-app"
}
```

**Response (`200 OK`):**
```json
{
  "token": "2|abc...",
  "token_type": "Bearer",
  "user": {
    "id": 12,
    "name": "Jane Doe",
    "email": "jane@acme.test",
    "timezone": "UTC",
    "is_active": true
  }
}
```

### Current User & Logout
- `GET /api/v1/auth/me` — Returns `{"data": UserResource}`.
- `POST /api/v1/auth/logout` — Revokes the current token (`200 OK`).

---

## 2. Workspaces

> **Note:** Creating a workspace via API requires a verified email (`WorkspacePolicy::create`). Scoped workspace routes automatically verify workspace membership and active workspace status via `workspace` middleware.

| Method | Endpoint | Description | Authorization |
|---|---|---|---|
| `GET` | `/api/v1/workspaces` | Paginated list of workspaces user belongs to (`per_page` max 100) | Active user |
| `POST` | `/api/v1/workspaces` | Create a new workspace on Free plan | Verified active user |
| `GET` | `/api/v1/workspaces/{workspace:slug}` | Show workspace details | Workspace member |
| `PUT\|PATCH` | `/api/v1/workspaces/{workspace:slug}` | Update workspace settings & metadata | Owner / Admin |
| `DELETE` | `/api/v1/workspaces/{workspace:slug}` | Delete workspace (soft-delete) | Workspace Owner |
| `GET` | `/api/v1/workspaces/{workspace:slug}/subscription` | Subscription status, Stripe status & quota usage | Workspace Owner |

### Example: Create Workspace
```bash
curl -X POST https://worksphere.test/api/v1/workspaces \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Acme Engineering",
    "description": "Core product delivery workspace",
    "timezone": "UTC"
  }'
```

### Example: Update Workspace
`PATCH /api/v1/workspaces/{workspace:slug}`
```json
{
  "name": "Acme Platform",
  "description": "Updated engineering workspace",
  "timezone": "America/New_York",
  "date_format": "Y-m-d",
  "allow_pm_invitations": true,
  "default_project_visibility": "workspace"
}
```

### Example: Subscription Status Response
`GET /api/v1/workspaces/{workspace:slug}/subscription`
```json
{
  "data": {
    "workspace_id": 4,
    "workspace_slug": "acme-engineering",
    "plan": {
      "name": "Free",
      "slug": "free",
      "monthly_price_cents": 0,
      "annual_price_cents": 0,
      "features": {
        "advanced_reports": false,
        "advanced_analytics": false,
        "priority_support": false
      }
    },
    "subscription": null,
    "in_payment_grace_period": false,
    "grace_period_ends_at": null,
    "usage": {
      "projects_used": 1,
      "projects_limit": 2,
      "members_used": 2,
      "members_limit": 3,
      "storage_used_mb": 0,
      "storage_limit_mb": 500
    }
  }
}
```

---

## 3. Projects

Scoped under `/api/v1/workspaces/{workspace:slug}/projects`.

| Method | Endpoint | Description | Query / Notes |
|---|---|---|---|
| `GET` | `/` | List visible workspace projects | `archived=1`, `status`, `priority`, `search`, `per_page` |
| `POST` | `/` | Create project (enforces plan project quota) | Returns `403` when Free/Pro limit exceeded |
| `GET` | `/{project:slug}` | Show project details & calculated progress | Enforces `ProjectPolicy::view` |
| `PUT\|PATCH` | `/{project:slug}` | Update project attributes | Owner / Admin / assigned PM |
| `DELETE` | `/{project:slug}` | Delete project | Owner / Admin |
| `POST` | `/{project:slug}/archive` | Archive project | Owner / Admin / assigned PM |
| `POST` | `/{project:slug}/restore` | Restore archived project | Owner / Admin / assigned PM |

### Example: Create Project
`POST /api/v1/workspaces/{workspace:slug}/projects`
```json
{
  "name": "Customer Portal Redesign",
  "code": "CPR",
  "description": "Q4 customer-facing portal revamp",
  "status": "in_progress",
  "priority": "high",
  "visibility": "workspace",
  "progress_method": "tasks",
  "start_date": "2026-12-01",
  "end_date": "2027-02-15"
}
```

---

## 4. Tasks

Scoped under `/api/v1/workspaces/{workspace:slug}/projects/{project:slug}/tasks`. Uses `scopeBindings()` so cross-workspace or cross-project task UUIDs always return `404 Not Found`.

| Method | Endpoint | Description | Notes |
|---|---|---|---|
| `GET` | `/` | List project tasks | Filters: `status`, `priority`, `search`, `per_page` |
| `POST` | `/` | Create task with optional assignees/labels/dependencies | Owner / Admin / PM |
| `GET` | `/{task:uuid}` | Show task details | Project viewers |
| `PUT\|PATCH` | `/{task:uuid}` | Full task update | Owner / Admin / PM |
| `PATCH` | `/{task:uuid}/status` | Move Kanban column / status | Owner / Admin / PM / Task Assignee; enforces open dependencies (`422`) |
| `DELETE` | `/{task:uuid}` | Delete task | Owner / Admin / PM |

### Example: Move Task Status
`PATCH /api/v1/workspaces/{workspace:slug}/projects/{project:slug}/tasks/{task:uuid}/status`
```json
{
  "status": "in_progress",
  "sort_order": 2
}
```

---

## 5. Task Comments

Scoped under `/api/v1/workspaces/{workspace:slug}/projects/{project:slug}/tasks/{task:uuid}/comments`.

| Method | Endpoint | Description | Authorization |
|---|---|---|---|
| `GET` | `/` | Paginated comments (`per_page` max 100) | `TaskPolicy::view` |
| `POST` | `/` | Add comment (`@email` mentions trigger notifications) | `CommentPolicy::create` |
| `PUT\|PATCH` | `/{comment:uuid}` | Edit comment body | Comment author only |
| `DELETE` | `/{comment:uuid}` | Delete comment | Author / Owner / Admin / PM |

### Example: Add Comment with Mention
```json
{
  "body": "Ready for QA verification @teammate@acme.test"
}
```

---

## 6. Notifications

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/notifications` | Paginated user notifications (`unread_only=1` optional) + `meta.unread_count` |
| `POST` | `/api/v1/notifications/{notificationId}/read` | Mark a single notification owned by the user as read |
| `POST` | `/api/v1/notifications/read-all` | Mark all unread notifications for the user as read |

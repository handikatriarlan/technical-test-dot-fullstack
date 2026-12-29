# DOT-Track

DOT-Track is a client and project tracking admin panel built with Laravel 13, Blade, Tailwind CSS v4, Alpine.js, Chart.js, MySQL, and Redis. It gives teams a single workspace to manage client dossiers, monitor project progress and deadlines, enforce `admin` and `staff` permissions, export filtered CSV and PDF reports, record an audit trail in `activity_logs`, and send queued email notifications through Resend.

Repository: `https://github.com/handikatriarlan/technical-test-dot-fullstack`

## Table of Contents

- [Features and Capabilities](#features-and-capabilities)
- [Tech Stack](#tech-stack)
- [Architecture and Project Structure](#architecture-and-project-structure)
- [Database Schema](#database-schema)
- [Prerequisites](#prerequisites)
- [Step-by-Step Installation and Setup](#step-by-step-installation-and-setup)
- [Redis and Resend Email Setup](#redis-and-resend-email-setup)
- [Demo Accounts and Role Permission Matrix](#demo-accounts-and-role-permission-matrix)
- [Route Reference](#route-reference)
- [Automated Testing and Code Formatting](#automated-testing-and-code-formatting)
- [Troubleshooting](#troubleshooting)

---

## Features and Capabilities

### Bento Dashboard

- Four Redis-cached KPI cards (`dashboard.stats`, 300-second TTL): total clients, active projects (with active IDR budget subtotal), completed projects (ratio against total projects), and overdue projects.
- Project Status Distribution doughnut chart rendered with Chart.js using color tokens defined in `App\Enums\ProjectStatus` (`Pending`: `#D97706`, `In Progress`: `#0284C7`, `Completed`: `#16A34A`).
- Top 5 Upcoming Deadlines table listing incomplete projects ordered by nearest `deadline` with eager-loaded client names.
- Latest 5 Activity Logs feed displaying recent actions (`created`, `updated`, `status_changed`, `deleted`, `restored`) with actor names.
- Inline `+ New project` action in the top header opening a centered modal directly from the dashboard, returning to the dashboard via `_redirect=back` after submission.

### Clients Management

- Paginated client directory (10 rows per page) with project counts loaded via `withCount('projects')`.
- Live search across `name` and `email` preserving active query parameters across pagination with `withQueryString()`.
- Client detail dossier showing contact information, project rollups (`total_projects`, `active_projects`, `completed_projects`, `total_budget` in IDR), and a paginated table of linked projects ordered with incomplete items first and nearest deadlines at the top.
- Centered modals for creating and editing clients, reopening automatically with preserved `old()` input when validation fails.
- Soft deletes (`deleted_at`), an admin-only Trash view (`?trashed=only`), and one-click restore back into the active directory.

### Projects Management

- Paginated project table (10 rows per page) with simultaneous filtering by `client_id`, `status`, `search` (project name), `overdue`, and admin-only `trashed` scope, preserving all query parameters with `withQueryString()`.
- Visual progress bars in tables and detail views paired with an interactive 0 to 100% progress slider (`components/progress-slider.blade.php`) offering quick milestone buttons (`0%`, `25%`, `50%`, `75%`, `100%`).
- Automatic overdue detection shared by `Project::scopeOverdue()` and the `is_overdue` accessor: a project is overdue when `deadline < today()` and `status != completed`.
- Indonesian Rupiah (`Rp`) budget formatting via the `formatted_budget` accessor (`Rp 125.000.000`, or `-` when `budget` is `null`).
- Centered modals for creating and editing projects, plus soft deletes, Trash view (`?trashed=only`), and restore actions for administrators.
- Projects retain access to archived client names through `belongsTo(Client::class)->withTrashed()` so historical records stay legible, and `UpdateProjectRequest` permits keeping an existing archived client while rejecting newly assigned archived clients.

### Role-Based Access Control (RBAC)

- Two roles defined by `App\Enums\UserRole`: `admin` and `staff`.
- Server-side authorization enforced through `ClientPolicy` and `ProjectPolicy` using `Gate::authorize(...)` in controllers and `authorize()` in Form Requests, returning `403 Forbidden` on unauthorized requests.
- Client-side UI alignment hiding client mutation controls, delete/restore buttons, Trash tabs, and CSV/PDF export actions from `staff` users in Blade views and the command palette.

### Filtered Exports (Admin)

- **Streamed CSV (`GET /projects/export/csv`):** UTF-8 with BOM (`\xEF\xBB\xBF`) so Microsoft Excel opens Indonesian characters correctly, filename `dot-track-projects-YYYY-MM-DD.csv`, `Content-Type: text/csv; charset=UTF-8`, preserving active filters (`search`, `client_id`, `status`, `overdue`, `trashed`). Streams rows in chunks using `lazy(200)` with eager-loaded clients to prevent N+1 queries and keep memory bounded.
- **A4 Horizontal PDF (`GET /projects/export/pdf`):** Generated with `barryvdh/laravel-dompdf` in A4 horizontal orientation, filename `dot-track-projects-YYYY-MM-DD.pdf`. Renders active filter chips, zebra-striped table rows, status and overdue pills, total IDR budget footer, export timestamp, and automatic page numbering (`Page X of Y`).

### Transactional Email (Resend + Redis Queue)

- `App\Mail\ProjectStatusNotification` implements `ShouldQueue` and invokes `$this->afterCommit()` in its constructor so jobs only enter Redis after the database transaction commits.
- Automatically dispatched by `ProjectObserver` to the client's email when a project is created (`created`) or when an existing project's status transitions to `completed` (`completed`). Unrelated edits (such as updating progress or budget without changing status to `completed`) do not queue duplicate emails.
- Includes a boot-time safeguard in `AppServiceProvider::boot()` that automatically switches `mail.default` from `resend` to `log` when no Resend API key is configured.

### Productivity UX

- **Global Command Palette (`Cmd+K` / `Ctrl+K`):** Keyboard-navigable launcher (`ArrowUp`, `ArrowDown`, `Enter`, `Escape`) for jumping to pages, opening create modals, applying project status/overdue filters, and triggering admin CSV/PDF exports.
- **Realtime Auto-Filtering:** Clients and Projects filter automatically on input (debounced search plus instant dropdown and checkbox triggers) without a manual filter submit button.
- **Live IDR Currency Input:** Project budget fields use the `currencyInput` Alpine.js component to format Indonesian Rupiah amounts as you type with dot thousand separators and zero trailing decimals while submitting clean numeric values.
- **Searchable Select Dropdowns:** Custom live-search `<x-select>` components powered by `searchableSelect` in `resources/js/app.js` replace native select controls across forms and filter bars.
- **Blank Create-Modal Defaults:** Create modals for clients and projects open with blank fields (no pre-selected client, status, or deadline; progress starts at `0%`), and validation errors reopen only the modal matching `old('_modal')`.
- **Zero Page-Load Animations:** Pages and charts render immediately with zero entrance animations (the dashboard doughnut sets `animation: false`; only the overdue badge dot pulses unless `prefers-reduced-motion` is enabled).
- **Production Login Screen:** `auth/login.blade.php` displays a clean split-panel sign-in form with no demo-account card or prefilled credentials box on the login UI.
- **Icon-Only Row Actions:** Compact action buttons in tables accompanied by descriptive `title` tooltips and `aria-label` attributes for screen readers.
- **Flash Toasts:** Status notifications (`components/toast.blade.php`) anchored bottom-right that dismiss automatically after 4.5 seconds or immediately via the close button, with `role="status"` and `aria-live="polite"`.
- **Persistent Collapsible Sidebar:** Desktop sidebar state is stored in `localStorage` under `dot_track_sidebar` and applied via an inline `<head>` script before paint to prevent layout flicker on reload. Mobile viewports use a focus-managed off-canvas navigation drawer.
- **Custom Validation Messages:** All 5 Form Requests (`LoginRequest`, `StoreClientRequest`, `UpdateClientRequest`, `StoreProjectRequest`, `UpdateProjectRequest`) define explicit English `messages()` and `attributes()` arrays.

### Audit Trail

- `ClientObserver` and `ProjectObserver` (registered via Laravel's `#[ObservedBy]` attribute) automatically insert rows into `activity_logs` whenever a client or project is created (`created`), updated (`updated`), has its status modified (`status_changed`), archived (`deleted`), or restored (`restored`).
- Records store `user_id` (nullable on user deletion), `action`, `subject_type`, `subject_name`, `description`, and `created_at`.

---

## Tech Stack

Exact constraints come from [composer.json](composer.json) and [package.json](package.json); locked versions reflect the current environment verified with `composer show --direct` and `package-lock.json`.

| Layer | Package / Technology | Constraint | Installed Version |
| :--- | :--- | :--- | :--- |
| Runtime | PHP | `^8.3` | `8.5.14` (local CLI) |
| Framework | `laravel/framework` | `^13.17` | `13.49.0` |
| Templating | Blade | Built-in | Laravel 13 |
| CSS Framework | `tailwindcss` / `@tailwindcss/vite` | `^4.0.0` | `4.3.5` |
| Interactivity | `alpinejs` | `^3.17.6` | `3.17.6` |
| Data Visualization | `chart.js` | `^4.6.4` | `4.6.4` |
| Asset Bundler | `vite` | `^8.0.0` | `8.4.6` |
| Laravel Vite Plugin | `laravel-vite-plugin` | `^3.1` | `3.2.2` |
| Self-Hosted Fonts | `laravel-vite-plugin/fonts` (Bunny preset) | Included in plugin | `Bricolage Grotesque` (500, 600, 700, 800), `Inter` (400, 500, 600, 700), `JetBrains Mono` (400, 500, 600) |
| Database | MySQL (`db_dot_track`) / SQLite `:memory:` (tests) | MySQL 8+ | Local dev & CI |
| Cache, Session, Queue | Redis via `phpredis` | Redis 6+ (or Valkey) | `redis` PHP extension |
| Transactional Email | `resend/resend-laravel` | `^1.7` | `1.7.0` |
| PDF Generation | `barryvdh/laravel-dompdf` | `^3.1` | `3.1.2` |
| Testing | `pestphp/pest` / `pestphp/pest-plugin-laravel` | `^5.5` / `^5.0` | `5.5.0` / `5.0.1` |
| Code Formatter | `laravel/pint` | `^1.27` | `1.33.0` |
| Dev Utilities | `concurrently` (npm dev dep) | `^10.0.3` | `10.1.0` |

---

## Architecture and Project Structure

### Request and Data Flow

```text
HTTP Request
     |
     v
Routes (routes/web.php) + Middleware ('guest' / 'auth', CSRF, Session)
     |
     v
Form Request (Validation + Custom Messages) + Policy (ClientPolicy / ProjectPolicy)
     |
     v
Thin Controller (Dashboard, Client, Project, AuthenticatedSession)
     |
     +---> DashboardStatsService -----> Cache::remember('dashboard.stats', 300s)
     |                                            |
     v                                            v
Eloquent Models (User, Client, Project)       Redis Store
     |                                       - Sessions (SESSION_DRIVER=redis)
     |  model events                         - Dashboard Cache (CACHE_STORE=redis)
     v                                       - Async Queue (QUEUE_CONNECTION=redis)
Observers (ClientObserver, ProjectObserver)       |
     |                                            |
     +---> Forget 'dashboard.stats'               |
     +---> Insert into activity_logs              |
     +---> Queue ProjectStatusNotification -------+
                                                  |
                                                  v
                                        Queue Worker (php artisan dev / queue:work)
                                                  |
                              +-------------------+-------------------+
                              | RESEND_API_KEY set                    | key blank
                              v                                       v
                         Resend API                           Log Mailer Fallback
                      (HTML Email Delivery)               (storage/logs/laravel.log)

Persistent Storage: MySQL 8+ (users, clients, projects, activity_logs)
```

### Key Directory Structure

```text
app/
  Enums/
    ProjectStatus.php                  # pending, in_progress, completed (+ labels, badge & chart colors)
    UserRole.php                       # admin, staff (+ labels)
  Http/
    Controllers/
      Auth/
        AuthenticatedSessionController.php  # Login form, session login, logout
      ClientController.php             # Client CRUD, dossier stats, trash & restore
      DashboardController.php          # Single-action controller loading bento widgets
      ProjectController.php            # Project CRUD, filters, trash/restore, CSV & PDF exports
    Requests/
      Auth/LoginRequest.php            # Rate-limited auth validation (5 attempts/min)
      StoreClientRequest.php           # Create client validation + unique email rule
      UpdateClientRequest.php          # Update client validation ignoring current client ID
      StoreProjectRequest.php          # Create project validation (rejects soft-deleted clients)
      UpdateProjectRequest.php         # Update project validation (keeps existing archived client)
  Mail/
    ProjectStatusNotification.php      # Queued email mailable with afterCommit()
  Models/
    ActivityLog.php                    # Append-only audit log model (UPDATED_AT = null)
    Client.php                         # SoftDeletes, filter scope, #[ObservedBy(ClientObserver)]
    Project.php                        # SoftDeletes, overdue/filter scopes, accessors, #[ObservedBy]
    User.php                           # Auth model with UserRole cast and role helpers
  Observers/
    ClientObserver.php                 # Clears dashboard cache + writes activity logs
    ProjectObserver.php                # Clears cache + writes logs + queues status emails
  Policies/
    ClientPolicy.php                   # Admin-only mutations; view for all authenticated users
    ProjectPolicy.php                  # Admin-only delete/restore/export; CRUD for staff
  Providers/
    AppServiceProvider.php             # Empty RESEND_API_KEY safeguard (falls back to log)
  Services/
    DashboardStatsService.php          # Aggregates KPIs under Cache::remember('dashboard.stats', 300)

database/
  factories/                           # User, Client, Project, ActivityLog factories
  migrations/
    0001_01_01_000000_create_users_table.php          # users, password_reset_tokens, sessions
    0001_01_01_000001_create_cache_table.php          # cache, cache_locks
    0001_01_01_000002_create_jobs_table.php           # jobs, job_batches, failed_jobs
    2026_12_29_115234_create_clients_table.php        # clients (with soft deletes)
    2026_12_29_115235_create_projects_table.php       # projects (with soft deletes & FK)
    2026_12_29_115236_create_activity_logs_table.php  # activity_logs (nullable user FK)
  seeders/
    DatabaseSeeder.php                 # Seeds 2 users, 8 clients, 20 projects, 5 logs

resources/
  css/app.css                          # Tailwind CSS v4 entry and custom utility tokens
  js/app.js                            # Alpine.js (currencyInput, searchableSelect) and Chart.js bootstrap
  views/
    auth/login.blade.php               # Split-panel guest sign-in page
    clients/                           # index, show, create, edit, _form
    projects/                          # index, show, create, edit, _form, export-pdf
    emails/project-status.blade.php    # HTML email template for Resend/log transport
    components/
      layouts/                         # app.blade.php, guest.blade.php
      command-palette.blade.php        # Cmd+K / Ctrl+K launcher
      confirm-modal.blade.php          # Confirmation dialog for destructive actions
      empty-state.blade.php            # Empty table/list feedback state
      modal.blade.php                  # Reusable centered modal shell
      progress-slider.blade.php        # 0 to 100% slider with milestone presets
      select.blade.php                 # Live-search dropdown select component
      status-badge.blade.php           # Pending / In Progress / Completed pill
      toast.blade.php                  # 4.5s auto-dismiss flash toast
    dashboard.blade.php                # Bento KPI grid, Chart.js doughnut, deadlines, logs

tests/
  Pest.php                             # Pest configuration and RefreshDatabase binding
  Feature/                             # Auth, Client, DashboardCache, Export, Project, Mail, RBAC
  Unit/ExampleTest.php                 # Baseline unit test
```

### Engineering Notes

- **Redis Cache Invalidation:** `DashboardStatsService::getStats()` caches aggregated metrics under `dashboard.stats` for `300` seconds. Both `ClientObserver` and `ProjectObserver` call `$this->dashboardStats->forget()` on `created`, `updated`, `deleted`, and `restored`, so dashboard counts update immediately after any mutation while repeated reads avoid aggregate SQL queries.
- **Zero-N+1 Query Strategy:** `ProjectController::index()` and `DashboardController` eager load `with('client')` (and `with('user')` for recent logs). `ClientController::index()` uses `withCount('projects')`. `ClientController::show()` computes rollups in a single `selectRaw` aggregate query. CSV exports use `Project::query()->with('client')->lazy(200)` rather than `cursor()` so Eloquent eager loads client records per 200-row chunk without triggering per-row queries or holding the full dataset in memory.
- **Rate-Limited Session Authentication:** `LoginRequest::ensureIsNotRateLimited()` uses Laravel's built-in `RateLimiter` keyed by transliterated lowercase `email|ip` to cap failed sign-in attempts at `5` per minute, emitting a `Lockout` event and displaying remaining cooldown seconds when exceeded.
- **Locale-Independent Validation Messages:** Although `.env.example` configures `APP_LOCALE=id`, all 5 Form Requests explicitly define English `messages()` and `attributes()` arrays. Validation error copy stays predictable across environments regardless of locale settings.

---

## Database Schema

DOT-Track stores domain data in 4 core tables created by the migrations under `database/migrations/`. Laravel's default support migrations also create `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, and `failed_jobs` so database fallbacks remain ready if needed.

### `users`

Migration: `0001_01_01_000000_create_users_table.php`

| Column | Type | Constraints / Default | Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Primary key, auto-increment | `PRIMARY` |
| `name` | `VARCHAR(255)` | Not null | None |
| `email` | `VARCHAR(255)` | Not null | `UNIQUE` |
| `email_verified_at` | `TIMESTAMP` | Nullable | None |
| `password` | `VARCHAR(255)` | Not null (hashed cast) | None |
| `role` | `ENUM('admin', 'staff')` | Not null, default `'staff'` | None |
| `remember_token` | `VARCHAR(100)` | Nullable | None |
| `created_at` | `TIMESTAMP` | Nullable | None |
| `updated_at` | `TIMESTAMP` | Nullable | None |

### `clients`

Migration: `2026_12_29_115234_create_clients_table.php` (uses `SoftDeletes`)

| Column | Type | Constraints / Default | Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Primary key, auto-increment | `PRIMARY` |
| `name` | `VARCHAR(150)` | Not null | `INDEX` |
| `email` | `VARCHAR(150)` | Not null | `UNIQUE` |
| `phone` | `VARCHAR(30)` | Nullable | None |
| `company_address` | `TEXT` | Nullable | None |
| `deleted_at` | `TIMESTAMP` | Nullable (`SoftDeletes`) | None |
| `created_at` | `TIMESTAMP` | Nullable | None |
| `updated_at` | `TIMESTAMP` | Nullable | None |

### `projects`

Migration: `2026_12_29_115235_create_projects_table.php` (uses `SoftDeletes`)

| Column | Type | Constraints / Default | Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Primary key, auto-increment | `PRIMARY` |
| `client_id` | `BIGINT UNSIGNED` | Foreign key to `clients.id`, `ON DELETE CASCADE` | FK index |
| `name` | `VARCHAR(180)` | Not null | `INDEX` |
| `description` | `TEXT` | Nullable | None |
| `status` | `ENUM('pending', 'in_progress', 'completed')` | Not null, default `'pending'` | `INDEX` |
| `progress` | `TINYINT UNSIGNED` | Not null, default `0` (validated 0 to 100) | None |
| `deadline` | `DATE` | Not null | `INDEX` |
| `budget` | `DECIMAL(15, 2)` | Nullable (IDR amount) | None |
| `deleted_at` | `TIMESTAMP` | Nullable (`SoftDeletes`) | None |
| `created_at` | `TIMESTAMP` | Nullable | None |
| `updated_at` | `TIMESTAMP` | Nullable | None |

### `activity_logs`

Migration: `2026_12_29_115236_create_activity_logs_table.php` (append-only, `UPDATED_AT = null`)

| Column | Type | Constraints / Default | Index |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Primary key, auto-increment | `PRIMARY` |
| `user_id` | `BIGINT UNSIGNED` | Nullable foreign key to `users.id`, `ON DELETE SET NULL` | FK index |
| `action` | `VARCHAR(50)` | Not null (`created`, `updated`, `status_changed`, `deleted`, `restored`) | None |
| `subject_type` | `VARCHAR(100)` | Not null (`Client` or `Project`) | None |
| `subject_name` | `VARCHAR(180)` | Not null | None |
| `description` | `VARCHAR(255)` | Not null | None |
| `created_at` | `TIMESTAMP` | Not null, default `CURRENT_TIMESTAMP` | `INDEX` |

---

## Prerequisites

Make sure the following tools and PHP extensions are installed before setting up the project:

- **PHP >= 8.3** with extensions: `pdo_mysql`, `redis` (`phpredis`), `mbstring`, `intl`, `gd`, `dom`, `fileinfo`
- **Composer 2+**
- **Node.js 20+** and **npm**
- **MySQL 8+**
- **Redis 6+** (or a Redis-compatible server such as Valkey)

### Quick Verification Commands

```bash
php -v
php -m | grep -iE '^(pdo_mysql|redis|mbstring|intl|gd|dom|fileinfo)$'
composer -V
node -v
mysql --version
redis-cli ping
```

`redis-cli ping` should print `PONG`.

### Platform Installation Hints

- **Ubuntu / Debian:**
  ```bash
  sudo apt update
  sudo apt install php8.3 php8.3-cli php8.3-mysql php8.3-redis php8.3-mbstring php8.3-intl php8.3-gd php8.3-xml composer mysql-server redis-server nodejs npm
  sudo systemctl enable --now mysql redis-server
  ```
- **Arch Linux:**
  ```bash
  sudo pacman -S php php-redis composer mariadb valkey nodejs npm
  sudo systemctl enable --now mariadb valkey
  ```
  Enable `pdo_mysql`, `intl`, `gd`, and `redis` in `/etc/php/php.ini` (and `/etc/php/conf.d/` if installed separately).
- **macOS (Homebrew):**
  ```bash
  brew install php composer node mysql redis
  pecl install redis
  brew services start mysql
  brew services start redis
  ```

---

## Step-by-Step Installation and Setup

### Step 1: Clone the Repository

```bash
git clone https://github.com/handikatriarlan/technical-test-dot-fullstack.git
cd technical-test-dot-fullstack
```

### Step 2: Install Dependencies

```bash
composer install
npm install
```

### Step 3: Configure Environment Variables

Copy `.env.example` to `.env` and generate an application key:

```bash
cp .env.example .env
php artisan key:generate
```

Review these key variables in `.env`:

| Variable | Default in `.env.example` | Purpose |
| :--- | :--- | :--- |
| `APP_NAME` | `"DOT Track"` | Application name shown in page titles and email headers |
| `APP_ENV` | `local` | Environment mode (`local`, `production`, `testing`) |
| `APP_DEBUG` | `true` | Enables detailed error pages locally (set `false` in production) |
| `APP_URL` | `http://localhost:8000` | Base URL used when generating absolute links in emails and redirects |
| `APP_LOCALE` | `id` | Application locale (Form Request errors stay explicit English messages) |
| `DB_CONNECTION` | `mysql` | Primary database driver |
| `DB_HOST` | `127.0.0.1` | MySQL host address |
| `DB_PORT` | `3306` | MySQL port |
| `DB_DATABASE` | `db_dot_track` | Target MySQL database name |
| `DB_USERNAME` | `root` | MySQL username (adjust for your local server) |
| `DB_PASSWORD` | _(empty)_ | MySQL password (adjust for your local server) |
| `SESSION_DRIVER` | `redis` | Stores authenticated user sessions in Redis |
| `CACHE_STORE` | `redis` | Stores `dashboard.stats` KPI cache in Redis |
| `QUEUE_CONNECTION` | `redis` | Pushes `ProjectStatusNotification` email jobs onto Redis |
| `REDIS_CLIENT` | `phpredis` | PHP Redis client driver (`phpredis` or `predis`) |
| `REDIS_HOST` | `127.0.0.1` | Redis server host |
| `REDIS_PASSWORD` | `null` | Redis password if authentication is enabled |
| `REDIS_PORT` | `6379` | Redis server port |
| `MAIL_MAILER` | `resend` | Mail transport (`resend`, `log`, `smtp`, etc.) |
| `RESEND_API_KEY` | _(empty)_ | Resend API key; leaving it empty triggers automatic fallback to `log` |
| `MAIL_FROM_ADDRESS` | `"notifications@dot-track.test"` | Sender email address (must be verified in Resend for live delivery) |
| `MAIL_FROM_NAME` | `"${APP_NAME}"` | Sender display name |

### Step 4: Create the MySQL Database

Create `db_dot_track` using the `mysql` CLI or your preferred database GUI (TablePlus, DBeaver, phpMyAdmin):

```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS db_dot_track CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

If your local MySQL root account has no password, omit `-p`.

### Step 5: Start and Verify Redis

Confirm that Redis is running and reachable on `127.0.0.1:6379`:

```bash
redis-cli ping
# Expected output: PONG
```

**Tip if `phpredis` is not installed:** You can switch Laravel to pure-PHP `predis/predis` without compiling a PHP extension:

```bash
composer require predis/predis
```

Then update `.env`:

```dotenv
REDIS_CLIENT=predis
```

### Step 6: Run Migrations and Seeders

Run the migrations and populate demo data:

```bash
php artisan migrate:fresh --seed
```

`DatabaseSeeder` disables model events during seeding (so initial rows do not dispatch 20 emails or flood `activity_logs`), clears the `dashboard.stats` cache key, and inserts:

- **2 user accounts:** 1 Admin (`admin@dot-track.test`) and 1 Staff (`staff@dot-track.test`)
- **8 Indonesian technology clients** (spanning Jakarta, Bandung, Malang, Surabaya, Semarang, Yogyakarta, and Denpasar)
- **20 projects** distributed across statuses:
  - `4` Pending
  - `10` In Progress
  - `6` Completed
  - `3` currently overdue (`deadline < today` and `status != completed`: 2 In Progress and 1 Pending)
- **5 initial `activity_logs` entries** so the dashboard activity feed renders populated history immediately

### Step 7: Build Frontend Assets (Production)

Compile Tailwind CSS v4, Alpine.js, Chart.js, and self-hosted fonts (`Bricolage Grotesque`, `Inter`, `JetBrains Mono`) into `public/build` for production or when serving without the Vite dev server:

```bash
npm run build
```

For local development, you do not need to run `npm run dev` separately because `php artisan dev` in Step 8 launches Vite with hot module replacement (HMR) automatically.

### Step 8: Run the Application Locally

Start the full local environment in a single terminal with `php artisan dev`:

```bash
php artisan dev
```

Open `http://127.0.0.1:8000` in your browser. Laravel 13's `php artisan dev` runs four processes together (inspect them anytime with `php artisan dev list`):

- `server`: `php artisan serve` (local HTTP server)
- `queue`: `php artisan queue:listen --tries=1 --timeout=0` (processes queued `ProjectStatusNotification` jobs from Redis)
- `logs`: `php artisan pail --timeout=0` (live application log tail)
- `vite`: `npm run dev` (Vite dev server with HMR)

`composer run dev` wraps the same command with Composer's process timeout disabled (see [composer.json](composer.json)). Useful flags include `--stream`, `--tabs`, and `--inline` for non-TUI output.

**Optional separate processes:** To debug individual processes or run a production-like worker loop, start `php artisan serve` and `php artisan queue:work --tries=3` in separate terminals instead (run `npm run build` beforehand if Vite is not running).

---

## Redis and Resend Email Setup

### How DOT-Track Uses Redis

| Subsystem | `.env` Setting | Key / Detail | Behavior |
| :--- | :--- | :--- | :--- |
| Sessions | `SESSION_DRIVER=redis` | Redis session store (`SESSION_LIFETIME=120`) | Stores authenticated login sessions and CSRF tokens |
| Dashboard Cache | `CACHE_STORE=redis` | Key `dashboard.stats`, TTL `300` seconds | Caches total clients, status counts, overdue count, active IDR budget, and Chart.js distribution; cleared immediately by `ClientObserver` and `ProjectObserver` on create, update, delete, or restore |
| Async Queue | `QUEUE_CONNECTION=redis` | `jobs` dispatched on default queue | Processes `ProjectStatusNotification` email jobs asynchronously after DB commit (`$this->afterCommit()`) |

You can inspect cached dashboard data or active queue keys directly via `redis-cli`:

```bash
redis-cli KEYS "*dashboard.stats*"
```

### Transactional Email Triggers

`ProjectObserver` queues `App\Mail\ProjectStatusNotification` to the linked client's `email` address in exactly two situations:

1. **New project created (`eventType = 'created'`):** Subject `"New Project Created: {project name}"`.
2. **Existing project status changed to `completed` (`eventType = 'completed'`):** Subject `"Project Completed: {project name}"`.

Updating fields like `progress`, `budget`, `deadline`, or `description` without transitioning `status` to `completed` (or editing a project that is already `completed`) does **not** queue duplicate emails.

### Empty `RESEND_API_KEY` Local Safeguard

Reviewers and local setups without a Resend account will not hit transport errors. In [app/Providers/AppServiceProvider.php](app/Providers/AppServiceProvider.php), `boot()` checks the effective configuration on every boot:

```php
if (
    config('mail.default') === 'resend'
    && blank(config('services.resend.key'))
    && blank(config('resend.api_key'))
) {
    config(['mail.default' => 'log']);
}
```

- When `MAIL_MAILER=resend` and both `services.resend.key` and `resend.api_key` are empty, Laravel switches `mail.default` to `log` at runtime.
- Queued jobs still run through the queue process started by `php artisan dev` (or `php artisan queue:work --tries=3`), render `resources/views/emails/project-status.blade.php`, and write the full HTML email payload to `storage/logs/laravel.log`.
- Because this check reads `config()` instead of `env()`, it remains safe even after running `php artisan config:cache`.

### Enabling Live Resend Delivery

1. Create an API key in the Resend dashboard and verify your sending domain (or use Resend's sandbox sender allowed for your account).
2. Update `.env`:
   ```dotenv
   MAIL_MAILER=resend
   RESEND_API_KEY=re_your_actual_api_key
   MAIL_FROM_ADDRESS="notifications@your-verified-domain.com"
   MAIL_FROM_NAME="DOT-Track"
   ```
3. Clear cached configuration and restart `php artisan dev` (or `php artisan queue:work --tries=3` if running separately) so the queue process picks up the new settings:
   ```bash
   php artisan config:clear
   php artisan dev
   ```
4. Create a project or change a project's status to `Completed`, then confirm delivery in the Resend dashboard.

---

## Demo Accounts and Role Permission Matrix

### Seeded Login Credentials

The login UI (`resources/views/auth/login.blade.php`) omits any demo-account card or prefilled credentials box for a clean sign-in screen. Use these seeded accounts for local access:

| Role | Email | Password |
| :--- | :--- | :--- |
| Admin | `admin@dot-track.test` | `password` |
| Staff | `staff@dot-track.test` | `password` |

### Role Permission Matrix

Permissions are enforced server-side by `ClientPolicy` and `ProjectPolicy` (`403 Forbidden` for disallowed actions) and mirrored client-side by hiding restricted controls.

| Capability | Admin | Staff |
| :--- | :---: | :---: |
| Sign in / sign out | Yes | Yes |
| View Dashboard (KPIs, Chart.js, deadlines, logs) | Yes | Yes |
| Use Command Palette (`Cmd+K` / `Ctrl+K`) | Yes (all items) | Yes (hides client create & exports) |
| View Clients list and client dossier | Yes | Yes |
| Create / edit / update Clients | Yes | No (`403`) |
| Soft-delete Clients | Yes | No (`403`) |
| View Clients Trash (`?trashed=only`) and restore | Yes | No (ignored / `403`) |
| View Projects list and project detail | Yes | Yes |
| Filter Projects (`client_id`, `status`, `search`, `overdue`) | Yes | Yes |
| Create / edit / update Projects | Yes | Yes |
| Soft-delete Projects | Yes | No (`403`) |
| View Projects Trash (`?trashed=only`) and restore | Yes | No (ignored / `403`) |
| Export Projects CSV (`/projects/export/csv`) | Yes | No (`403`) |
| Export Projects PDF (`/projects/export/pdf`) | Yes | No (`403`) |

---

## Route Reference

All 23 application routes verified with `php artisan route:list --except-vendor`:

| Method | URI | Route Name | Middleware | Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `GET\|HEAD` | `/` | _(closure)_ | `web` | Redirects authenticated users to `dashboard`, guests to `login` |
| `GET\|HEAD` | `/login` | `login` | `web`, `guest` | Render sign-in page |
| `POST` | `/login` | `login.store` | `web`, `guest` | Authenticate session (rate-limited: 5 attempts/min) |
| `POST` | `/logout` | `logout` | `web`, `auth` | Invalidate session and redirect to `login` |
| `GET\|HEAD` | `/dashboard` | `dashboard` | `web`, `auth` | Bento dashboard with cached KPIs, chart, deadlines, and logs |
| `GET\|HEAD` | `/clients` | `clients.index` | `web`, `auth` | Paginated client directory with search and admin trash toggle |
| `POST` | `/clients` | `clients.store` | `web`, `auth` | Store a new client (Admin only) |
| `GET\|HEAD` | `/clients/create` | `clients.create` | `web`, `auth` | Render create client page (Admin only) |
| `GET\|HEAD` | `/clients/{client}` | `clients.show` | `web`, `auth` | Client detail dossier with project rollups and budget total |
| `PUT\|PATCH` | `/clients/{client}` | `clients.update` | `web`, `auth` | Update existing client (Admin only) |
| `DELETE` | `/clients/{client}` | `clients.destroy` | `web`, `auth` | Soft-delete client into trash (Admin only) |
| `GET\|HEAD` | `/clients/{client}/edit` | `clients.edit` | `web`, `auth` | Render edit client page (Admin only) |
| `PATCH` | `/clients/{client}/restore` | `clients.restore` | `web`, `auth` | Restore soft-deleted client (`withTrashed`) (Admin only) |
| `GET\|HEAD` | `/projects` | `projects.index` | `web`, `auth` | Paginated project list with multi-filters and admin trash toggle |
| `POST` | `/projects` | `projects.store` | `web`, `auth` | Store a new project (Admin and Staff) |
| `GET\|HEAD` | `/projects/create` | `projects.create` | `web`, `auth` | Render create project page (Admin and Staff) |
| `GET\|HEAD` | `/projects/export/csv` | `projects.export.csv` | `web`, `auth` | Stream filtered UTF-8 BOM CSV export (Admin only) |
| `GET\|HEAD` | `/projects/export/pdf` | `projects.export.pdf` | `web`, `auth` | Download filtered A4 horizontal PDF report (Admin only) |
| `GET\|HEAD` | `/projects/{project}` | `projects.show` | `web`, `auth` | Project detail view with progress and overdue state |
| `PUT\|PATCH` | `/projects/{project}` | `projects.update` | `web`, `auth` | Update project details, status, or progress (Admin and Staff) |
| `DELETE` | `/projects/{project}` | `projects.destroy` | `web`, `auth` | Soft-delete project into trash (Admin only) |
| `GET\|HEAD` | `/projects/{project}/edit` | `projects.edit` | `web`, `auth` | Render edit project page (Admin and Staff) |
| `PATCH` | `/projects/{project}/restore` | `projects.restore` | `web`, `auth` | Restore soft-deleted project (`withTrashed`) (Admin only) |

---

## Automated Testing and Code Formatting

### Isolated Test Environment

[phpunit.xml](phpunit.xml) isolates the test suite from local services so running tests never modifies your MySQL database, Redis store, or Resend quota:

- `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`
- `CACHE_STORE=array`
- `SESSION_DRIVER=array`
- `MAIL_MAILER=array`
- `QUEUE_CONNECTION=sync`

### Common Commands

```bash
# Run the full Pest suite
php artisan test

# Run with compact summary output
php artisan test --compact

# Run a single test file
php artisan test tests/Feature/ProjectExportTest.php

# Run a filtered test by name
php artisan test --filter="filtered csv"

# Format modified PHP files with Laravel Pint
vendor/bin/pint --dirty
```

### Test Suite Summary

Latest verified run via `php artisan test --compact`: **40 passed (203 assertions)** across 9 test files.

| Test File | Tests | What It Verifies |
| :--- | :---: | :--- |
| [tests/Unit/ExampleTest.php](tests/Unit/ExampleTest.php) | 1 | Baseline unit test check |
| [tests/Feature/ExampleTest.php](tests/Feature/ExampleTest.php) | 2 | Root `/` redirects guests to `login` and authenticated users to `dashboard` |
| [tests/Feature/Auth/AuthenticationTest.php](tests/Feature/Auth/AuthenticationTest.php) | 10 | Guest redirects across 5 protected routes, login page rendering, valid auth with remember token, invalid credentials error, custom empty validation messages, and logout |
| [tests/Feature/ClientManagementTest.php](tests/Feature/ClientManagementTest.php) | 6 | Pagination (10/page) with `projects_count`, search by name and email preserving query strings, create with activity log, required/valid/unique email validation, client dossier, update keeping same email, soft delete, trash view, and restore |
| [tests/Feature/DashboardCacheTest.php](tests/Feature/DashboardCacheTest.php) | 3 | Exact KPI caching under `dashboard.stats`, rendering upcoming deadlines and activity logs, and cache invalidation from `ClientObserver` and `ProjectObserver` on create, update, and delete |
| [tests/Feature/ProjectExportTest.php](tests/Feature/ProjectExportTest.php) | 2 | Filtered CSV download (UTF-8 BOM, headers, matching rows only) and filtered PDF download returning valid `%PDF-` bytes |
| [tests/Feature/ProjectManagementTest.php](tests/Feature/ProjectManagementTest.php) | 6 | Project creation, validation constraints (rejects archived clients, invalid status, progress > 100%, negative budget), simultaneous multi-filtering preserving query strings, `is_overdue` and `formatted_budget` accessors, update/soft-delete/restore, and `_redirect=back` modal flows |
| [tests/Feature/ProjectNotificationTest.php](tests/Feature/ProjectNotificationTest.php) | 5 | Queued `created` email on project creation, queued `completed` email on status transition, no duplicate emails on unrelated edits, rendered HTML content check, and `AppServiceProvider` fallback to `log` when `RESEND_API_KEY` is blank |
| [tests/Feature/RoleAuthorizationTest.php](tests/Feature/RoleAuthorizationTest.php) | 5 | Staff access to views and project create/update, `403 Forbidden` on client mutations and project delete/restore/exports, and hidden admin-only controls in rendered client and project views |

---

## Troubleshooting

### 1. Redis connection refused or `Class "Redis" not found`

- **Connection refused (`127.0.0.1:6379`):** Start the Redis (or Valkey) service and verify with `redis-cli ping` returning `PONG`.
- **`Class "Redis" not found`:** The `phpredis` PHP extension is not installed or enabled. Verify with `php -m | grep redis`. Either install/enable `phpredis`, or install `predis/predis` (`composer require predis/predis`) and set `REDIS_CLIENT=predis` in `.env`.

### 2. MySQL `Unknown database 'db_dot_track'` or authentication error

- Ensure the database exists:
  ```bash
  mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS db_dot_track CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
  ```
- Double-check `DB_HOST`, `DB_PORT`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`. If your MySQL server uses a different password or non-root user, update `.env` and run `php artisan config:clear`.

### 3. `Vite manifest not found`

- Compile frontend assets so `public/build/manifest.json` exists:
  ```bash
  npm run build
  ```
- Alternatively, run `php artisan dev` (which launches Vite automatically) during local development. If a stale `public/hot` file remains after stopping Vite, remove it and run `npm run build`.

### 4. Emails not sending or missing from the Resend dashboard

- Confirm `php artisan dev` (or `php artisan queue:work --tries=3` if running separately) is running; emails are queued in Redis and will not send until a worker consumes them.
- If `RESEND_API_KEY` is blank in `.env`, `AppServiceProvider::boot()` falls back to the `log` mailer. Inspect `storage/logs/laravel.log` to verify the rendered HTML email output locally.
- For live Resend delivery, confirm `MAIL_MAILER=resend`, `RESEND_API_KEY` is populated, and `MAIL_FROM_ADDRESS` belongs to a verified domain in Resend. After editing `.env`, run `php artisan config:clear` and restart `php artisan dev` (or your separate queue worker).

### 5. Stale configuration after editing `.env`

- If Laravel appears to ignore updated `.env` values (database credentials, Redis client, or Resend key), clear the cached config and restart running processes:
  ```bash
  php artisan config:clear
  php artisan cache:clear
  ```

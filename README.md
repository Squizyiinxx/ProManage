# ProManage

ProManage is a Laravel 12 + Inertia + Vue 3 + TypeScript project management platform featuring role-based access control (RBAC), project/task/client/user CRUD, PDF attachments, Excel import/export, and audit history tracking.

## Setup Development Environment

### Prerequisites

- PHP 8.2 or higher (with `pdo_pgsql` / `pgsql` enabled for PostgreSQL/Supabase)
- Composer
- Node.js 18 or higher
- Supabase (PostgreSQL), MySQL 8.0, or SQLite (SQLite `:memory:` is used for tests)

### Installation Steps

1. Clone the repository

```bash
git clone <repository-url>
cd ProManage
```

2. Install PHP dependencies

```bash
composer install
```

3. Install Node.js dependencies

```bash
npm install
```

4. Configure your environment

```bash
cp .env.example .env
php artisan key:generate
```

For **Supabase**, set `DB_CONNECTION=pgsql`, `DB_SSLMODE=require`, and use the **Session pooler** host (`aws-0-<region>.pooler.supabase.com`, port `5432`, user `postgres.<project-ref>`) when connecting from IPv4 networks. The migration automatically adds foreign-key indexes and enables PostgreSQL Row-Level Security (RLS) on all `public` tables so Supabase's Data API stays locked down while Laravel accesses the database as the owner role.

5. Database setup & seeding

```bash
# Run migrations
php artisan migrate

# Seed roles, permissions, demo accounts, sample clients, projects, and tasks
php artisan db:seed
```

Seeded demo accounts (password: `password123`):

- **Admin**: `admin@promanage.test`
- **Manager**: `manager@promanage.test`
- **Team Member**: `tim@promanage.test`

6. Start the development servers

```bash
composer run dev
```

Or run them separately:

```bash
php artisan serve
php artisan queue:listen --tries=1
npm run dev
```

### Running Tests & Checks

Tests use SQLite `:memory:` configured via `.env.testing` and `phpunit.xml` — no external database is required. Run `npm run build` before `php artisan test` so `public/build/manifest.json` is available for Inertia page tests.

```bash
npm run build
php artisan test
npx vue-tsc --noEmit
npx eslint .
```

## Production Deployment (Docker / Railway / Render / VPS)

ProManage ships with a multi-stage `Dockerfile` (PHP 8.3 + Apache + Vite asset build + `pdo_pgsql`/`gd`/`zip`/`opcache`) that automatically binds to `$PORT` (default `8080`) and exposes `/up` as a healthcheck endpoint.

Recommended environment variables for production (with Supabase PostgreSQL):

```env
APP_NAME=ProManage
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...
APP_URL=https://your-domain.com
APP_TIMEZONE=Asia/Jakarta
FORCE_HTTPS=true
TRUSTED_PROXIES=*

DB_CONNECTION=pgsql
DB_HOST=aws-0-<region>.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.<project-ref>
DB_PASSWORD=<rotated-password>
DB_SSLMODE=require

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
```

- Mount a persistent volume at `/var/www/html/storage/app/private` so uploaded PDF attachments and generated Excel exports persist across deployments (or configure an S3-compatible disk such as Supabase Storage).
- Set `RUN_MIGRATIONS=true` on a single-instance deploy (or run `php artisan migrate --force` as a release command).

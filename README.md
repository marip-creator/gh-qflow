# QFlow

**Records & Transactions Queue Management System with Integrated Inquiry Chatbot**

QFlow is a web-based queue coordination and ticket-tracking system for school Records, Accounting, and Cashier services. It supports requester ticket creation, staff-side queue processing, station/window assignment, public Now Serving display, ticket status tracking, administrative management, reporting, and a rule-based inquiry chatbot.

## Technology stack

| Area | Technology |
|---|---|
| Backend | PHP 8.2+, Laravel 12 |
| Authentication | Laravel Breeze, session-based authentication |
| Frontend | Blade, Tailwind CSS 3, Alpine.js |
| Asset bundling | Vite |
| Database | MySQL/MariaDB (XAMPP) or SQLite for supported local/test configurations |
| Automated tests | PHPUnit / Laravel feature tests |

## Main roles

| Role | Main responsibilities |
|---|---|
| Student | Submit and track service tickets |
| Parent | Submit and track service tickets |
| Alumni | Submit and track service tickets |
| Teacher | Submit and track service tickets; teacher requests may use the waived-payment flow |
| Records staff | Process Records Intake and Release queues, forward tickets, hold/recall tickets, and complete releases |
| Accounting staff | Process Accounting queue, forward to Cashier, return tickets to Records, and hold/recall tickets |
| Cashier staff | Process payments, forward paid tickets to Records Release, and hold/recall tickets |
| Administrator | Manage staff/users, stations, FAQs, chatbot review, analytics, and audit reports |

Administrators can access operational staff dashboards, but operational permissions and station rules are still enforced by the application.

## Queue workflow

The standard ticket route is:

1. Requester submits a ticket.
2. Records processes the request at Intake.
3. Records forwards the ticket to Accounting.
4. Accounting processes the fee and forwards the ticket to Cashier.
5. Cashier records payment (or the applicable waived payment) and forwards the ticket to Records Release.
6. Records releases the document and marks the ticket completed.

The application also supports operational return, hold, recall, and cancellation paths. Important rules include:

- Records Intake and Records Release share one physical pool of 10 windows.
- Accounting has 5 windows; Cashier has 5 windows.
- A staff member must use an available window when calling a ticket.
- Unpaid tickets may be cancelled according to the applicable queue rules.
- Paid Release tickets must not be cancelled; they remain eligible for hold/recall handling.
- Teacher requests may use the waived-payment flow.

The server remains responsible for enforcing ticket status, role, station, payment, and cancellation rules. Frontend confirmation dialogs do not replace backend validation.

## Main features

- Role-based dashboards and access restrictions.
- Ticket creation, queue routing, live status, queue position, and estimated waiting time.
- Ticket purpose selection: TOR, Grade Slip, Study Load, Clearance, Certification, and Others. The Others option requires notes.
- Staff calling, hold, recall, forwarding, payment, return, cancellation, and completion actions.
- Public Now Serving display at `/display`, backed by `/api/now-serving`.
- Rule-based chatbot endpoint at `/api/chatbot`, with curated FAQ matching and review workflows.
- Admin user/staff management, station activation, FAQ management, chatbot analytics, and audit reports.
- CSV report export with spreadsheet-formula injection protection.
- Reusable in-app confirmation modal for important actions.
- Automated feature tests for authentication, authorization, ticket lifecycle, station operations, public display, chatbot, admin management, and integration behavior.

The chatbot is rule-based; it does not require an external LLM API key.

## Prerequisites

Install the following:

| Tool | Requirement |
|---|---|
| PHP | 8.2 or higher |
| Composer | 2.x |
| Node.js | Node.js 20+ recommended |
| npm | npm 10+ recommended |
| MySQL/MariaDB | XAMPP MySQL/MariaDB service for the main local setup |
| XAMPP | Current version with Apache/PHP and MySQL |
| Git | Current version |

Enable the PHP extensions required by Laravel and the configured database driver. Common required extensions include `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `PDO`, `pdo_mysql` (for MySQL), `pdo_sqlite` (for SQLite tests), `session`, `tokenizer`, and `xml`.

## First-time local setup (Windows + XAMPP)

### 1. Clone the repository

Clone the repository URL provided by your team:

```powershell
git clone <YOUR_GITHUB_REPOSITORY_URL>
cd qflow
```

If the repository uses a different folder name, change into that folder.

### 2. Install PHP dependencies

```powershell
composer install
```

### 3. Create the local environment file

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Do not commit `.env`. It contains machine-specific configuration and secrets.

### 4. Create the MySQL database

1. Open the XAMPP Control Panel.
2. Start **MySQL**.
3. Open phpMyAdmin, usually at `http://localhost/phpmyadmin`.
4. Create an empty database named `qflow` using `utf8mb4` character set and an appropriate `utf8mb4_unicode_ci` collation.

### 5. Configure `.env`

Open the project's `.env` file and configure the application and database values for your local XAMPP installation. For a typical local XAMPP setup:

```dotenv
APP_NAME=QFlow
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=qflow
DB_USERNAME=root
DB_PASSWORD=
```

If your MySQL root account has a password, enter it in `DB_PASSWORD`. Use the credentials configured on your own machine; do not assume every XAMPP installation has identical credentials.

After editing `.env`, generate the key if it has not already been generated:

```powershell
php artisan key:generate
```

### 6. Run database migrations and baseline seeding

For a newly created, empty `qflow` database:

```powershell
php artisan migrate --seed
```

The `DatabaseSeeder` creates the baseline Records, Accounting, and Cashier station records. It does not automatically create demo accounts.

For an existing database with data, do not use destructive reset commands. Back up the database before applying migrations, then use:

```powershell
php artisan migrate
```

Do not run `php artisan migrate:fresh` against a database containing data you need to preserve.

### 7. Optional: create local demo accounts

Demo accounts are disabled by default. To create them for local development only, set these values in your untracked `.env` file:

```dotenv
QFLOW_SEED_DEMO_USERS=true
QFLOW_DEMO_PASSWORD=replace-with-a-unique-password-at-least-16-characters
```

Then run:

```powershell
php artisan db:seed
```

The demo seeder is restricted to `APP_ENV=local`, requires the opt-in setting, and requires a password of at least 16 characters. Never use these demo accounts or their shared password in production. Never commit the password.

The demo seeder creates these local test identities:

| Role | Email |
|---|---|
| Administrator | `admin@qflow.test` |
| Records | `records@qflow.test` |
| Accounting | `accounting@qflow.test` |
| Cashier | `cashier@qflow.test` |
| Student | `student@qflow.test` |
| Parent | `parent@qflow.test` |
| Alumni | `alumni@qflow.test` |
| Teacher | `teacher@qflow.test` |

All demo accounts use the password you configured through `QFLOW_DEMO_PASSWORD`. These identities are for local testing only.

To disable demo seeding afterward, set:

```dotenv
QFLOW_SEED_DEMO_USERS=false
QFLOW_DEMO_PASSWORD=
```

### 8. Install frontend dependencies and build assets

```powershell
npm ci
npm run build
```

If npm reports a blocked install script for the project's pinned `esbuild` dependency, review the package manager's prompt and approve only the expected dependency script before rebuilding. Do not approve unknown package scripts without checking them.

### 9. Start the application

Open two PowerShell terminals from the project directory.

**Terminal 1 — Laravel server**

```powershell
php artisan serve
```

**Terminal 2 — Vite development server**

```powershell
npm run dev
```

Open the URL printed by `php artisan serve`, usually:

```text
http://127.0.0.1:8000
```

Keep both terminal processes running during local development. For a built-asset check, stop Vite and verify the application using the assets generated by `npm run build`.

## Running tests

Run the complete automated test suite:

```powershell
php artisan test
```

Run one feature test class:

```powershell
php artisan test --filter=TicketLifecycleTest
```

Run the frontend production build:

```powershell
npm run build
```

The project test suite includes coverage for authentication and authorization, ticket lifecycle and status transitions, station/window operations, public display/API behavior, chatbot behavior and rate limiting, admin management, CSV export, waiting-time estimation, and integration/data-integrity behavior.

Test counts can change as tests are added. Use the latest local test output as the authoritative result rather than relying on a fixed count in this README.

## Useful development commands

```powershell
# Clear cached Blade views
php artisan view:clear

# Clear Laravel configuration cache
php artisan config:clear

# List registered routes
php artisan route:list

# Run all automated tests
php artisan test

# Build frontend assets
npm run build

# Start Laravel development server
php artisan serve

# Start Vite development server
npm run dev
```

## Important routes and endpoints

| Path | Purpose | Access |
|---|---|---|
| `/` | Landing page | Public |
| `/dashboard` | Requester dashboard | Authenticated requester roles |
| `/tickets/create` | Create a ticket | Authenticated requester roles |
| `/status/{ticket_number}` | Ticket live status page | Authenticated; access checked by the application |
| `/display` | Public Now Serving screen | Public |
| `/api/now-serving` | Data for the public display | Public |
| `/api/chatbot` | Rule-based chatbot request endpoint | Public endpoint with throttling |
| `/dashboard/records` | Records operations | Records staff / administrator |
| `/dashboard/accounting` | Accounting operations | Accounting staff / administrator |
| `/dashboard/cashier` | Cashier operations | Cashier staff / administrator |
| `/admin` | Admin dashboard | Administrator |
| `/admin/users` | User/staff management | Administrator |
| `/admin/stations` | Station management | Administrator |
| `/admin/faqs` | FAQ and chatbot question review | Administrator |
| `/admin/chatbot/analytics` | Chatbot analytics | Administrator |
| `/admin/reports` | Reports and audit logs | Administrator |

The application enforces authorization on the server. Knowing a URL does not grant access to a protected page or action.

## Configuration and security notes

- Keep `.env`, database backups, and local database files out of Git.
- Use a unique, strong local demo password. Do not commit credentials.
- Demo-account seeding is opt-in and local-environment-only.
- Set `APP_DEBUG=false` and use secure, environment-specific secrets in any non-local deployment.
- Do not expose the development server as a production hosting solution.
- Use HTTPS and configure trusted hosts, database credentials, session settings, and backups appropriately before any public deployment.
- Do not use `migrate:fresh` on a database containing data that must be retained.
- Keep the backend authorization, payment, and ticket-state validation in place even when changing frontend UI.

## Troubleshooting

### Database connection fails

- Confirm MySQL is running in XAMPP.
- Confirm the `qflow` database exists.
- Check `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.
- Confirm PHP's `pdo_mysql` extension is enabled.
- After changing environment configuration, run `php artisan config:clear`.

### Application key is missing

Run:

```powershell
php artisan key:generate
```

### Frontend styles or scripts do not update

Run:

```powershell
npm ci
npm run build
```

During active development, ensure `npm run dev` is still running.

### A new migration has not been applied

Run:

```powershell
php artisan migrate
```

Back up important data before applying migrations to a database that already contains records.

### Demo accounts were not created

Check all of the following in `.env`:

- `APP_ENV=local`
- `QFLOW_SEED_DEMO_USERS=true`
- `QFLOW_DEMO_PASSWORD` is set and at least 16 characters long.

Then run:

```powershell
php artisan db:seed
```

## Project status

QFlow includes the requester, staff, and admin workflows described above, automated feature tests, and a public Now Serving display. The repository's current branch and latest commits should be checked in GitHub for the exact project revision.

Deployment is optional and should be performed only after environment-specific configuration, security settings, database setup, and smoke testing have been reviewed.
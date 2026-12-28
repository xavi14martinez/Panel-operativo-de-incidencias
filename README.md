
# Incident Management Dashboard

A lightweight dashboard for browsing incidents, managing their status through controlled transitions, and keeping an audit log of every change. Built with PHP, Laravel, MySQL, Blade, Livewire, and Tailwind CSS.

Authentication is not implemented. Operators enter their name in the header; it is stored in the session and used to identify log entries.

## Requirements

- PHP 8.3 or later
- Composer 2
- Node.js 20 or later
- MySQL 8

## Local database setup

Using Homebrew:

```bash
brew install mysql
brew services start mysql
```

Create the database and a dedicated development user. On a standard local Homebrew installation, `root` can usually connect without a password:

```bash
mysql -u root -e "CREATE DATABASE panel_incidencias CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE USER 'panel'@'localhost' IDENTIFIED BY 'panel';"
mysql -u root -e "CREATE USER 'panel'@'127.0.0.1' IDENTIFIED BY 'panel';"
mysql -u root -e "GRANT ALL PRIVILEGES ON panel_incidencias.* TO 'panel'@'localhost';"
mysql -u root -e "GRANT ALL PRIVILEGES ON panel_incidencias.* TO 'panel'@'127.0.0.1';"
mysql -u root -e "FLUSH PRIVILEGES;"
```

The `panel` / `panel` credentials are intended for this exercise only. They are included in `.env.example` and must not be used in production.

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Check your `.env` file if your MySQL configuration uses a different user:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=panel_incidencias
DB_USERNAME=panel
DB_PASSWORD=panel
```

Run the migrations, seed the database with sample data, and build the frontend:

```bash
php artisan migrate:fresh --seed
npm install
npm run build
```

## Running the application

```bash
composer run dev
```

This command starts both `php artisan serve` and Vite. The application will be available at `http://127.0.0.1:8000`.

Alternatively, run them in separate terminals:

```bash
php artisan serve
npm run dev
```

## Usage

- The incident list can be filtered by status, priority, and text without reloading the page. Summary counters are also interactive filters.
- Creating an incident sets its initial status to `abierta` and creates an audit log entry.
- The incident detail view only offers valid status transitions. Blocking or resolving an incident requires confirmation.
- A `resuelta` incident can only be reopened through the dedicated reopening form, which requires a reason.
- Comments are stored both on the incident and in `incident_logs`.

There is no login system: authentication has not been implemented.

## Inconsistency diagnostics

The seeder intentionally creates three inconsistent records. Their titles are prefixed with `[INCONSISTENCIA]`:

1. An incident marked as `resuelta` with no resolution log.
2. An incident whose current status does not match the `new_value` of its latest status log.
3. Two identical status-change log entries (same action, values, and timestamp).

Run the diagnostic command without making any changes:

```bash
php artisan incidents:diagnose
```

Apply the safe correction only:

```bash
php artisan incidents:diagnose --fix
```

The `--fix` option inserts the missing resolution log (`action = status_changed`, `new_value = resuelta`, `user_name = sistema`, `metadata.source = backfill`). It does not modify the incident status.

The mismatch between an incident's status and its latest log is intentionally left unresolved: there is no reliable way to determine which value is correct.

Duplicate logs are not deleted either. Removing them would be destructive, and there is no reliable way to determine which entry should be kept.

### SQL diagnostic queries

**Resolved incidents without a resolution log.** This detects incidents whose status is `resuelta` but have no `status_changed` or `reopened` log setting `new_value = resuelta`. An incident created directly with that status does not count as a traced resolution.

```sql
SELECT id, title, status
FROM incidents
WHERE status = 'resuelta'
  AND NOT EXISTS (
    SELECT 1
    FROM incident_logs
    WHERE incident_logs.incident_id = incidents.id
      AND action IN ('status_changed', 'reopened')
      AND new_value = 'resuelta'
  );
```

**Incident status differs from its latest status-setting log.** The subquery selects the most recent log by timestamp and ID.

```sql
SELECT i.id, i.title, i.status, l.new_value, l.id AS log_id
FROM incidents i
JOIN incident_logs l ON l.id = (
    SELECT l2.id
    FROM incident_logs l2
    WHERE l2.incident_id = i.id
      AND l2.action IN ('created', 'status_changed', 'reopened')
    ORDER BY l2.created_at DESC, l2.id DESC
    LIMIT 1
)
WHERE l.new_value <> i.status;
```

**Duplicate log entries.** Groups entries by the fields that should identify the same change. A `count(*) > 1` indicates duplicate records rather than separate changes.

```sql
SELECT incident_id, action, old_value, new_value, created_at, COUNT(*) AS copies
FROM incident_logs
GROUP BY incident_id, action, old_value, new_value, created_at
HAVING COUNT(*) > 1;
```

## Design decisions

- Status flow: `abierta` → `en_revision` → `bloqueada` or `resuelta`. A `bloqueada` incident can return to `en_revision`. A `resuelta` incident can only transition back to `abierta` through an explicit reopening action.
- These values are defined in PHP enums (`App\Enums\IncidentStatus`, `IncidentPriority`, `IncidentLogAction`).
- Incident creation, status changes, reopening, and comments are handled within database transactions. Their corresponding `incident_logs` entries are written in the same transaction.
- An unresolved incident is marked as overdue when more than 7 days have passed since `created_at`. Blocked incidents are highlighted in amber.
- Application timezone: `Europe/Madrid`.

## Tests

```bash
php artisan test
```

Tests cover status transitions, reopening with a required reason, and diagnostics in both dry-run and `--fix` modes.

## AI usage

The use of AI during development is documented in [ai-process/USO-DE-IA.md](ai-process/USO-DE-IA.md).

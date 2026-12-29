# Backend guide

The browser calls `api.php` asynchronously and updates the page with JSON. The PHP backend validates inputs, checks roles, and uses PDO prepared statements for database queries with user-supplied values.

| File | Responsibility |
| --- | --- |
| `index.php` | Appends one log line per homepage GET and serves `views/home.html`. |
| `api.php` | Routes actions, checks CSRF tokens on POST, and returns JSON. |
| `config/database.php` | Reads connection settings, opens PDO, binds prepared statement parameters, and wraps transactions. |
| `includes/common.php` | Validates inputs, converts local dates and UTC timestamps, and uses `htmlspecialchars()` on outgoing display strings. |
| `includes/auth.php` | Registers donors, verifies hashed passwords, renews sessions at sign-in, checks role and status, and ends sessions after 30 minutes of inactivity. |
| `includes/workflow.php` | Creates, edits, cancels, collects, and deletes eligible donations. Locks the row before checking ownership and changing an existing listing. Collected rows are retained. |
| `includes/records.php` | Public search, pagination, role-scoped dashboards, and daily or monthly activity totals. |
| `includes/photos.php`, `photo.php` | Validate optional images and serve stored photos through the PHP endpoint. |
| `tools/init-db.php`, `tools/setup-admin.php` | CLI-only schema bootstrap and first-administrator creation. |

The report counts listings by creation date and collected pickups by collection date. Its date range is interpreted in the configured community time zone.

## Homepage log

`storage/homepage.log` is created on the first homepage GET. Each line contains a UTC timestamp, the literal `username=user_agent`, and the browser's User-Agent header. The file does not contain login credentials. Apache denies direct HTTP access to `storage/`.

```text
2026-12-16T10:00:00Z    username=user_agent    user_agent=Example browser
```

## Verification

Check database structure and donation statuses with the [schema check](database-design.md#schema-verification). Use the [browser walkthrough](browser-testing.md) to verify the complete donation and pickup flow, including ownership, suspension, reporting, and log privacy.

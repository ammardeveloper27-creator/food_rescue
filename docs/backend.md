# Phase 4: The PHP backend

JavaScript calls `api.php` and updates the HTML page with the JSON response. PHP does not build the dashboards or inject HTML into the page. The backend uses Core PHP and **PDO** with native prepared statements; its connection cannot switch away from `food_rescue_simple_db`.

| File | Responsibility |
| --- | --- |
| `index.php` | Appends one plain-text log line per GET to the homepage, then serves `views/home.html` unchanged. |
| `api.php` | Chooses the requested action, checks the session and CSRF token, and returns JSON. |
| `config/database.php` | PDO, prepared queries, fetch helpers, and transactions. |
| `includes/common.php` and `includes/auth.php` | Input validation, HTML escaping, local and UTC dates, passwords, sessions, and access checks. |
| `includes/workflow.php` | Donation CRUD, requests, approval, cancellation, and both handover confirmations. |
| `includes/records.php` | Search, pagination, dashboard counts, and daily/monthly report summaries. |
| `includes/photos.php` and `photo.php` | Photo checks, unique filenames, and safe delivery of image bytes. |
| `tools/setup-admin.php` | Local CLI-only setup for one initial administrator. |

## The required homepage log

The file is `storage/homepage.log`. The first visit creates it and each later GET adds a new line. It records the UTC timestamp, the literal `username=user_agent` entry, and the browser's User-Agent header. It does not log account credentials. For example:

```text
2026-12-16T10:00:00Z    username=user_agent    user_agent=Example browser
```

The file is read from the local filesystem only. Apache denies direct browser access to `storage/`.

## Isolated verification

- Two homepage loads added exactly two log entries. Direct browser requests for the log, configuration, HTML source folder, SQL, and admin setup tool returned `403`.
- Donor and recipient registration, duplicate email rejection, separate role checks, session rotation, CSRF rejection, and logout passed. The CLI created the first administrator and rejected a second setup.
- The API created, read, updated, and deleted donations. Only the owner could delete a listing, and only if no request referenced it.
- Pending requests did not reserve food. Approval did, and cancelling an eligible approval restored the available quantity. Expired donations blocked new requests and approvals.
- Donor confirmation alone did not increase collected units. Receipt confirmed by the correct recipient moved the units to collected; a repeat confirmation was rejected. A 12-unit donation became fully collected only after handovers of 4 and 8 units. A dispute kept its allocated units.
- Two PDO processes competed to approve seven units each from a ten-unit donation. Exactly one succeeded: 3 available, 7 allocated, and 0 collected.
- Admin counts and reports used actual test rows. Suspension removed an already-signed-in account's access. A valid JPEG was accepted with a unique filename; a mismatched extension was rejected.
- The tests ran with a temporary Apache and MariaDB instance using only the separate schema. The test configuration, users, and uploads were not copied into the project.

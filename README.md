# FoodRescue Simple

FoodRescue Simple is a coursework project built with Core PHP, PDO, HTML5, external CSS, and vanilla JavaScript.

Donors sign in to publish surplus food with a quantity, pickup address, and deadline. Anyone can use **Find food** without an account and call the donor to arrange a pickup. After pickup, the donor marks the listing **Collected**, removing it from public search and keeping it in the administrator's activity reports.

Donors manage their own listings and contact details. Administrators review listings across all donors, suspend or restore donor accounts, and run daily or monthly activity reports.

## Set up and demonstrate

- [Local setup](docs/local-setup.md) — run the `food_rescue` clone with XAMPP, create the first administrator, or configure the hosted container.
- [Demo guide](docs/demo-guide.md) — a short presentation walkthrough and a map from coursework requirements to source files.
- [Browser walkthrough](docs/browser-testing.md) — manual checks for the current workflow.

Use a fresh, separate database instance for this clone. The local schema is named `food_rescue_simple_db`; the earlier FoodRescueSimple project uses the same name with an incompatible layout. Never import this schema into the earlier instance.

## Project layout

| Path | Purpose |
| --- | --- |
| `database/food_rescue_simple_db.sql` | Fresh local schema and seven food categories. |
| `database/schema-check.sql` | Transactional test fixtures for a private test database. |
| `tools/init-db.php` | Hosted bootstrap for an existing, empty database. |
| `tools/setup-admin.php` | CLI tool to create the first administrator. |
| `config/local.example.php` | Template for local connection settings. |
| `index.php`, `views/home.html` | Homepage visit logging and the static homepage, browser, and workspace. |
| `login.html`, `register.html`, `assets/` | Account pages, CSS, JavaScript, and media. |
| `api.php`, `includes/`, `photo.php` | JSON API, sessions, donation rules, queries, and photo delivery. |

See the [database design](docs/database-design.md), [frontend guide](docs/frontend.md), and [backend guide](docs/backend.md) for implementation details.

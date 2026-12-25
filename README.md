# FoodRescue Simple

Independent coursework version of FoodRescue. It does not use the original FoodRescue folder, database, login configuration, or uploaded records.

**Database:** `food_rescue_simple_db`  
**Project folder:** `C:\xampp\htdocs\FoodRescueSimple`  
**Local site:** [http://127.0.0.1:8922/FoodRescueSimple/](http://127.0.0.1:8922/FoodRescueSimple/)

The simplified design keeps donor, recipient, and admin dashboards. It removes notifications and a separate collection history page. Completed pickups stay visible on the original request with both confirmation timestamps.

Each workspace overview shows live totals, role-specific shortcuts, and recent activity. Donors see their own listings and incoming requests; recipients see food they can request and their own request updates; administrators see activity across the site.

## Project layout

- `database/food_rescue_simple_db.sql` — first-install schema and categories.
- `database/schema-check.sql` — transactional SQL test fixtures for an isolated database only.
- `config/local.example.php` — example settings for the new database. No real credentials are included.
- `docs/database-design.md` — what each table does and how the workflow is kept short.
- `views/home.html` — the public homepage, food browser, and role workspace, shown as separate views.
- `login.html` and `register.html` — separate sign-in and registration pages.
- `assets/site.css`, `assets/core.js`, `assets/site.js`, and `assets/account.js` — the shared stylesheet and vanilla JavaScript.
- `index.php` — logs the homepage visit, then sends the static HTML file.
- `api.php` and `includes/` — PHP JSON responses, validation, login, and donation workflow.
- `docs/frontend.md` and `docs/backend.md` — interface notes and backend test results.
- `docs/browser-testing.md` — the browser walkthrough and observed results.
- `docs/local-setup.md` — start, stop, and create the initial administrator.
- `docs/demo-guide.md` — the professor walkthrough and course concepts in the source.
- `storage/` and `uploads/` — private spaces for the page log, sessions, and photos.

Use the [local setup guide](docs/local-setup.md) after a reboot and the [demo guide](docs/demo-guide.md) to rehearse. The permanent database starts with the seven food categories and no accounts or donations. No test records were copied into it.

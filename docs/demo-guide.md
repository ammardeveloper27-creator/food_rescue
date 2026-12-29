# Professor demo guide

**In one sentence:** FoodRescue Simple lets donors list surplus food with their pickup address and phone number so anyone in the community can search and contact them directly without needing an account. It uses static HTML screens and vanilla JavaScript to fetch JSON from a Core PHP API backed by PDO.

## Five-minute walkthrough

1. **Homepage:** play the short audio under **Why food rescue matters** and open its transcript. Reload, then show the new last line in `storage/homepage.log` (UTC timestamp, `username=user_agent`, and browser User-Agent).
2. **Donor registration & CRUD:** register a donor account on `register.html` (showing regex validation with `000bad1234` first), sign in, and open **Add donation**. Publish `Demo Bread` with `10` units, pickup address, and a future deadline. Edit it to `12` units from **Donations**, then create and delete a second listing to show full CRUD.
3. **Public Find food (no login required):** sign out and open **Find food**. Search for `Demo Bread` — results update via AJAX without reloading and display the **pickup address**, **donor name**, and clickable **Call** phone number button.
4. **Mark collected:** sign back in as the donor, open **Donations**, and click **Mark collected**. The listing disappears from public search and stays in the workspace as `Collected`.
5. **Administrator:** sign in through the same **Log in** page. Show site-wide totals, donor accounts, and the collected listing in **Donations**. Open **Reports** and run a report for the collection date.

## Where to point in the source

| Implemented concept | Source and what to explain |
| --- | --- |
| HTML5 and multimedia | `views/home.html`: semantic sections, labelled forms, date/number inputs, `<audio controls>`, and the transcript. `login.html` and `register.html` give each account form its own page. |
| External CSS and responsive layout | `assets/site.css`: the color variables at the top and the media queries near the bottom. |
| JavaScript regex validation | `assets/core.js`, `validate()`: contact number, email, positive quantity, and photo extension checks. PHP validates inputs independently. |
| Asynchronous requests and DOM updates | `assets/core.js`, `api()`, fetches JSON. `assets/site.js`, `browse()` and `dashboard()`, update cards and tables without a full page reload. `api.php` routes each action. |
| Core PHP and PDO prepared statements | `config/database.php`, `run_sql()`: the SQL contains `?` placeholders, and input values are bound separately. `includes/records.php`, `browse_records()`, is a concrete search example. |
| Escaping user-generated display values | `includes/common.php`, `escape_output()` and `reply()`: PHP applies `htmlspecialchars()` when sending display text. `assets/core.js`, `plain()` and `element()`: JavaScript decodes that text and writes it through `textContent`. |
| Donation CRUD | `includes/workflow.php`, `save_donation()`, `mark_collected()`, and `remove_donation()`. `includes/records.php`, `browse_records()` and `dashboard_records()`, read them. |
| Sessions, passwords, and roles | `includes/auth.php`: `password_digest()` hashes passwords, `sign_in()` verifies the hash and renews the session, and `require_role()` checks access. `api.php` checks the session's CSRF token on POST. |
| Text file logging | `index.php`: append the UTC timestamp, `username=user_agent`, and browser User-Agent to a private file with a write lock. |

**If asked to change something live:** Edit `--green` near the top of `assets/site.css` or the homepage heading in `views/home.html`, reload, then change it back.

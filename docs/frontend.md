# Frontend guide

The website uses static HTML, an external stylesheet, and vanilla JavaScript. The homepage, public food browser, and workspace are separate views. Donor registration and shared donor/administrator sign-in each have a separate page.

| File | What to look at |
| --- | --- |
| `views/home.html` | Semantic sections, labelled forms, public search, role-based workspace navigation, and a native HTML5 audio player with a transcript. |
| `login.html`, `register.html` | Separate account forms with email, telephone, and password fields. |
| `assets/site.css` | Shared colors, typography, workspace layout, and responsive styles. |
| `assets/core.js` | `api()` fetches JSON, `validate()` checks inputs using regular expressions, and `element()` inserts plain text into the DOM. |
| `assets/site.js` | `renderRoute()` switches views; `browse()`, `dashboard()`, and `renderOverview()` update listings, tables, and counters. |
| `assets/account.js` | Fetches a session token and submits the account forms asynchronously. |
| `assets/intro.wav` | Spoken homepage introduction describing public browsing, calling the donor, and how the donor records collection. The displayed transcript matches the narration. |

**Find food** is public. Visitors can filter by name, category, pickup address, pickup date, and minimum quantity. Each result shows the donor's name, phone link, pickup address, and deadline.

The donor workspace shows the donor's own listing totals, recent donations, status counts, and links to add or manage listings. Donors can also update their public contact number in **Profile**. The administrator workspace shows site-wide donation activity, user management, and reports. The API enforces access when data is requested or changed.

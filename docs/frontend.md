# Phase 3: Frontend

This page records the frontend preview before the database was connected. The live HTML was moved to `views/home.html` in [Phase 4](backend.md); the preview buttons and `preview.json` were removed.

The simplified version has one HTML page, one external CSS file, and one vanilla JavaScript file. There are no frontend frameworks, dependencies, or PHP-rendered views.

| File | What to look at |
| --- | --- |
| `index.html` | Semantic HTML, labelled forms, dashboard sections, the supplied photo, and an HTML5 audio player with a transcript. |
| `assets/site.css` | The color variables at the top and the mobile rule at the end. |
| `assets/site.js` | `api()` sends requests. `validate()` checks form values with JavaScript and regular expressions. `browse()` and `dashboard()` update the DOM. |
| `assets/preview.json` | Temporary category data only. There are no example users, donations, or invented statistics. |

The donor layout includes donation entry and incoming requests. The recipient layout includes their requests and the available food browser. The admin layout includes a small overview, donation and request tables, user management, and a date report form. Each has a labelled preview button. The homepage photo is a copy of the image supplied for the original FoodRescue site. The ten-second audio introduction is stored locally as `assets/intro.wav`.

## Preview checks

- All three dashboard buttons opened their intended layouts.
- Search fetched the preview data without reloading the page. JavaScript inserted the seven categories into the forms.
- The registration form rejected a nonnumeric contact number. Valid test inputs showed a notice that nothing was sent or saved.
- Chromium loaded the supplied photo and read 10.2 seconds of audio without a media error. The checked phone (390 CSS pixels) and desktop (1000 CSS pixels) layouts had no horizontal overflow.
- The preview used a separate loopback Apache listener. No database was connected and the original app was not changed.

## Next connection points

The page is prepared to fetch `api.php` for session data, search, dashboard records, and reports. Forms will send their changes as POST requests with a session token. The next phase will remove the preview controls, connect PDO, and use a small PHP entry point to record each homepage load before serving the same static HTML.

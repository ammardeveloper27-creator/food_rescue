# Phase 5: Browser integration

The connected app was tested in Chromium against a temporary copy of `food_rescue_simple_db`, not the original FoodRescue database. The browser used the regular forms and buttons.

| Check | Observed result |
| --- | --- |
| Donor registration and sign-in | A new test donor registered and opened the donor dashboard. Signing out allowed switching to the recipient and administrator accounts. |
| Create and edit | The donor published a 10-unit listing with a JPEG. The image loaded on the public card. An edit changed the quantity to 12 without creating another listing. |
| Asynchronous search | The recipient filtered by food name and category, getting one result without a page reload. |
| Request and approval | A request for 4 units left all 12 available while pending. Approval changed the counts to 8 available, 4 allocated, and 0 collected. |
| Pickup confirmations | Donor confirmation recorded a timestamp and left the request at `Awaiting Receipt`. Recipient confirmation added the second timestamp, marked the request `Completed`, and moved all 4 units from allocated to collected. The other 8 units remained available. |
| Delete rules | A separate listing with no request history could be deleted after confirming the prompt. The listing with a completed request did not offer Delete. |
| Admin review | The administrator saw the donor's name, `Partially Collected` on the donation, and `Completed` on the request. Both daily and monthly reports returned database totals. |
| Homepage media and layout | The supplied hero image loaded, the 10.2-second audio played, and the checked dashboard viewport had no horizontal page overflow. The final browser check showed no console errors. |

Integration changes: the admin donation table now shows the donor's name; action buttons are disabled while saving; and an older search response cannot replace a newer one.

The browser test data was not copied into the project. See [Phase 4](backend.md) for the separate tests of server-side ownership, expiration, concurrent approvals, and homepage log access.

## Presentation revision

The original FoodRescue colors, type, and imagery were restored in the simplified app. Log in and Register are distinct pages, and the homepage, donation browser, and dashboard each show only their own content. Dashboard navigation separates forms, donations, requests, and reports. Pickup details expand inside each request.

On an isolated copy, registration led to the separate login page, the donor published a listing, and the recipient searched for it and requested three units in a dialog. The donor approved and confirmed handover; the recipient confirmed receipt, and the request showed two timestamps. The administrator opened the report from the workspace. The homepage, food browser, workspace, login, and registration had no horizontal page overflow at 390 CSS pixels.

## Dashboard overview revision

- The administrator overview showed real recent donations and requests, including an expired donation, an approved request, and a cancelled request in its status totals.
- The donor overview did not show another donor's donation. The recipient got currently available listings and their own request history. Requesting food from a recent listing updated the overview count and displayed the new pending request without leaving the overview.
- Find food and Sign out were visible in the workspace header. At 390 CSS pixels, the workspace had no horizontal page overflow, and Sign out remained reachable while scrolled down.

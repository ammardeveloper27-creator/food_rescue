# Browser walkthrough

Use the `food_rescue` clone with a private test database. Create an administrator using the [local setup guide](local-setup.md#create-the-first-administrator). Use two browser profiles or a private window to compare donor, administrator, and public views.

| Check | Expected result |
| --- | --- |
| Homepage and audio | The hero image loads. The player describes browsing without an account, calling the donor, and the donor marking pickup complete. The transcript matches the narration. |
| Register and sign in | An invalid phone number is rejected. Valid registration leads to the separate login page; sign-in opens the donor overview. |
| Publish and edit | Add a listing with a future deadline and a valid JPG, PNG, or WebP. It appears in the workspace and public browser. Editing its quantity updates the same listing. |
| Browse without signing in | A visitor can filter results without a page reload. The card displays the donor's name, a `tel:` link, the pickup address, the quantity, and the deadline. |
| Donor ownership | Register a second donor and sign in. Their workspace shows only their own listings. |
| Mark collected | The original donor confirms **Mark collected** after pickup. The listing leaves public search, appears as `Collected` on the dashboard, and no longer offers **Delete**. |
| Cancel and delete | Cancel a separate active listing; it leaves public search and appears as `Cancelled` in the workspace. Delete an uncollected listing to remove it from both views. |
| Admin reports | Sign in through the same login page. Check the site-wide overview and donations. Run daily and monthly reports for the collection date and verify that the collected listing is still counted. |
| Admin account controls | Suspending a donor removes their active listings from public search and blocks access to their workspace. Restoring the donor makes their still-active listings visible again. |
| Mobile layout | At a narrow viewport, check the homepage, forms, public search, and workspace. Tables can scroll inside their panels and **Sign out** remains accessible. |
| Homepage log | Reload the homepage and inspect the new line in `storage/homepage.log` on disk. Opening the log URL in the browser should return `403`. |

The [SQL check](database-design.md#schema-verification) covers the `Expired` status without waiting for a browser listing to pass its deadline.

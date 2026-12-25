# Simplified database design

This version uses only `food_rescue_simple_db`. Its schema is in `database/food_rescue_simple_db.sql`. Do not import it if a schema of that name already exists; use a separate server if necessary. No user accounts or test donations are seeded.

| Table | Purpose |
| --- | --- |
| `Users` | Login accounts. Each email is unique. The role is Donor, Recipient, or Administrator. |
| `Categories` | The seven food categories selected when listing food. |
| `Donations` | Food details, pickup deadline, and stock counters. |
| `Requests` | Requested units, decisions, rejection or dispute reasons, and both handover timestamps. A completed request is itself the permanent handover record, so there is no separate collection table or page. |

`Donation_Statuses` is a view, not a fifth table. It calculates the current status based on the pickup deadline and counters. No status needs to be reset on a schedule. A fully collected donation stays collected even after its deadline.

## Stock and record rules

1. `total = available + allocated + collected`. Pending requests do not reserve units.
2. Approval moves units from available to allocated. The PDO backend will lock the donation with `SELECT ... FOR UPDATE`, check the deadline and available stock, then update both rows in one transaction.
3. A recipient can cancel a pending request or cancel an approved request before handover. Cancelling an approved request sends its allocated units back to available.
4. The donor records handover first. The recipient must confirm receipt before anything moves to collected. The request saves both timestamps. A dispute holds its allocation for review and does not count as collected.
5. Deleting is only for a donor's own donation that has **never received a request**. The foreign key also prevents accidental deletion of a listing with request history. If a listing has pending requests and no stock allocated or collected, cancellation preserves the records.
6. Dates are stored in UTC. The PHP connection will set its session time zone to UTC and the interface will use the configured community time zone.

The database protects counter totals, positive quantities, relationships, and confirmation combinations. The backend still has to check ownership, roles, deadlines, and whether a status change is allowed.

## Schema verification

The import passed on a temporary XAMPP MariaDB 10.4.32 instance. A fresh schema had four tables, one view, seven categories, and zero user accounts.

`database/schema-check.sql` verified reservations, release on cancellation, both confirmation steps, partial and full collection, disputes, expiration, and deletion of an unrequested listing. Additional checks rejected unbalanced stock, a zero-quantity request, a rejection without a reason, marking a collection complete without recipient confirmation, and deleting a listing that has a request. Fixtures rolled back and the test server was shut down. These were SQL-level checks; PHP permissions and simultaneous approvals will be tested after the backend is implemented.

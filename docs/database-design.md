# Database design

[`database/food_rescue_simple_db.sql`](../database/food_rescue_simple_db.sql) creates a fresh local database with three tables, one view, and seven categories. It seeds no accounts or donations. The hosted initializer in `tools/init-db.php` creates the same tables, view, and categories in the database selected by the hosting environment.

| Table | Purpose |
| --- | --- |
| `Users` | Donor and administrator accounts, with a unique email, a password hash, and an active or suspended status. |
| `Categories` | The seven available food categories, each with a unique name. |
| `Donations` | A donor-owned listing with a category, description, pickup address, quantity, deadline, optional photo filename, and collection or cancellation timestamp. |

`Donation_Statuses` calculates each listing's status when it is read:

| Status | Rule |
| --- | --- |
| `Cancelled` | A cancellation timestamp is set. |
| `Collected` | A collection timestamp is set. |
| `Expired` | The pickup deadline has passed and neither timestamp is set. |
| `Available` | The deadline is still in the future and neither timestamp is set. |

Public search shows available listings from active donors. Each donation has one quantity, and collecting it marks the entire listing collected. People arrange pickup directly by phone. Donors can edit, cancel, or collect active listings they own, and can delete their own uncollected listings. Collected listings stay in the database for reporting. PHP checks those workflow rules; the database enforces positive quantities, deadlines later than creation, valid references, and mutually exclusive collection and cancellation timestamps.

Database timestamps are in UTC. PHP converts dates for display, pickup deadlines, and report filters using the configured community time zone.

## Schema verification

Run `database/schema-check.sql` after installing the schema on a **private test instance**. In the SQL client, from the project folder:

```sql
SOURCE database/schema-check.sql
```

| Check | Expected result |
| --- | --- |
| `available` | `Available`, quantity `12` after the edit, both timestamps unset. |
| `collected` | `Collected` with a collection timestamp. |
| `expired` | `Expired`. |
| `cancelled` | `Cancelled` even after its deadline. |
| `collected_past_deadline` | `Collected` even after its deadline. |
| `deleted` | `1` affected row. |
| `users_after_rollback`, `donations_after_rollback` | `0` fixture rows each. |
| `categories_after_rollback` | `7` on a fresh install. |

The SQL check exercises the schema and view directly. Run the [browser walkthrough](browser-testing.md) to check forms, permissions, and public visibility.

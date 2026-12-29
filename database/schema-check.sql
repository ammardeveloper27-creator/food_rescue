-- Run only on a private test instance after importing database/food_rescue_simple_db.sql.
-- All fixture rows are rolled back. This tests the current donor-managed pickup flow.

USE `food_rescue_simple_db`;
SET SESSION time_zone = '+00:00';
START TRANSACTION;
SET @now = UTC_TIMESTAMP();

INSERT INTO Users (full_name, email, password_hash, contact_number, role) VALUES
    ('Test Donor', 'simple-donor@example.invalid', '!test-only', '0000000001', 'Donor');
SET @donor = LAST_INSERT_ID();
INSERT INTO Users (full_name, email, password_hash, contact_number, role) VALUES
    ('Test Administrator', 'simple-admin@example.invalid', '!test-only', '0000000002', 'Administrator');
SET @category = (SELECT category_id FROM Categories WHERE category_name = 'Bakery');

-- A new listing is Available before its deadline and can be edited while active.
INSERT INTO Donations (donor_id, category_id, food_name, description, pickup_location, deadline, quantity)
VALUES (@donor, @category, 'Bread', 'Test fixture', 'Test entrance', @now + INTERVAL 1 DAY, 10);
SET @donation = LAST_INSERT_ID();
UPDATE Donations SET quantity = 12 WHERE donation_id = @donation;
SELECT 'available', status, quantity, collected_at IS NULL AS not_collected, cancelled_at IS NULL AS not_cancelled
FROM Donation_Statuses WHERE donation_id = @donation;

-- The donor marks a listing collected once it has been picked up.
UPDATE Donations SET collected_at = @now WHERE donation_id = @donation;
SELECT 'collected', status, collected_at IS NOT NULL AS has_collected_at
FROM Donation_Statuses WHERE donation_id = @donation;

-- A missed deadline makes an uncollected, uncancelled listing Expired.
INSERT INTO Donations (donor_id, category_id, food_name, description, pickup_location, created_at, deadline, quantity)
VALUES (@donor, @category, 'Expired bread', 'Test fixture', 'Test entrance', @now - INTERVAL 2 DAY, @now - INTERVAL 1 DAY, 2);
SELECT 'expired', status FROM Donation_Statuses WHERE donation_id = LAST_INSERT_ID();

-- Cancelling hides a listing. Cancelled takes precedence over an elapsed deadline.
INSERT INTO Donations (
    donor_id, category_id, food_name, description, pickup_location, created_at, deadline, quantity, cancelled_at
) VALUES (@donor, @category, 'Cancelled bread', 'Test fixture', 'Test entrance',
    @now - INTERVAL 3 DAY, @now - INTERVAL 1 DAY, 2, @now - INTERVAL 2 DAY);
SELECT 'cancelled', status FROM Donation_Statuses WHERE donation_id = LAST_INSERT_ID();

-- Collected takes precedence over an elapsed deadline.
INSERT INTO Donations (
    donor_id, category_id, food_name, description, pickup_location, created_at, deadline, quantity, collected_at
) VALUES (@donor, @category, 'Collected bread', 'Test fixture', 'Test entrance',
    @now - INTERVAL 3 DAY, @now - INTERVAL 1 DAY, 2, @now - INTERVAL 2 DAY);
SELECT 'collected_past_deadline', status FROM Donation_Statuses WHERE donation_id = LAST_INSERT_ID();

-- Delete an uncollected listing; the application enforces ownership and preserves collected listings.
INSERT INTO Donations (donor_id, category_id, food_name, description, pickup_location, deadline, quantity)
VALUES (@donor, @category, 'Deleted bread', 'Test fixture', 'Test entrance', @now + INTERVAL 1 DAY, 3);
SET @deletable = LAST_INSERT_ID();
DELETE FROM Donations WHERE donation_id = @deletable AND donor_id = @donor;
SELECT 'deleted', ROW_COUNT() AS affected_rows;

ROLLBACK;
SELECT 'users_after_rollback', COUNT(*) AS remaining_users
FROM Users WHERE email LIKE 'simple-%@example.invalid';
SELECT 'donations_after_rollback', COUNT(*) AS remaining_donations FROM Donations WHERE donor_id = @donor;
SELECT 'categories_after_rollback', COUNT(*) AS categories FROM Categories;

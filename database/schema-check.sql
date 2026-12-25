-- Run only on a private test instance. All fixture rows roll back.
USE `food_rescue_simple_db`;
SET SESSION time_zone = '+00:00';
START TRANSACTION;
SET @now = UTC_TIMESTAMP();

INSERT INTO Users (full_name, email, password_hash, contact_number, role) VALUES
    ('Test Donor', 'simple-donor@example.invalid', '!test-only', '0000000001', 'Donor');
SET @donor = LAST_INSERT_ID();
INSERT INTO Users (full_name, email, password_hash, contact_number, role) VALUES
    ('Test Recipient', 'simple-recipient@example.invalid', '!test-only', '0000000002', 'Recipient');
SET @recipient = LAST_INSERT_ID();
SET @category = (SELECT category_id FROM Categories WHERE category_name = 'Bakery');

INSERT INTO Donations (donor_id, category_id, food_name, description, pickup_location, deadline, total_quantity, available_quantity)
VALUES (@donor, @category, 'Bread', 'Test fixture', 'Test entrance', @now + INTERVAL 1 DAY, 10, 10);
SET @donation = LAST_INSERT_ID();

INSERT INTO Requests (donation_id, recipient_id, quantity) VALUES (@donation, @recipient, 4);
SET @first = LAST_INSERT_ID();
SELECT 'pending', status, available_quantity, allocated_quantity, collected_quantity
FROM Donation_Statuses WHERE donation_id = @donation;

SELECT donation_id INTO @locked FROM Donations WHERE donation_id = @donation FOR UPDATE;
UPDATE Requests SET status = 'Approved', approved_at = @now WHERE request_id = @first;
UPDATE Donations SET available_quantity = 6, allocated_quantity = 4 WHERE donation_id = @donation;
SELECT 'approved', status, available_quantity, allocated_quantity, collected_quantity
FROM Donation_Statuses WHERE donation_id = @donation;

UPDATE Requests SET status = 'Awaiting Receipt', donor_confirmed_at = @now WHERE request_id = @first;
SELECT 'donor_only', status, recipient_confirmed_at IS NULL FROM Requests WHERE request_id = @first;
UPDATE Requests SET status = 'Completed', recipient_confirmed_at = @now WHERE request_id = @first;
UPDATE Donations SET allocated_quantity = 0, collected_quantity = 4 WHERE donation_id = @donation;
SELECT 'partial', status, available_quantity, allocated_quantity, collected_quantity
FROM Donation_Statuses WHERE donation_id = @donation;

INSERT INTO Requests (donation_id, recipient_id, quantity, status, approved_at)
VALUES (@donation, @recipient, 6, 'Approved', @now);
SET @second = LAST_INSERT_ID();
UPDATE Donations SET available_quantity = 0, allocated_quantity = 6 WHERE donation_id = @donation;
UPDATE Requests SET status = 'Cancelled' WHERE request_id = @second;
UPDATE Donations SET available_quantity = 6, allocated_quantity = 0 WHERE donation_id = @donation;
SELECT 'restored', status, available_quantity, allocated_quantity, collected_quantity
FROM Donation_Statuses WHERE donation_id = @donation;

INSERT INTO Requests (donation_id, recipient_id, quantity, status, approved_at, donor_confirmed_at, recipient_confirmed_at)
VALUES (@donation, @recipient, 6, 'Completed', @now, @now, @now);
UPDATE Donations SET available_quantity = 0, collected_quantity = 10 WHERE donation_id = @donation;
SELECT 'full', status, available_quantity, allocated_quantity, collected_quantity
FROM Donation_Statuses WHERE donation_id = @donation;
SELECT 'handover_records', COUNT(*), SUM(quantity) FROM Requests
WHERE donation_id = @donation AND status = 'Completed';

INSERT INTO Donations (donor_id, category_id, food_name, description, pickup_location, deadline, total_quantity, available_quantity)
VALUES (@donor, @category, 'Reserved bread', 'Test fixture', 'Test entrance', @now + INTERVAL 1 DAY, 2, 2);
SET @reserved = LAST_INSERT_ID();
INSERT INTO Requests (donation_id, recipient_id, quantity, status, approved_at)
VALUES (@reserved, @recipient, 2, 'Approved', @now);
SET @dispute = LAST_INSERT_ID();
UPDATE Donations SET available_quantity = 0, allocated_quantity = 2 WHERE donation_id = @reserved;
SELECT 'reserved', status, allocated_quantity FROM Donation_Statuses WHERE donation_id = @reserved;
UPDATE Requests SET status = 'Awaiting Receipt', donor_confirmed_at = @now WHERE request_id = @dispute;
UPDATE Requests SET status = 'Disputed', reason = 'Pickup issue' WHERE request_id = @dispute;
SELECT 'disputed', r.status, d.allocated_quantity, d.collected_quantity
FROM Requests AS r JOIN Donations AS d ON d.donation_id = r.donation_id WHERE r.request_id = @dispute;

INSERT INTO Donations (
    donor_id, category_id, food_name, description, pickup_location, created_at, deadline, total_quantity, available_quantity
) VALUES (@donor, @category, 'Expired bread', 'Test fixture', 'Test entrance',
    @now - INTERVAL 2 DAY, @now - INTERVAL 1 DAY, 2, 2);
SELECT 'expired', status FROM Donation_Statuses WHERE donation_id = LAST_INSERT_ID();

INSERT INTO Donations (donor_id, category_id, food_name, description, pickup_location, deadline, total_quantity, available_quantity)
VALUES (@donor, @category, 'Unrequested bread', 'Test fixture', 'Test entrance', @now + INTERVAL 1 DAY, 2, 2);
SET @unrequested = LAST_INSERT_ID();
DELETE FROM Donations WHERE donation_id = @unrequested AND donor_id = @donor;
SELECT 'eligible_delete', ROW_COUNT();

ROLLBACK;
SELECT 'users_after_rollback', COUNT(*) FROM Users WHERE email LIKE 'simple-%@example.invalid';

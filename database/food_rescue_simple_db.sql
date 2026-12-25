-- Fresh installation only. Stop if food_rescue_simple_db already exists.
CREATE DATABASE `food_rescue_simple_db`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `food_rescue_simple_db`;
SET SESSION time_zone = '+00:00';

CREATE TABLE Users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    contact_number VARCHAR(25) NOT NULL,
    role ENUM('Donor', 'Administrator') NOT NULL DEFAULT 'Donor',
    account_status ENUM('Active', 'Suspended') NOT NULL DEFAULT 'Active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE Categories (
    category_id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE Donations (
    donation_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    donor_id INT UNSIGNED NOT NULL,
    category_id SMALLINT UNSIGNED NOT NULL,
    food_name VARCHAR(100) NOT NULL,
    description VARCHAR(1000) NOT NULL,
    pickup_location VARCHAR(180) NOT NULL,
    deadline DATETIME NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    image_name VARCHAR(80) DEFAULT NULL,
    collected_at DATETIME DEFAULT NULL,
    cancelled_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_donation_category_deadline (category_id, deadline),
    CONSTRAINT fk_simple_donation_donor FOREIGN KEY (donor_id) REFERENCES Users (user_id),
    CONSTRAINT fk_simple_donation_category FOREIGN KEY (category_id) REFERENCES Categories (category_id),
    CONSTRAINT chk_simple_quantity CHECK (quantity > 0),
    CONSTRAINT chk_simple_deadline CHECK (deadline > created_at),
    CONSTRAINT chk_simple_donation_state CHECK (collected_at IS NULL OR cancelled_at IS NULL)
) ENGINE=InnoDB;

-- Read the current status from timestamps and the deadline; no scheduled update is needed.
CREATE SQL SECURITY INVOKER VIEW Donation_Statuses AS
SELECT d.*,
       CASE
           WHEN d.cancelled_at IS NOT NULL THEN 'Cancelled'
           WHEN d.collected_at IS NOT NULL THEN 'Collected'
           WHEN d.deadline <= UTC_TIMESTAMP() THEN 'Expired'
           ELSE 'Available'
       END AS status
FROM Donations AS d;

INSERT INTO Categories (category_name) VALUES
    ('Bakery'), ('Fresh Produce'), ('Prepared Meals'), ('Pantry Staples'),
    ('Dairy & Eggs'), ('Beverages'), ('Other Food');

<?php // Course Term Project version 16122026
declare(strict_types=1);

// CLI-only database bootstrap for hosted deployments (creates tables & default categories once).
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/auth.php';

$pdo = null;
for ($attempt = 1; $attempt <= 10; $attempt++) {
    try {
        $pdo = db();
        break;
    } catch (Throwable $error) {
        fwrite(STDERR, "Waiting for database (attempt $attempt/10): " . $error->getMessage() . "\n");
        if ($attempt < 10) {
            sleep(2);
        }
    }
}
if ($pdo === null) {
    fwrite(STDERR, "Database not reachable during startup; schema initialization failed.\n");
    exit(1);
}

$pdo->exec("
CREATE TABLE IF NOT EXISTS Users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    contact_number VARCHAR(25) NOT NULL,
    role ENUM('Donor', 'Administrator') NOT NULL DEFAULT 'Donor',
    account_status ENUM('Active', 'Suspended') NOT NULL DEFAULT 'Active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$pdo->exec("
CREATE TABLE IF NOT EXISTS Categories (
    category_id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB");

$pdo->exec("
CREATE TABLE IF NOT EXISTS Donations (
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
) ENGINE=InnoDB");

// CREATE TABLE IF NOT EXISTS cannot upgrade the previous donation schema.
try {
    $pdo->query('SELECT quantity, collected_at, cancelled_at FROM Donations LIMIT 0');
} catch (PDOException $error) {
    if ($error->getCode() !== '42S22') {
        throw $error;
    }
    fwrite(STDERR, "Incompatible donation schema. Configure a fresh database for this version.\n");
    exit(1);
}

$pdo->exec("
CREATE OR REPLACE SQL SECURITY INVOKER VIEW Donation_Statuses AS
SELECT d.*,
       CASE
           WHEN d.cancelled_at IS NOT NULL THEN 'Cancelled'
           WHEN d.collected_at IS NOT NULL THEN 'Collected'
           WHEN d.deadline <= UTC_TIMESTAMP() THEN 'Expired'
           ELSE 'Available'
       END AS status
FROM Donations AS d");

$categories = ['Bakery', 'Fresh Produce', 'Prepared Meals', 'Pantry Staples', 'Dairy & Eggs', 'Beverages', 'Other Food'];
$insert = $pdo->prepare('INSERT IGNORE INTO Categories (category_name) VALUES (?)');
foreach ($categories as $name) {
    $insert->execute([$name]);
}

// Create the single initial administrator once if ADMIN_EMAIL and ADMIN_PASSWORD env vars are set.
$adminEmail = getenv('ADMIN_EMAIL') ?: '';
$adminPassword = getenv('ADMIN_PASSWORD') ?: '';
if ($adminEmail !== '' && $adminPassword !== ''
    && !sql_value("SELECT user_id FROM Users WHERE role = 'Administrator' LIMIT 1")) {
    $fields = account_fields([
        'email' => $adminEmail,
        'full_name' => getenv('ADMIN_NAME') ?: 'FoodRescue Admin',
        'contact_number' => getenv('ADMIN_PHONE') ?: '0300-0000000',
    ]);
    insert_account($fields, $adminPassword, 'Administrator');
    fwrite(STDOUT, "Initial administrator account created.\n");
}

fwrite(STDOUT, "Database schema and categories verified.\n");

<?php // Course Term Project version 16122026
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/includes/auth.php';

if ($argc !== 4) {
    fwrite(STDERR, "Usage: php tools/setup-admin.php <email> <full-name> <contact-number>\n");
    exit(1);
}
try {
    $password = getenv('FOOD_RESCUE_SIMPLE_ADMIN_PASSWORD');
    if ($password === false || $password === '') {
        throw new DomainException('Set FOOD_RESCUE_SIMPLE_ADMIN_PASSWORD in the calling process first.');
    }
    $fields = account_fields(['email' => $argv[1], 'full_name' => $argv[2], 'contact_number' => $argv[3]]);
    $lock = 'food_rescue_simple_db:admin';
    if ((int) sql_value('SELECT GET_LOCK(?, 5)', [$lock]) !== 1) {
        throw new DomainException('Another administrator setup is running. Try again.');
    }
    try {
        if (sql_value("SELECT user_id FROM Users WHERE role = 'Administrator' LIMIT 1")) {
            throw new DomainException('An administrator already exists. No account was created.');
        }
        insert_account($fields, $password, 'Administrator');
    } finally {
        sql_value('SELECT RELEASE_LOCK(?)', [$lock]);
    }
    fwrite(STDOUT, "FoodRescue Simple administrator created.\n");
} catch (DomainException $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
} catch (Throwable) {
    fwrite(STDERR, "Setup failed. Check the separate database configuration and use a unique email.\n");
    exit(1);
}

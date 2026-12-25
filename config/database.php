<?php // Course Term Project version 16122026
declare(strict_types=1);

// Load database settings from Railway env vars when hosted, or config/local.php locally.
function settings(): array
{
    static $settings = null;
    if ($settings === null) {
        if (getenv('MYSQLHOST')) {
            $settings = [
                'host' => getenv('MYSQLHOST'),
                'port' => (int) (getenv('MYSQLPORT') ?: 3306),
                'database' => getenv('MYSQLDATABASE') ?: 'railway',
                'user' => getenv('MYSQLUSER') ?: '',
                'password' => getenv('MYSQLPASSWORD') ?: '',
                'timezone' => getenv('APP_TIMEZONE') ?: 'UTC',
            ];
        } else {
            $file = __DIR__ . '/local.php';
            $settings = is_file($file) ? require $file : [];
        }
    }
    return $settings;
}

// Open one shared PDO connection (reused across queries).
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $settings = settings();
        $host = $settings['host'] ?? '127.0.0.1';
        $database = $settings['database'] ?? 'food_rescue_simple_db';
        $port = filter_var($settings['port'] ?? 33318, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65535],
        ]);
        if (!is_string($host) || !preg_match('/\A[a-zA-Z0-9._:-]+\z/', $host)
            || !is_string($database) || !preg_match('/\A[a-zA-Z0-9_]+\z/', $database)
            || !$port || empty($settings['user']) || !isset($settings['password'])) {
            throw new RuntimeException('Configure the database in environment variables or config/local.php.');
        }
        $dsn = "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4";
        $pdo = new PDO($dsn, $settings['user'], $settings['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ]);
        $pdo->exec("SET SESSION time_zone = '+00:00'");
    }
    return $pdo;
}

// Run a prepared SQL statement with ? placeholders to prevent SQL injection.
function run_sql(string $sql, array $values = []): PDOStatement
{
    $statement = db()->prepare($sql);
    foreach ($values as $index => $value) {
        $type = $value === null ? PDO::PARAM_NULL : (is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $statement->bindValue($index + 1, $value, $type);
    }
    $statement->execute();
    return $statement;
}

function fetch_row(string $sql, array $values = []): ?array
{
    return run_sql($sql, $values)->fetch() ?: null;
}

function fetch_rows(string $sql, array $values = []): array
{
    return run_sql($sql, $values)->fetchAll();
}

function sql_value(string $sql, array $values = []): mixed
{
    return run_sql($sql, $values)->fetchColumn();
}

// Wrap multiple queries in one transaction; rolls back automatically on error.
function transaction(callable $work): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $work();
        $pdo->commit();
        return $result;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

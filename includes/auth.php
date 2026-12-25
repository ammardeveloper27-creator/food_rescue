<?php // Course Term Project version 16122026
declare(strict_types=1);

require_once __DIR__ . '/common.php';

// Configure and start the PHP session using a private folder under storage/.
function start_session(): void
{
    $directory = dirname(__DIR__) . '/storage/sessions';
    if (!is_dir($directory) && !@mkdir($directory, 0700) && !is_dir($directory)) {
        throw new RuntimeException('FoodRescue Simple could not create its session directory.');
    }
    session_save_path($directory);
    session_name('FoodRescueSimpleSession');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '3600');
    $path = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/api.php'), '/') . '/';
    $secure = !in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['', 'off', '0'], true)
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_set_cookie_params(['path' => $path, 'httponly' => true, 'secure' => $secure, 'samesite' => 'Lax']);
    if (!session_start()) {
        throw new RuntimeException('Could not start a session.');
    }
    if (isset($_SESSION['user_id']) && time() - ($_SESSION['last_seen'] ?? 0) > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

// Look up the logged-in user; clear the session if the account was suspended.
function current_user(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $user = fetch_row("SELECT user_id, full_name, email, contact_number, role FROM Users
        WHERE user_id = ? AND account_status = 'Active'", [(int) $_SESSION['user_id']]);
    if ($user === null) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }
    $_SESSION['last_seen'] = time();
    return $user;
}

// Block unauthenticated requests or users without the required role.
function require_role(?array $user, string ...$roles): array
{
    if ($user === null) {
        reply(['error' => 'Sign in first.'], 401);
    }
    if ($roles && !in_array($user['role'], $roles, true)) {
        reply(['error' => 'Your role cannot do that.'], 403);
    }
    return $user;
}

function account_fields(array $data): array
{
    $name = text_field($data, 'full_name', 'Full name', 2, 100);
    $email = strtolower(input($data, 'email'));
    $phone = input($data, 'contact_number');
    if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new DomainException('Enter a valid email address.');
    }
    if (!preg_match('/\A\+?[0-9(). -]{7,25}\z/', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 7) {
        throw new DomainException('Enter a contact number with at least seven digits.');
    }
    return [$name, $email, $phone];
}

// Hash passwords with PHP's password_hash() after checking length limits.
function password_digest(string $password): string
{
    if (!mb_check_encoding($password, 'UTF-8') || mb_strlen($password, 'UTF-8') < 12
        || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new DomainException('Choose a password of at least 12 characters and at most 72 bytes.');
    }
    return password_hash($password, PASSWORD_DEFAULT);
}

function insert_account(array $fields, string $password, string $role): void
{
    run_sql('INSERT INTO Users (full_name, email, contact_number, password_hash, role) VALUES (?, ?, ?, ?, ?)',
        [...$fields, password_digest($password), $role]);
}

function register_account(array $data): string
{
    $password = input($data, 'password', false);
    if ($password !== input($data, 'confirm_password', false)) {
        throw new DomainException('Passwords do not match.');
    }
    insert_account(account_fields($data), $password, 'Donor');
    return 'Donor account created. You can now sign in.';
}

// Verify email + password hash and regenerate the session ID on login.
function sign_in(array $data): string
{
    $email = strtolower(input($data, 'email'));
    $password = input($data, 'password', false);
    $account = fetch_row('SELECT user_id, password_hash, account_status FROM Users WHERE email = ?', [$email]);
    if (!$account || $account['account_status'] !== 'Active' || strlen($password) > 72 || str_contains($password, "\0")
        || !password_verify($password, $account['password_hash'])) {
        throw new DomainException('Email or password is incorrect, or the account is unavailable.');
    }
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Could not renew the session.');
    }
    $_SESSION = ['user_id' => (int) $account['user_id'], 'last_seen' => time()];
    return 'Signed in.';
}

function sign_out(): string
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600, 'path' => $cookie['path'],
        'secure' => $cookie['secure'], 'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_destroy();
    return 'Signed out.';
}

function save_profile(array $user, array $data): string
{
    run_sql('UPDATE Users SET full_name = ?, email = ?, contact_number = ? WHERE user_id = ?',
        [...account_fields($data), (int) $user['user_id']]);
    return 'Profile saved.';
}

// Admin action: suspend or restore a donor account.
function set_account_status(array $data): string
{
    $status = input($data, 'account_status');
    if (!in_array($status, ['Active', 'Suspended'], true)) {
        throw new DomainException('Choose a valid account status.');
    }
    $result = run_sql("UPDATE Users SET account_status = ?
        WHERE user_id = ? AND role = 'Donor' AND account_status <> ?",
        [$status, id_field($data, 'user_id'), $status]);
    if ($result->rowCount() === 0) {
        throw new DomainException('That account or change is unavailable.');
    }
    return $status === 'Active' ? 'Account restored.' : 'Account suspended.';
}

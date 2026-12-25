<?php // Course Term Project version 16122026
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/records.php';

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

try {
    start_session();
    header('Cache-Control: no-store');
    $action = input($_GET, 'action');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $user = current_user();

    // GET endpoints: session info, public food search, dashboard data, and admin reports.
    if ($method === 'GET') {
        if ($action === 'report') {
            require_role($user, 'Administrator');
            reply(activity_report($_GET));
        }
        $data = match ($action) {
            'session' => ['user' => $user, 'csrf_token' => csrf_token(), 'timezone' => community_zone()->getName(),
                'categories' => fetch_rows('SELECT category_id, category_name FROM Categories ORDER BY category_name')],
            'browse' => browse_records($_GET),
            'dashboard' => dashboard_records(require_role($user), $_GET),
            default => reply(['error' => 'Unknown action.'], 404),
        };
        reply($data);
    }
    if ($method !== 'POST') {
        header('Allow: GET, POST');
        reply(['error' => 'Use GET or POST.'], 405);
    }
    if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 3 * 1024 * 1024) {
        reply(['error' => 'Choose a photo no larger than 3 MB.'], 413);
    }
    // Check CSRF token on every POST request before modifying anything.
    if (!hash_equals(csrf_token(), input($_POST, 'csrf_token', false))) {
        reply(['error' => 'Session check failed. Reload the page and try again.'], 403);
    }
    if ($action === 'set_account') {
        require_role($user, 'Administrator');
        reply(['message' => set_account_status($_POST)]);
    }

    // Each protected action checks the user's role before running business logic.
    $photo = $_FILES['photo'] ?? null;
    $message = match ($action) {
        'register' => $user ? 'You are already signed in.' : register_account($_POST),
        'login' => $user ? 'You are already signed in.' : sign_in($_POST),
        'logout' => sign_out(),
        'save_profile' => save_profile(require_role($user, 'Donor'), $_POST),
        'save_donation' => save_donation((int) require_role($user, 'Donor')['user_id'], $_POST, $photo),
        'collect_donation' => mark_collected((int) require_role($user, 'Donor')['user_id'], id_field($_POST, 'donation_id')),
        'delete_donation', 'cancel_donation' => remove_donation((int) require_role($user, 'Donor')['user_id'],
            id_field($_POST, 'donation_id'), $action === 'delete_donation'),
        default => reply(['error' => 'Unknown action.'], 404),
    };
    reply(['message' => $message]);
} catch (DomainException $error) {
    reply(['error' => $error->getMessage()], 422);
} catch (PDOException $error) {
    $number = (int) ($error->errorInfo[1] ?? 0);
    if ($number === 1062) {
        reply(['error' => 'That email address is already in use.'], 422);
    }
    if (in_array($number, [1205, 1213], true)) {
        reply(['error' => 'Another update was in progress. Try again.'], 409);
    }
    error_log('FoodRescue Simple database error: ' . $error->getCode());
    reply(['error' => 'Database unavailable. Check the separate database configuration.'], 503);
} catch (Throwable $error) {
    error_log('FoodRescue Simple: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
    reply(['error' => 'FoodRescue Simple is unavailable. Check the local setup.'], 503);
}

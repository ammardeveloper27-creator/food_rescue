<?php // Course Term Project version 16122026
declare(strict_types=1);

require_once __DIR__ . '/workflow.php';

function paged_rows(string $columns, string $from, string $order, array $values, int $page): array
{
    $size = 10;
    $total = (int) sql_value("SELECT COUNT(*) $from", $values);
    $pages = max(1, (int) ceil($total / $size));
    $page = min($page, $pages);
    $rows = fetch_rows("SELECT $columns $from ORDER BY $order LIMIT ? OFFSET ?", [...$values, $size, ($page - 1) * $size]);
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function page_number(array $query, string $key): int
{
    return positive_int(input($query, $key)) ?? 1;
}

function like_value(string $text): string
{
    return '%' . strtr(mb_substr($text, 0, 100, 'UTF-8'), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
}

function available_food_from(): string
{
    return "FROM Donation_Statuses d JOIN Categories c ON c.category_id = d.category_id
        JOIN Users u ON u.user_id = d.donor_id WHERE d.cancelled_at IS NULL
        AND d.collected_at IS NULL AND d.deadline > UTC_TIMESTAMP() AND u.account_status = 'Active'";
}

// Public food browser: anyone can search available listings and view donor phone & pickup address.
function browse_records(array $query): array
{
    $from = available_food_from();
    $values = [];
    foreach (['q' => 'd.food_name', 'location' => 'd.pickup_location'] as $filter => $column) {
        $text = input($query, $filter);
        if ($text !== '') {
            $from .= " AND $column LIKE ? ESCAPE '!'";
            $values[] = like_value($text);
        }
    }
    foreach (['category_id' => 'd.category_id = ?', 'minimum' => 'd.quantity >= ?'] as $filter => $condition) {
        $number = positive_int(input($query, $filter));
        if ($number !== null) {
            $from .= " AND $condition";
            $values[] = $number;
        }
    }
    $before = local_date(input($query, 'before'), 'Y-m-d');
    if ($before !== null) {
        $from .= ' AND d.deadline < ?';
        $values[] = utc_date($before->modify('+1 day'));
    }
    $page = paged_rows(
        'd.*, c.category_name, u.full_name AS donor_name, u.contact_number AS donor_phone',
        $from,
        'd.deadline, d.donation_id',
        $values,
        page_number($query, 'page')
    );
    foreach ($page['rows'] as &$food) {
        $food['deadline_label'] = local_label($food['deadline']);
    }
    $page['donations'] = $page['rows'];
    unset($page['rows']);
    return $page;
}

function status_totals(string $column, string $from, array $values): array
{
    $rows = fetch_rows("SELECT $column AS status, COUNT(*) AS total $from GROUP BY $column", $values);
    return array_column($rows, 'total', 'status');
}

// Role-specific workspace data for Donors and Administrators.
function dashboard_records(array $user, array $query): array
{
    $role = $user['role'];
    $id = (int) $user['user_id'];
    $donor = $role === 'Donor';
    $now = (string) sql_value('SELECT UTC_TIMESTAMP()');
    $result = ['donations' => [], 'users' => [], 'stats' => [], 'pagination' => []];
    $donationFrom = 'FROM Donation_Statuses d JOIN Users u ON u.user_id = d.donor_id' . ($donor ? ' WHERE d.donor_id = ?' : '');
    $donationValues = $donor ? [$id] : [];

    $page = paged_rows(
        'd.*, u.full_name AS donor_name, u.contact_number AS donor_phone',
        $donationFrom,
        'd.donation_id DESC',
        $donationValues,
        page_number($query, 'donation_page')
    );
    foreach ($page['rows'] as &$food) {
        $food['deadline_label'] = local_label($food['deadline']);
        $food['can_edit'] = $donor && can_edit($food, $now);
        $food['can_collect'] = $food['can_edit'];
        $food['can_cancel'] = $food['can_edit'];
        $food['can_delete'] = $donor && $food['collected_at'] === null;
        $food['deadline'] = local_label($food['deadline'], 'Y-m-d\TH:i');
    }
    unset($food);
    $result['donations'] = $page['rows'];
    $result['pagination']['donations'] = ['page' => $page['page'], 'pages' => $page['pages']];

    $recentDonations = fetch_rows("SELECT d.donation_id, d.food_name, d.deadline, d.status, d.quantity, d.image_name
        $donationFrom ORDER BY d.donation_id DESC LIMIT 3", $donationValues);
    foreach ($recentDonations as &$food) {
        $food['deadline_label'] = local_label($food['deadline']);
    }
    unset($food);

    $donationStatuses = status_totals('d.status', $donationFrom, $donationValues);
    $result['overview'] = [
        'recent_donations' => $recentDonations,
        'donation_statuses' => $donationStatuses,
    ];
    $result['stats'] = [
        'donations' => array_sum($donationStatuses),
        'available' => (int) ($donationStatuses['Available'] ?? 0),
        'collected' => (int) ($donationStatuses['Collected'] ?? 0),
        'expired' => (int) ($donationStatuses['Expired'] ?? 0),
    ];

    if ($role === 'Administrator') {
        $page = paged_rows('user_id, full_name, email, contact_number, role, account_status', 'FROM Users',
            'user_id DESC', [], page_number($query, 'user_page'));
        $result['users'] = $page['rows'];
        $result['pagination']['users'] = ['page' => $page['page'], 'pages' => $page['pages']];
        $result['stats']['users'] = $page['total'];
    }
    return $result;
}

function activity_report(array $query): array
{
    $monthly = input($query, 'period') === 'monthly';
    $date = local_date(input($query, 'date'), 'Y-m-d') ?? new DateTimeImmutable('today', community_zone());
    $start = $monthly ? $date->modify('first day of this month') : $date;
    $end = $start->modify($monthly ? '+1 month' : '+1 day');
    $range = [utc_date($start), utc_date($end)];
    return [
        'label' => $start->format($monthly ? 'F Y' : 'M j, Y'),
        'donations' => (int) sql_value('SELECT COUNT(*) FROM Donations WHERE created_at >= ? AND created_at < ?', $range),
        'collected' => (int) sql_value('SELECT COUNT(*) FROM Donations WHERE collected_at >= ? AND collected_at < ?', $range),
    ];
}

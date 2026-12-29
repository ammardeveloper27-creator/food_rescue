<?php // Course Term Project version 16122026
declare(strict_types=1);

require_once __DIR__ . '/common.php';
require_once __DIR__ . '/photos.php';

function can_edit(array $food, string $now): bool
{
    return $food['cancelled_at'] === null && $food['collected_at'] === null && $food['deadline'] > $now;
}

// Create a new donation or update an existing active donation owned by the donor.
function save_donation(int $donor, array $data, ?array $file): string
{
    $id = input($data, 'donation_id') === '' ? null : id_field($data, 'donation_id');
    $name = text_field($data, 'food_name', 'Food name', 2, 100);
    $description = text_field($data, 'description', 'Description', 1, 1000);
    $location = text_field($data, 'pickup_location', 'Pickup address', 2, 180);
    $category = id_field($data, 'category_id');
    $quantity = quantity_field($data, 'quantity');
    $deadline = local_date(input($data, 'deadline'), 'Y-m-d\TH:i')
        ?? throw new DomainException('Choose a valid pickup date and time.');
    $date = utc_date($deadline);
    $upload = checked_upload($file);
    $newPhoto = $oldPhoto = null;

    try {
        transaction(function () use ($id, $donor, $name, $description, $location, $category, $quantity, $date, $upload, &$newPhoto, &$oldPhoto): void {
            $food = $id === null ? null : fetch_row('SELECT * FROM Donations WHERE donation_id = ? FOR UPDATE', [$id]);
            if ($id !== null && $food === null) {
                throw new DomainException('Donation not found.');
            }
            $now = (string) sql_value('SELECT UTC_TIMESTAMP()');
            if ($date <= $now) {
                throw new DomainException('The pickup deadline must be in the future.');
            }
            if (!sql_value('SELECT category_id FROM Categories WHERE category_id = ?', [$category])) {
                throw new DomainException('Choose a valid category.');
            }
            if ($food !== null && ((int) $food['donor_id'] !== $donor || !can_edit($food, $now))) {
                throw new DomainException('This donation cannot be edited by your account.');
            }
            $oldPhoto = $food['image_name'] ?? null;
            $newPhoto = $upload ? store_photo($upload) : null;
            $values = [$category, $name, $description, $location, $date, $quantity, $newPhoto ?? $oldPhoto];
            if ($id === null) {
                run_sql('INSERT INTO Donations (category_id, food_name, description, pickup_location, deadline,
                    quantity, image_name, donor_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [...$values, $donor, $now]);
            } else {
                run_sql('UPDATE Donations SET category_id = ?, food_name = ?, description = ?, pickup_location = ?,
                    deadline = ?, quantity = ?, image_name = ? WHERE donation_id = ?',
                    [...$values, $id]);
            }
        });
    } catch (Throwable $error) {
        if ($newPhoto !== null) {
            try {
                if (!sql_value('SELECT donation_id FROM Donations WHERE image_name = ? LIMIT 1', [$newPhoto])) {
                    remove_photo($newPhoto);
                }
            } catch (Throwable) {
                error_log('FoodRescue Simple could not check the new photo after a database failure.');
            }
        }
        throw $error;
    }
    if ($newPhoto !== null) {
        remove_photo($oldPhoto);
    }
    return $id === null ? 'Donation published.' : 'Donation updated.';
}

// Mark an active donation as collected once someone has picked it up.
function mark_collected(int $donor, int $id): string
{
    transaction(function () use ($donor, $id): void {
        $food = fetch_row('SELECT * FROM Donations WHERE donation_id = ? FOR UPDATE', [$id])
            ?? throw new DomainException('Donation not found.');
        $now = (string) sql_value('SELECT UTC_TIMESTAMP()');
        if ((int) $food['donor_id'] !== $donor || !can_edit($food, $now)) {
            throw new DomainException('Only an active donation can be marked as collected.');
        }
        run_sql('UPDATE Donations SET collected_at = ? WHERE donation_id = ?', [$now, $id]);
    });
    return 'Donation marked as collected.';
}

// Cancel a donor's listing or permanently delete one that has not been collected.
function remove_donation(int $donor, int $id, bool $delete): string
{
    $photo = transaction(function () use ($donor, $id, $delete): ?string {
        $food = fetch_row('SELECT * FROM Donations WHERE donation_id = ? FOR UPDATE', [$id])
            ?? throw new DomainException('Donation not found.');
        if ((int) $food['donor_id'] !== $donor) {
            throw new DomainException('This donation belongs to another donor.');
        }
        if ($delete) {
            if ($food['collected_at'] !== null) {
                throw new DomainException('Collected donations are kept for activity reports.');
            }
            run_sql('DELETE FROM Donations WHERE donation_id = ?', [$id]);
            return $food['image_name'];
        }
        $now = (string) sql_value('SELECT UTC_TIMESTAMP()');
        if (!can_edit($food, $now)) {
            throw new DomainException('Only an active donation can be cancelled.');
        }
        run_sql('UPDATE Donations SET cancelled_at = ? WHERE donation_id = ?', [$now, $id]);
        return null;
    });
    remove_photo($photo);
    return $delete ? 'Donation deleted.' : 'Donation cancelled.';
}

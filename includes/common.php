<?php // Course Term Project version 16122026
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

// Safely read a string field from GET or POST input.
function input(array $data, string $key, bool $trim = true): string
{
    $value = $data[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    return $trim ? trim($value) : $value;
}

function text_field(array $data, string $key, string $label, int $min, int $max): string
{
    $text = input($data, $key);
    $length = mb_strlen($text, 'UTF-8');
    if (!mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0") || $length < $min || $length > $max) {
        throw new DomainException("$label must have $min to $max characters.");
    }
    return $text;
}

function positive_int(string $value, int $max = 4294967295): ?int
{
    return preg_match('/\A[1-9][0-9]{0,9}\z/', $value) && (int) $value <= $max ? (int) $value : null;
}

function id_field(array $data, string $key): int
{
    return positive_int(input($data, $key)) ?? throw new DomainException('Choose a valid record.');
}

function quantity_field(array $data, string $key): int
{
    return positive_int(input($data, $key), 100000)
        ?? throw new DomainException('Enter a whole quantity between 1 and 100,000.');
}

// Convert between local display dates and UTC timestamps stored in MariaDB.
function community_zone(): DateTimeZone
{
    return new DateTimeZone(settings()['timezone'] ?? 'UTC');
}

function local_date(string $value, string $format): ?DateTimeImmutable
{
    if ($value === '' || str_contains($value, "\0")) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value, community_zone());
    return $date && $date->format($format) === $value && (int) $date->format('Y') >= 1970
        && (int) $date->format('Y') <= 9998 ? $date : null;
}

function utc_date(DateTimeImmutable $date): string
{
    return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function local_label(?string $value, string $format = 'M j, Y, g:i a'): ?string
{
    return $value === null ? null :
        (new DateTimeImmutable($value, new DateTimeZone('UTC')))->setTimezone(community_zone())->format($format);
}

// Keep canonical text in the database. Escape it once when sending display values to the page.
function escape_output(mixed $value): mixed
{
    if (is_array($value)) {
        return array_map('escape_output', $value);
    }
    return is_string($value) ? htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : $value;
}

function reply(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode(escape_output($data), JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

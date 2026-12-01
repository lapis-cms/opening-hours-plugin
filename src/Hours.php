<?php

declare(strict_types=1);

namespace Lapis\OpeningHours;

use function array_key_exists;
use function array_slice;
use function htmlspecialchars;
use function is_array;
use function Tempest\Intl\translate;

use const ENT_QUOTES;
use const ENT_SUBSTITUTE;

/**
 * The block's value: a list of rows, e.g.
 *   [['days' => 'Monday–Friday', 'open' => '08:00', 'close' => '16:00'], ['days' => 'Saturday', 'closed' => true]]
 *
 * @phpstan-import-type Row from HoursRow
 */
final class Hours
{
    /** The most rows a block keeps: a week has seven days, this leaves room for split shifts. */
    private const int MAX_ROWS = 14;

    /**
     * Runs after the fields' own cleaning (the times are "HH:MM" or null by
     * then): keeps the well-formed rows, at most 14.
     *
     * @return ?list<Row>
     */
    public static function sanitize(mixed $value): ?array
    {
        $rows = [];

        /** @var mixed $row */
        foreach (array_slice(is_array($value) ? $value : [], offset: 0, length: self::MAX_ROWS) as $row) {
            $clean = is_array($row) ? HoursRow::from($row) : null;

            if (null !== $clean) {
                $rows[] = $clean;
            }
        }

        return [] === $rows ? null : $rows;
    }

    /**
     * The table of the hours (the value was cleaned by sanitize() when it was saved).
     *
     * @param array<string, mixed> $_attributes the block's attributes in the template (unused)
     */
    public static function render(mixed $value, array $_attributes): string
    {
        $html = '<table class="opening-hours" aria-label="' . self::e(translate('opening_hours.title')) . '"><tbody>';

        foreach (self::sanitize($value) ?? [] as $row) {
            $hours = array_key_exists('closed', $row) ? self::e(translate('opening_hours.closed')) : self::e($row['open'] ?? '') . '–' . self::e($row['close'] ?? '');
            $html .= '<tr><th scope="row">' . self::e($row['days']) . '</th><td>' . $hours . '</td></tr>';
        }

        return "{$html}</tbody></table>";
    }

    /** Text escaped for HTML. */
    private static function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8');
    }
}

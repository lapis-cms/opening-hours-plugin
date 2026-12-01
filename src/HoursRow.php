<?php

declare(strict_types=1);

namespace Lapis\OpeningHours;

use function is_string;
use function mb_substr;
use function strip_tags;
use function trim;

/**
 * One row of the hours, as the fields saved it.
 *
 * @phpstan-type Row array{days: string, closed: true}|array{days: string, open: string, close: string}
 */
final class HoursRow
{
    /**
     * The row, or null when it has no days, or neither "closed" nor both times.
     *
     * @param array<array-key, mixed> $row
     *
     * @return ?Row
     */
    public static function from(array $row): ?array
    {
        $days = trim(mb_substr(strip_tags(self::text($row['days'] ?? null)), start: 0, length: 60));
        $open = self::text($row['open'] ?? null);
        $close = self::text($row['close'] ?? null);

        if ('' === $days) {
            return null;
        }

        if (true === ($row['closed'] ?? false)) {
            return ['days' => $days, 'closed' => true];
        }

        return '' === $open || '' === $close ? null : ['days' => $days, 'open' => $open, 'close' => $close];
    }

    /** A value of the row as text ('' for anything else). */
    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}

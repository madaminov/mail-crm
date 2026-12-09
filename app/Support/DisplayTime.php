<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Перевод дат из часового пояса отображения (config app.display_timezone)
 * в UTC, в котором время хранится в базе.
 */
class DisplayTime
{
    public static function timezone(): string
    {
        return (string) config('app.display_timezone', 'UTC');
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::timezone());
    }

    /**
     * Начало дня (Y-m-d) по местному времени, в UTC.
     */
    public static function startOfDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $date, self::timezone())->startOfDay()->utc();
    }

    /**
     * Конец дня (Y-m-d) по местному времени, в UTC.
     */
    public static function endOfDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $date, self::timezone())->endOfDay()->utc();
    }

    /**
     * Начало сегодняшнего дня по местному времени, в UTC.
     */
    public static function startOfToday(): CarbonImmutable
    {
        return self::now()->startOfDay()->utc();
    }

    /**
     * Начало периода «последние N дней, включая сегодня» по местному времени, в UTC.
     */
    public static function startOfLastDays(int $days): CarbonImmutable
    {
        return self::now()->startOfDay()->subDays($days - 1)->utc();
    }
}

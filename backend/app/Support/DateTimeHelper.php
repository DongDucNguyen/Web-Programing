<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

final class DateTimeHelper
{
    public static function appTimezone(): string
    {
        return (string) config('app.timezone', 'UTC');
    }

    public static function now(?string $timezone = null): CarbonImmutable
    {
        return CarbonImmutable::now($timezone ?? self::appTimezone());
    }

    public static function parse(
        DateTimeInterface|string|int|null $value,
        ?string $inputTimezone = null,
        ?string $outputTimezone = null,
    ): ?CarbonImmutable {
        if ($value === null || $value === '') {
            return null;
        }

        $targetTimezone = $outputTimezone ?? self::appTimezone();
        $sourceTimezone = $inputTimezone ?? self::appTimezone();

        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->setTimezone($targetTimezone);
        }

        if (is_int($value) || ctype_digit((string) $value)) {
            return CarbonImmutable::createFromTimestamp((int) $value, $sourceTimezone)
                ->setTimezone($targetTimezone);
        }

        return CarbonImmutable::parse($value, $sourceTimezone)->setTimezone($targetTimezone);
    }

    public static function toAppTimezone(
        DateTimeInterface|string|int|null $value,
        ?string $inputTimezone = null,
    ): ?CarbonImmutable {
        return self::parse($value, $inputTimezone, self::appTimezone());
    }

    public static function toTimezone(
        DateTimeInterface|string|int|null $value,
        string $timezone,
        ?string $inputTimezone = null,
    ): ?CarbonImmutable {
        return self::parse($value, $inputTimezone, $timezone);
    }

    public static function toIsoString(
        DateTimeInterface|string|int|null $value,
        ?string $inputTimezone = null,
        ?string $outputTimezone = null,
    ): ?string {
        return self::parse($value, $inputTimezone, $outputTimezone)?->toIso8601String();
    }
}

<?php

use App\Support\Input\InputNormalizer;
use App\Support\Timezone\TimezoneContext;

if (!function_exists('prepareInput')) {
    /**
     * Normalize a single input value with the project input pipeline.
     *
     * @param  array<string, mixed>  $config
     */
    function prepareInput(mixed $value, array $config = []): mixed
    {
        return InputNormalizer::prepare(value: $value, config: $config);
    }
}

if (!function_exists('nowUtc')) {
    /**
     * Current UTC datetime string.
     */
    function nowUtc(): string
    {
        return currentDateTime();
    }
}

if (!function_exists('localToUtc')) {
    /**
     * Convert a user-local calendar datetime to UTC.
     */
    function localToUtc(string|null $value): string|null
    {
        if (blank($value)) {
            return null;
        }

        $converted = dateConvert(
            date: $value,
            from: app(TimezoneContext::class)->get(),
            to: 'UTC',
            fallback: '',
        );

        return $converted === '' ? null : $converted;
    }
}

if (!function_exists('nowLocal')) {
    /**
     * Current user-local calendar datetime string.
     */
    function nowLocal(string $format = STANDARD_DATE_TIME_FORMAT): string
    {
        return utcToLocal(value: nowUtc(), format: $format) ?? '';
    }
}

if (!function_exists('utcToLocal')) {
    /**
     * Convert a UTC datetime string to the user timezone/calendar.
     */
    function utcToLocal(string|null $value, string $format = STANDARD_DATE_TIME_FORMAT): string|null
    {
        if (blank($value)) {
            return null;
        }

        $converted = dateConvert(
            date: $value,
            format: $format,
            from: 'UTC',
            to: app(TimezoneContext::class)->get(),
            fallback: '',
        );

        return $converted === '' ? null : $converted;
    }
}

if (!function_exists('utcAddDays')) {
    /**
     * Add days to a UTC datetime string.
     */
    function utcAddDays(string|null $value, int $days): string|null
    {
        if (blank($value)) {
            return null;
        }

        return gmdate(
            format: STANDARD_DATE_TIME_FORMAT,
            timestamp: strtotime($value . ' UTC') + ($days * 86400),
        );
    }
}

if (!function_exists('localDayStartUtc')) {
    /**
     * UTC start of a user-local calendar day.
     */
    function localDayStartUtc(string $date): string|null
    {
        return localToUtc($date . ' 00:00:00');
    }
}

if (!function_exists('localDayEndUtc')) {
    /**
     * UTC end of a user-local calendar day.
     */
    function localDayEndUtc(string $date): string|null
    {
        return localToUtc($date . ' 23:59:59');
    }
}

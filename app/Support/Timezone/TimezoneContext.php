<?php

namespace App\Support\Timezone;

use Fooino\Core\Facades\Date;
use InvalidArgumentException;

/**
 * Request-scoped timezone supplied by the browser, never persisted to MySQL.
 */
final class TimezoneContext
{
    private string|null $timezone = null;

    /**
     * Set the validated timezone for the current request.
     */
    public function set(string $timezone): void
    {
        if (!Date::validateTimezone(timezone: $timezone)) {
            throw new InvalidArgumentException(message: sprintf('The timezone [%s] is not valid.', $timezone));
        }

        $this->timezone = $timezone;
    }

    /**
     * Return the browser timezone, or UTC when no valid header was supplied.
     */
    public function get(): string
    {
        return $this->timezone ?? 'UTC';
    }
}

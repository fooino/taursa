<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Economic calendar driver
    |--------------------------------------------------------------------------
    |
    | forexfactory is a free weekly JSON feed and is the local driver.
    |
    */

    'driver' => env('ECONOMIC_CALENDAR_DRIVER', 'forexfactory'),

    'sync_ttl_minutes' => (int) env('ECONOMIC_CALENDAR_SYNC_MINUTES', 30),

    'drivers' => [
        'forexfactory' => [
            'url' => env(
                'ECONOMIC_CALENDAR_FF_URL',
                'https://nfs.faireconomy.media/ff_calendar_thisweek.json',
            ),
        ],
    ],
];

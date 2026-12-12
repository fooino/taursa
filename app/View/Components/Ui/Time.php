<?php

namespace App\View\Components\Ui;

use App\Support\Timezone\TimezoneContext;
use Carbon\CarbonImmutable;
use Fooino\Core\Facades\Date;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use DateTimeInterface;

final class Time extends Component
{
    public function __construct(public readonly DateTimeInterface|null $value = null) {}

    public function render(): View
    {
        if ($this->value === null) {

            return view(
                view: 'components.ui.time',
                data: [
                    'iso'   => null,
                    'label' => null,
                    'utc'   => null,
                ]
            );
        }

        $utc = CarbonImmutable::createFromInterface($this->value)->utc();
        $timezone = app(TimezoneContext::class)->get();

        return view(
            view: 'components.ui.time',
            data: [
                'iso'   => $utc->toIso8601String(),
                'label' => Date::convert(
                    date: $utc->format(STANDARD_DATE_TIME_FORMAT),
                    format: STANDARD_DATE_TIME_FORMAT,
                    from: 'UTC',
                    to: $timezone,
                    fallback: '—',
                ),
                'utc' => $utc->format(STANDARD_DATE_TIME_FORMAT) . ' UTC',
            ]
        );
    }
}

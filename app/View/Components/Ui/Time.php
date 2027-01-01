<?php

namespace App\View\Components\Ui;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class Time extends Component
{
    public function __construct(
        public readonly string|null $value = null,
        public readonly string $format = STANDARD_DATE_TIME_FORMAT
    ) {}

    public function render(): View
    {
        return view(
            view: 'components.ui.time',
            data: [
                'label' => utcToLocal(value: $this->value, format: $this->format) ?? '—',
                'utc'   => $this->value ?? '',
            ]
        );
    }
}

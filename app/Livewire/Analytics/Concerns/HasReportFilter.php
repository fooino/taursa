<?php

namespace App\Livewire\Analytics\Concerns;

use App\Domain\Data\ReportFilter;

trait HasReportFilter
{
    public int $accountId;

    public int|null $symbolId = null;

    public int|null $tagId = null;

    public string|null $fromUtc = null;

    public string|null $toUtc = null;

    public string $timezone = 'UTC';

    public int $baselineDays = 30;

    protected function filter(): ReportFilter
    {
        return new ReportFilter(
            accountId: $this->accountId,
            symbolId: $this->symbolId,
            tagId: $this->tagId,
            fromUtc: $this->fromUtc,
            toUtc: $this->toUtc,
            timezone: $this->timezone,
        );
    }
}

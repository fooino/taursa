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

    public int|null $baselineDays = null;

    protected function filter(): ReportFilter
    {
        return new ReportFilter(
            accountId: $this->accountId,
            symbolId: $this->symbolId,
            tagId: $this->tagId,
            fromUtc: $this->fromUtc,
            toUtc: $this->toUtc,
        );
    }
}

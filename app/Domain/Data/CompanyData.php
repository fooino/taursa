<?php

namespace App\Domain\Data;

final readonly class CompanyData
{
    public function __construct(
        public string $name,
        public string $uniqueName,
    ) {}
}

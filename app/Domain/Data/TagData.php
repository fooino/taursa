<?php

namespace App\Domain\Data;

final readonly class TagData
{
    public function __construct(
        public string $name,
    ) {}
}

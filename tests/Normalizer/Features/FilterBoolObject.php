<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Normalizer\Features;

class FilterBoolObject
{
    public function __construct(
        public ?bool $value,
    ) {
    }
}

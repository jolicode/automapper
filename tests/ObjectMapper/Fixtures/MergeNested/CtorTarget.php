<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested;

class CtorTarget
{
    public string $zipCode;

    public function __construct(
        public string $name,
        public string $city = 'default',
    ) {
    }
}

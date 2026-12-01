<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ReverseMap;

class Source
{
    public function __construct(
        public string $name,
        public string $description,
    ) {
    }
}

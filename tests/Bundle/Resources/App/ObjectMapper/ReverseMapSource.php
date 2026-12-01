<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\ObjectMapper;

class ReverseMapSource
{
    public function __construct(
        public string $name,
        public string $description,
    ) {
    }
}

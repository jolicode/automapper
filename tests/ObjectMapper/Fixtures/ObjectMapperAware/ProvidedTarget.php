<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware;

class ProvidedTarget
{
    public function __construct(
        public string $mapper,
        public string $name = '',
    ) {
    }
}

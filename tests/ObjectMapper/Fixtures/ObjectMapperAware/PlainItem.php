<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware;

class PlainItem
{
    public function __construct(
        public string $name,
    ) {
    }
}

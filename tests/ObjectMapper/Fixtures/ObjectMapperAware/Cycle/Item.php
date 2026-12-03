<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\Cycle;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(target: ItemTarget::class)]
class Item
{
    public function __construct(
        public Root $parent,
        public string $name,
    ) {
    }
}

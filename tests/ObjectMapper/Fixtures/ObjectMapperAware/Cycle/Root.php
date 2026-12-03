<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\Cycle;

use Symfony\Component\ObjectMapper\Attribute\Map;
use Symfony\Component\ObjectMapper\Transform\MapCollection;

#[Map(target: RootTarget::class)]
class Root
{
    /** @var Item[] */
    #[Map(transform: new MapCollection())]
    public array $items = [];
}

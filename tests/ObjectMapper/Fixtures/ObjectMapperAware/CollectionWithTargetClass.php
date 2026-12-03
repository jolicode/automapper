<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware;

use Symfony\Component\ObjectMapper\Attribute\Map;
use Symfony\Component\ObjectMapper\Transform\MapCollection;

class CollectionWithTargetClass
{
    /** @var PlainItem[] */
    #[Map(transform: new MapCollection(targetClass: PlainItemTarget::class))]
    public array $items = [];
}

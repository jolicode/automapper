<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ClassTransformValue;

use Symfony\Component\ObjectMapper\Attribute\Map;
use Symfony\Component\ObjectMapper\Transform\MapCollection;

#[Map(target: CollectionTarget::class)]
class CollectionSource
{
    public ChildSource $child;

    /** @var ChildSource[] */
    #[Map(transform: new MapCollection())]
    public array $children = [];
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ClassTransformValue;

class CollectionTarget
{
    public ChildTarget $child;

    /** @var ChildTarget[] */
    public array $children;
}

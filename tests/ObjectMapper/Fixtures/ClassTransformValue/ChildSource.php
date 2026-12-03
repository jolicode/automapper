<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ClassTransformValue;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(target: ChildTarget::class, transform: ValueTypeTransform::class)]
class ChildSource
{
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ReverseMap;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(source: Source::class, transform: TransformedTargetTransform::class)]
class TransformedTarget
{
    public string $name;
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MergeRepeatedMap;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(target: Profile::class)]
class Identity
{
    public string $name;
}

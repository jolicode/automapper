<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(target: CtorTarget::class)]
class CtorSource
{
    public string $name;
    public CtorAddress $address;
}

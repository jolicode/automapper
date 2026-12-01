<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(target: UserTarget::class)]
class AddressSource
{
    public string $city;
}

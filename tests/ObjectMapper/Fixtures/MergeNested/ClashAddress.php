<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(target: ClashTarget::class)]
class ClashAddress
{
    public string $city;
    public string $zipCode;
}

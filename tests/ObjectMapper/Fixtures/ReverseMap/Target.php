<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ReverseMap;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(source: Source::class)]
class Target
{
    public string $name;

    #[Map(source: 'description')]
    public string $summary;
}

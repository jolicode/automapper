<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\ObjectMapper;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(source: ReverseMapSource::class)]
class ReverseMapTarget
{
    public string $name;

    #[Map(source: 'description')]
    public string $summary;
}

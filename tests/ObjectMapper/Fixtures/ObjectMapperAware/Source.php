<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware;

use Symfony\Component\ObjectMapper\Attribute\Map;
use Symfony\Component\ObjectMapper\Transform\MapCollection;

#[Map(target: Target::class)]
class Source
{
    #[Map(transform: new AwareTransform())]
    public string $inline = '';

    #[Map(transform: AwareTransform::class)]
    public string $service = '';

    /** @var Item[] */
    #[Map(transform: new MapCollection())]
    public array $items = [];
}

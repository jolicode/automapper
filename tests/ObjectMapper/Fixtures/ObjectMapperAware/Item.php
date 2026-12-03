<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(target: ItemTarget::class)]
class Item
{
    #[Map(transform: new AwareTransform())]
    public string $mapper = '';
}

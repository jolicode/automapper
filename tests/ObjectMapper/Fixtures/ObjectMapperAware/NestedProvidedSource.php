<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(target: NestedProvidedTarget::class)]
class NestedProvidedSource
{
    public ProvidedSource $provided;
}

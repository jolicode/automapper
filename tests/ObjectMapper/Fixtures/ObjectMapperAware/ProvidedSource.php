<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(target: ProvidedTarget::class, transform: AwareClassTransform::class)]
class ProvidedSource
{
    public string $name = 'foo';
}

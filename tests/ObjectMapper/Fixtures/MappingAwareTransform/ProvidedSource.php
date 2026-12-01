<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(target: ProvidedTarget::class, transform: MappingAwareClassTransform::class)]
class ProvidedSource
{
}

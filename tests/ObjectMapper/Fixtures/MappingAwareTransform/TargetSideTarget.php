<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform;

use Symfony\Component\ObjectMapper\Attribute\Map;

class TargetSideTarget
{
    #[Map(source: 'fromTarget', transform: MappingAwareTransform::class)]
    public string $declaredOnTarget;
}

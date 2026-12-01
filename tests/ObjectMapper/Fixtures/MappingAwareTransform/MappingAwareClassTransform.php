<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform;

use Symfony\Component\ObjectMapper\Attribute\Map;
use Symfony\Component\ObjectMapper\MappingAwareTransformCallableInterface;

/**
 * @implements MappingAwareTransformCallableInterface<object, object>
 */
class MappingAwareClassTransform implements MappingAwareTransformCallableInterface
{
    public function __invoke(mixed $value, object $source, ?object $target, ?Map $mapping = null): mixed
    {
        return new ProvidedTarget($mapping?->target ?? 'null');
    }
}

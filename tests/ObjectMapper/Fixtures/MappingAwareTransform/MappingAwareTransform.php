<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform;

use Symfony\Component\ObjectMapper\Attribute\Map;
use Symfony\Component\ObjectMapper\MappingAwareTransformCallableInterface;

/**
 * @implements MappingAwareTransformCallableInterface<object, object>
 */
class MappingAwareTransform implements MappingAwareTransformCallableInterface
{
    public function __invoke(mixed $value, object $source, ?object $target, ?Map $mapping = null): mixed
    {
        return \sprintf('%s %s->%s on %s', $value, $mapping?->source ?? 'null', $mapping?->target ?? 'null', get_debug_type($target));
    }
}

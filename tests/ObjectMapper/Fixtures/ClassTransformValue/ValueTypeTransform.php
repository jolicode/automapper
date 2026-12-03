<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ClassTransformValue;

use Symfony\Component\ObjectMapper\TransformCallableInterface;

/**
 * @implements TransformCallableInterface<object, ChildTarget>
 */
class ValueTypeTransform implements TransformCallableInterface
{
    public function __invoke(mixed $value, object $source, ?object $target): mixed
    {
        return new ChildTarget(get_debug_type($value), get_debug_type($source), get_debug_type($target));
    }
}

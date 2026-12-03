<?php

declare(strict_types=1);

namespace AutoMapper\ObjectMapper;

use AutoMapper\MapperContext;
use Symfony\Component\ObjectMapper\ObjectMapperAwareInterface;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

/**
 * Calls a transform of a Symfony ObjectMapper #[Map] attribute like the Symfony ObjectMapper does.
 *
 * @internal
 */
final class TransformCaller
{
    /**
     * @param callable(mixed $value, object $source, ?object $target): mixed $transform
     * @param array<string, mixed>                                           $context
     */
    public static function call(callable $transform, mixed $value, object $source, ?object $target, array $context): mixed
    {
        $objectMapper = $context[MapperContext::OBJECT_MAPPER] ?? null;

        if ($transform instanceof ObjectMapperAwareInterface && $objectMapper instanceof ObjectMapperInterface) {
            // the transform continues the current mapping, with its already mapped objects
            if ($objectMapper instanceof ObjectMapper) {
                $objectMapper = $objectMapper->withParentContext($context);
            }

            $transform = $transform->withObjectMapper($objectMapper);
        }

        return $transform($value, $source, $target);
    }
}

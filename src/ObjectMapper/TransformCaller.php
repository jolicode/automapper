<?php

declare(strict_types=1);

namespace AutoMapper\ObjectMapper;

use AutoMapper\MapperContext;
use Symfony\Component\ObjectMapper\Attribute\Map;
use Symfony\Component\ObjectMapper\MappingAwareTransformCallableInterface;
use Symfony\Component\ObjectMapper\Metadata\Mapping;
use Symfony\Component\ObjectMapper\ObjectMapperAwareInterface;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

/**
 * Calls a transform of a Symfony ObjectMapper #[Map] attribute like the Symfony ObjectMapper does.
 *
 * @internal
 */
final class TransformCaller
{
    /** @var \WeakMap<Map, array<string, Mapping>>|null */
    private static ?\WeakMap $propertyMappings = null;

    /**
     * @param callable(mixed $value, object $source, ?object $target): mixed $transform
     * @param Map|null                                                       $mapping        the #[Map] attribute being applied
     * @param array<string, mixed>                                           $context
     * @param string|null                                                    $sourceProperty the source property, when a property is mapped
     * @param string|null                                                    $targetProperty the target property, when a property is mapped
     */
    public static function call(callable $transform, ?Map $mapping, mixed $value, object $source, ?object $target, array $context, ?string $sourceProperty = null, ?string $targetProperty = null): mixed
    {
        $objectMapper = $context[MapperContext::OBJECT_MAPPER] ?? null;

        if ($transform instanceof ObjectMapperAwareInterface && $objectMapper instanceof ObjectMapperInterface) {
            // the transform continues the current mapping, with its already mapped objects
            if ($objectMapper instanceof ObjectMapper) {
                $objectMapper = $objectMapper->withParentContext($context);
            }

            $transform = $transform->withObjectMapper($objectMapper);
        }

        // symfony/object-mapper >= 8.2 passes the mapping being applied, the interface does not exist before
        if ($transform instanceof MappingAwareTransformCallableInterface) {
            if (null !== $mapping && null !== $sourceProperty && null !== $targetProperty) {
                $mapping = self::getPropertyMapping($mapping, $sourceProperty, $targetProperty);
            }

            return $transform($value, $source, $target, $mapping);
        }

        return $transform($value, $source, $target);
    }

    /**
     * Transformers receive a mapping naming the mapped properties, wherever #[Map] is declared.
     */
    private static function getPropertyMapping(Map $mapping, string $sourceProperty, string $targetProperty): Map
    {
        if ($sourceProperty === $mapping->source && $targetProperty === $mapping->target) {
            return $mapping;
        }

        self::$propertyMappings ??= new \WeakMap();
        $mappings = self::$propertyMappings[$mapping] ?? [];
        $key = $sourceProperty . '.' . $targetProperty;

        if (!isset($mappings[$key])) {
            $mappings[$key] = new Mapping($targetProperty, $sourceProperty, $mapping->if, $mapping->transform);
            self::$propertyMappings[$mapping] = $mappings;
        }

        return $mappings[$key];
    }
}

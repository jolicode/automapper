<?php

declare(strict_types=1);

namespace AutoMapper\ObjectMapper;

/**
 * Keeps the values of some properties while an object is merged into a target.
 *
 * Symfony merges a nested object into the target before calling the target constructor, so the values given to the
 * constructor win over the merged ones: the AutoMapper calls the constructor first, then restores these values.
 *
 * @internal
 */
final class PreservedProperties
{
    /** @var array<class-string, array<string, \ReflectionProperty>> */
    private static array $reflectionProperties = [];

    /**
     * @param list<string> $properties
     *
     * @return array<string, mixed> the initialized properties and their values
     */
    public static function snapshot(object $object, array $properties): array
    {
        $values = [];

        foreach ($properties as $property) {
            $reflectionProperty = self::getReflectionProperty($object, $property);

            if ($reflectionProperty->isInitialized($object)) {
                $values[$property] = $reflectionProperty->getValue($object);
            }
        }

        return $values;
    }

    /**
     * @template T of object
     *
     * @param T                    $object
     * @param array<string, mixed> $values
     *
     * @return T
     */
    public static function restore(object $object, array $values): object
    {
        foreach ($values as $property => $value) {
            $reflectionProperty = self::getReflectionProperty($object, $property);

            if (!$reflectionProperty->isInitialized($object) || $reflectionProperty->getValue($object) !== $value) {
                $reflectionProperty->setValue($object, $value);
            }
        }

        return $object;
    }

    private static function getReflectionProperty(object $object, string $property): \ReflectionProperty
    {
        return self::$reflectionProperties[$object::class][$property] ??= new \ReflectionProperty($object, $property);
    }
}

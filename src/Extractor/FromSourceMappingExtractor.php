<?php

declare(strict_types=1);

namespace AutoMapper\Extractor;

use AutoMapper\Metadata\SourcePropertyMetadata;
use AutoMapper\Metadata\TargetPropertyMetadata;
use Symfony\Component\TypeInfo\Type;

/**
 * Mapping extracted only from source, useful when not having metadata on the target for dynamic data like array, \stdClass, ...
 *
 * Can use a NameConverter to use specific properties name in the target
 *
 * @author Joel Wurtz <jwurtz@jolicode.com>
 *
 * @internal
 */
final class FromSourceMappingExtractor extends MappingExtractor
{
    /**
     * @param class-string $source
     * @param 'array'      $target
     */
    public function getTypes(string $source, SourcePropertyMetadata $sourceProperty, string $target, TargetPropertyMetadata $targetProperty, bool $extractTypesFromGetter): array
    {
        $sourceType = $this->sourceTypeExtractor->getType($source, $sourceProperty->property) ?? Type::mixed();
        $targetType = $this->transformSourceType($target, $sourceType);

        return [$sourceType, $targetType ?? Type::mixed()];
    }

    private function transformSourceType(string $target, ?Type $type = null): ?Type
    {
        if (null === $type) {
            return null;
        }

        if ($type instanceof Type\NullableType) {
            $wrappedType = $this->transformSourceType($target, $type->getWrappedType());

            if (null === $wrappedType) {
                return null;
            }

            return new Type\NullableType($wrappedType);
        }

        if ($type instanceof Type\UnionType) {
            $types = [];

            foreach ($type->getTypes() as $subType) {
                $transformedType = $this->transformSourceType($target, $subType);

                if ($transformedType) {
                    $types[] = $transformedType;
                }
            }

            if (\count($types) === 1) {
                return $types[0];
            }

            if (\count($types) === 0) {
                return null;
            }

            return new Type\UnionType(...$types);
        }

        if ($type instanceof Type\IntersectionType) {
            $types = [];

            foreach ($type->getTypes() as $subType) {
                $transformedType = $this->transformSourceType($target, $subType);

                if ($transformedType) {
                    $types[] = $transformedType;
                }
            }

            if (\count($types) === 1) {
                return $types[0];
            }

            if (\count($types) === 0) {
                return null;
            }

            return new Type\IntersectionType(...$types);
        }

        // An object shape is written to an array, or to a \stdClass, given the target
        if ($type instanceof Type\ObjectShapeType) {
            $transformedShape = [];
            foreach ($type->getShape() as $key => $field) {
                $transformedShape[$key] = [
                    'type' => $this->transformSourceType($target, $field['type']) ?? Type::mixed(),
                    'optional' => $field['optional'] ?? false,
                ];
            }

            if (\in_array($target, ['array', 'json'], true)) {
                return Type::arrayShape($transformedShape);
            }

            return new Type\ObjectShapeType($transformedShape);
        }

        if ($type instanceof Type\CollectionType) {
            $keyType = $this->transformSourceType($target, $type->getCollectionKeyType());
            $valueType = $this->transformSourceType($target, $type->getCollectionValueType());

            return Type::array($valueType, $keyType, $type->isList());
        }

        // maybe check for collection ?
        if ($type instanceof Type\ObjectType && \Generator::class === $type->getClassName()) {
            return Type::array();
        }

        // Transform datetime to string
        if ($type instanceof Type\ObjectType && (\DateTimeInterface::class === $type->getClassName() || is_subclass_of($type->getClassName(), \DateTimeInterface::class))) {
            return Type::string();
        }

        // Transform date interval and timezone to string, like the Symfony normalizers
        if ($type instanceof Type\ObjectType && (is_a($type->getClassName(), \DateInterval::class, true) || is_a($type->getClassName(), \DateTimeZone::class, true))) {
            return Type::string();
        }

        // Transform objects to array or \stdClass given the target
        if ($type instanceof Type\ObjectType && \stdClass::class !== $type->getClassName()) {
            return \in_array($target, ['array', 'json'], true) ? Type::arrayShape([]) : Type::object(\stdClass::class);
        }

        return $type;
    }
}

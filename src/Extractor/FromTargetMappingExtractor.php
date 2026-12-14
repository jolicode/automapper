<?php

declare(strict_types=1);

namespace AutoMapper\Extractor;

use AutoMapper\Metadata\SourcePropertyMetadata;
use AutoMapper\Metadata\TargetPropertyMetadata;
use Symfony\Component\TypeInfo\Type;

/**
 * Mapping extracted only from target, useful when not having metadata on the source for dynamic data like array, \stdClass, ...
 *
 * Can use a NameConverter to use specific properties name in the source
 *
 * @author Joel Wurtz <jwurtz@jolicode.com>
 *
 * @internal
 */
final class FromTargetMappingExtractor extends MappingExtractor
{
    /**
     * @param 'array'|class-string $source
     * @param class-string         $target
     */
    public function getTypes(string $source, SourcePropertyMetadata $sourceProperty, string $target, TargetPropertyMetadata $targetProperty, bool $extractTypesFromGetter): array
    {
        $targetType = $this->targetTypeExtractor->getType($target, $targetProperty->property) ?? Type::mixed();
        $sourceType = self::transformTargetType($source, $targetType);

        return [$sourceType ?? Type::mixed(), $targetType];
    }

    /**
     * Guess the type of a value read from an untyped source (array, \stdClass, ...) to write the given target type.
     */
    public static function transformTargetType(string $source, ?Type $type = null): ?Type
    {
        if (null === $type) {
            return null;
        }

        if ($type instanceof Type\NullableType) {
            $wrappedType = self::transformTargetType($source, $type->getWrappedType());

            if (null === $wrappedType) {
                return null;
            }

            return new Type\NullableType($wrappedType);
        }

        if ($type instanceof Type\UnionType) {
            $types = [];

            foreach ($type->getTypes() as $subType) {
                $transformedType = self::transformTargetType($source, $subType);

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
                $transformedType = self::transformTargetType($source, $subType);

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

        if ($type instanceof Type\ArrayShapeType) {
            $transformedShape = [];
            foreach ($type->getShape() as $key => $field) {
                $transformedType = self::transformTargetType($source, $field['type']);
                $transformedShape[$key] = [
                    'type' => $transformedType ?? Type::mixed(),
                    'optional' => $field['optional'],
                ];
            }

            return new Type\ArrayShapeType(
                $transformedShape,
                $type->getExtraKeyType(),
                $type->getExtraValueType(),
            );
        }

        // An object shape is read from an array, or from an object, given the source
        if ($type instanceof Type\ObjectShapeType) {
            $transformedShape = [];
            foreach ($type->getShape() as $key => $field) {
                $transformedShape[$key] = [
                    'type' => self::transformTargetType($source, $field['type']) ?? Type::mixed(),
                    'optional' => $field['optional'] ?? false,
                ];
            }

            if ($source === 'array' || $source === 'json') {
                return Type::arrayShape($transformedShape);
            }

            return new Type\ObjectShapeType($transformedShape);
        }

        if ($type instanceof Type\CollectionType) {
            $keyType = self::transformTargetType($source, $type->getCollectionKeyType());
            $valueType = self::transformTargetType($source, $type->getCollectionValueType());

            return Type::array($valueType, $keyType, $type->isList());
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
            // `json` behaves like `array` here: the nested value is another decoded document, and
            // the nested mapper keeps `json` as its source (see ObjectTransformerFactory).
            if ($source === 'array' || $source === 'json') {
                return Type::arrayShape([]);
            }

            if ($source === \stdClass::class) {
                return Type::object(\stdClass::class);
            }

            // Any other source here is a LazyMap-like class (see MapperMetadata::isSourceArrayLike):
            // keep the same source type on nested objects so on-demand access propagates recursively.
            /** @var class-string $source */
            return Type::object($source);
        }

        return $type;
    }
}

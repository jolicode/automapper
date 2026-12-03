<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Extractor\FromTargetMappingExtractor;
use AutoMapper\Metadata\MapperMetadata;
use AutoMapper\Metadata\SourcePropertyMetadata;
use AutoMapper\Metadata\TargetPropertyMetadata;
use Symfony\Component\PropertyInfo\PropertyTypeExtractorInterface;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\TypeIdentifier;

/**
 * Create a transformer to handle array shape types (array{key: type, ...}) and object shape types (object{key: type, ...}).
 *
 * Applies per-key sub-transformers instead of a uniform loop.
 *
 * @internal
 */
final class ArrayShapeTransformerFactory implements TransformerFactoryInterface, PrioritizedTransformerFactoryInterface, ChainTransformerFactoryAwareInterface
{
    use ChainTransformerFactoryAwareTrait;

    public function __construct(
        private readonly ?PropertyTypeExtractorInterface $sourceTypeExtractor = null,
    ) {
    }

    public function getTransformer(SourcePropertyMetadata $source, TargetPropertyMetadata $target, MapperMetadata $mapperMetadata): ?TransformerInterface
    {
        $sourceType = $source->type;
        $targetType = $target->type;

        if (null === $sourceType || null === $targetType) {
            return null;
        }

        if (!$targetType instanceof Type\ArrayShapeType && !$targetType instanceof Type\ObjectShapeType) {
            return null;
        }

        if ([] === $targetType->getShape()) {
            return null;
        }

        $targetIsObject = $targetType instanceof Type\ObjectShapeType;

        // A shape is read key by key from an array
        if ($sourceType instanceof Type\ArrayShapeType || $this->isArray($sourceType)) {
            $fieldTransformers = $this->createFieldTransformers($source, $target, $mapperMetadata, $this->getShapeFieldType(...));

            return null === $fieldTransformers ? null : new ArrayShapeTransformer($fieldTransformers, ArrayShapeTransformer::SOURCE_ARRAY, targetIsObject: $targetIsObject);
        }

        // Or from the public properties of an object
        if ($sourceType instanceof Type\ObjectShapeType || $sourceType->isIdentifiedBy(TypeIdentifier::OBJECT)) {
            $fieldTransformers = $this->createFieldTransformers($source, $target, $mapperMetadata, $this->getObjectFieldType(...));

            return null === $fieldTransformers ? null : new ArrayShapeTransformer($fieldTransformers, ArrayShapeTransformer::SOURCE_OBJECT, targetIsObject: $targetIsObject);
        }

        // When the source is not known, it is checked at runtime
        $arrayFieldTransformers = $this->createFieldTransformers($source, $target, $mapperMetadata, fn (Type $sourceType, string|int $key, Type $fieldTargetType) => $this->getUntypedFieldType('array', $fieldTargetType));
        $objectFieldTransformers = $this->createFieldTransformers($source, $target, $mapperMetadata, fn (Type $sourceType, string|int $key, Type $fieldTargetType) => $this->getUntypedFieldType(\stdClass::class, $fieldTargetType));

        if (null === $arrayFieldTransformers || null === $objectFieldTransformers) {
            return null;
        }

        return new ArrayShapeTransformer($arrayFieldTransformers, ArrayShapeTransformer::SOURCE_MIXED, $objectFieldTransformers, $targetIsObject);
    }

    /**
     * @param callable(Type, string|int, Type, MapperMetadata): Type $getFieldSourceType
     *
     * @return array<string|int, array{transformer: TransformerInterface, optional: bool}>|null
     */
    private function createFieldTransformers(SourcePropertyMetadata $source, TargetPropertyMetadata $target, MapperMetadata $mapperMetadata, callable $getFieldSourceType): ?array
    {
        \assert(null !== $source->type);
        \assert($target->type instanceof Type\ArrayShapeType || $target->type instanceof Type\ObjectShapeType);

        $fieldTransformers = [];

        foreach ($target->type->getShape() as $key => $field) {
            $fieldTargetType = $field['type'];
            $fieldSourceType = $getFieldSourceType($source->type, $key, $fieldTargetType, $mapperMetadata);

            $fieldTransformer = $this->chainTransformerFactory->getTransformer($source->withType($fieldSourceType), $target->withType($fieldTargetType), $mapperMetadata);

            if (null === $fieldTransformer) {
                return null;
            }

            $fieldTransformers[$key] = [
                'transformer' => $fieldTransformer,
                'optional' => $field['optional'] ?? false,
            ];
        }

        return $fieldTransformers;
    }

    private function getShapeFieldType(Type $sourceType, string|int $key, Type $fieldTargetType, MapperMetadata $mapperMetadata): Type
    {
        $sourceShape = $sourceType instanceof Type\ArrayShapeType || $sourceType instanceof Type\ObjectShapeType ? $sourceType->getShape() : [];

        if (isset($mapperMetadata->source) && $mapperMetadata->isSourceArrayLike()) {
            [$fieldSourceType] = $this->overrideSourceCollectionType($sourceShape[$key]['type'] ?? Type::mixed(), $fieldTargetType);

            return $fieldSourceType;
        }

        if (isset($sourceShape[$key])) {
            return $sourceShape[$key]['type'];
        }

        // A plain array without shape
        if (!$sourceType instanceof Type\ArrayShapeType && !$sourceType instanceof Type\ObjectShapeType) {
            return $this->getUntypedFieldType('array', $fieldTargetType);
        }

        return $fieldTargetType;
    }

    private function getObjectFieldType(Type $sourceType, string|int $key, Type $fieldTargetType, MapperMetadata $mapperMetadata): Type
    {
        if ($sourceType instanceof Type\ObjectShapeType) {
            return $this->getShapeFieldType($sourceType, $key, $fieldTargetType, $mapperMetadata);
        }

        // Read the type of the property from the source class
        if ($sourceType instanceof Type\ObjectType && \stdClass::class !== $sourceType->getClassName() && null !== $this->sourceTypeExtractor) {
            return $this->sourceTypeExtractor->getType($sourceType->getClassName(), (string) $key) ?? Type::mixed();
        }

        return $this->getUntypedFieldType(\stdClass::class, $fieldTargetType);
    }

    /**
     * @param 'array'|class-string $source
     */
    private function getUntypedFieldType(string $source, Type $fieldTargetType): Type
    {
        [$fieldSourceType] = $this->overrideSourceCollectionType(FromTargetMappingExtractor::transformTargetType($source, $fieldTargetType) ?? Type::mixed(), $fieldTargetType);

        return $fieldSourceType;
    }

    private function isArray(Type $type): bool
    {
        return $type->isIdentifiedBy(TypeIdentifier::ARRAY) && !$type->isIdentifiedBy(TypeIdentifier::OBJECT, TypeIdentifier::MIXED);
    }

    /**
     * @return array{Type, bool} Overridden source type and whether to wrap with NullableTransformer
     */
    private function overrideSourceCollectionType(Type $sourceCollectionType, Type $targetCollectionType): array
    {
        if ($sourceCollectionType instanceof Type\NullableType) {
            $isNullable = true;
            $unwrappedSource = $sourceCollectionType->getWrappedType();
        } else {
            $isNullable = false;
            $unwrappedSource = $sourceCollectionType;
        }
        $unwrappedTarget = $targetCollectionType instanceof Type\NullableType ? $targetCollectionType->getWrappedType() : $targetCollectionType;

        if ($unwrappedSource instanceof Type\BuiltinType
            && $unwrappedTarget instanceof Type\BuiltinType
            && $unwrappedSource->getTypeIdentifier() === $unwrappedTarget->getTypeIdentifier()
            && $unwrappedSource->getTypeIdentifier() !== TypeIdentifier::MIXED) {
            return [Type::mixed(), $isNullable];
        }

        return [$sourceCollectionType, false];
    }

    public function getPriority(): int
    {
        return 5;
    }
}

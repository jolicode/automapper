<?php

declare(strict_types=1);

namespace AutoMapper\JsonStreamer;

use AutoMapper\Metadata\MapperMetadata;
use AutoMapper\Metadata\SourcePropertyMetadata;
use AutoMapper\Metadata\TargetPropertyMetadata;
use AutoMapper\Transformer\PropertyTransformer\PropertyTransformerComputeInterface;
use Symfony\Component\JsonStreamer\Transformer\ValueObjectTransformerInterface;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\ObjectType;

/**
 * Streams the nested properties holding a value object through its Symfony value object
 * transformer, as the Symfony JsonStreamer does, instead of mapping the value object as a regular
 * object.
 *
 * Only used for the `json` side of the mappers: the other mappings keep the AutoMapper behavior.
 *
 * @internal
 */
final readonly class ValueObjectPropertyTransformer implements PropertyTransformerComputeInterface
{
    public function __construct(
        /** @var ValueObjectTransformerInterface<object, int|float|string|bool|null> */
        private ValueObjectTransformerInterface $transformer,
        /** @var class-string */
        private string $valueObjectClassName,
    ) {
    }

    public function supports(SourcePropertyMetadata $source, TargetPropertyMetadata $target, MapperMetadata $mapperMetadata): bool
    {
        if ($mapperMetadata->isJsonTarget()) {
            return $this->isValueObject($source->type);
        }

        if ($mapperMetadata->isJsonSource()) {
            return $this->isValueObject($target->type);
        }

        return false;
    }

    /**
     * Whether the mapper writes the JSON (true) or reads it (false).
     */
    public function compute(SourcePropertyMetadata $source, TargetPropertyMetadata $target, MapperMetadata $mapperMetadata): bool
    {
        return $mapperMetadata->isJsonTarget();
    }

    public function transform(mixed $value, object|array $source, array $context, mixed $computed = null): mixed
    {
        // Writing: only the value object is transformed, the other members of a union are written as is.
        if (true === $computed) {
            return $value instanceof $this->valueObjectClassName ? $this->transformer->transform($value, $context) : $value;
        }

        // Reading: like Symfony, a value having the stream type of the value object is reverse
        // transformed, the other ones are left to the other members of a union.
        if (\is_scalar($value) && $this->transformer::getStreamValueType()->accepts($value)) {
            return $this->transformer->reverseTransform($value, $context);
        }

        return $value;
    }

    private function isValueObject(?Type $type): bool
    {
        return $type?->isSatisfiedBy(
            fn (Type $type): bool => $type instanceof ObjectType && is_a($type->getClassName(), $this->valueObjectClassName, true),
        ) ?? false;
    }
}

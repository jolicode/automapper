<?php

declare(strict_types=1);

namespace AutoMapper\JsonStreamer;

use AutoMapper\Metadata\MapperMetadata;
use AutoMapper\Metadata\SourcePropertyMetadata;
use AutoMapper\Metadata\TargetPropertyMetadata;
use AutoMapper\Transformer\PropertyTransformer\PropertyTransformerSupportInterface;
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
final readonly class ValueObjectPropertyTransformer implements PropertyTransformerSupportInterface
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

    public function transform(mixed $value, object|array $source, array $context): mixed
    {
        if ($value instanceof $this->valueObjectClassName) {
            return $this->transformer->transform($value, $context);
        }

        if (\is_scalar($value)) {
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

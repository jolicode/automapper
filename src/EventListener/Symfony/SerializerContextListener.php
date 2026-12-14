<?php

declare(strict_types=1);

namespace AutoMapper\EventListener\Symfony;

use AutoMapper\Event\PropertyMetadataEvent;
use AutoMapper\Normalizer\AutoMapperNormalizer;
use Symfony\Component\Serializer\Mapping\AttributeMetadataInterface;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactoryInterface;

/**
 * Reads the contexts of the Serializer `#[Context]` attribute of a property.
 *
 * When mapping to an array the normalization context of the source property is used, when mapping from an array the
 * denormalization context of the target property is used, and between two objects only the context common to both
 * directions of the source and target properties is used.
 *
 * @internal
 */
final readonly class SerializerContextListener
{
    public function __construct(
        private ClassMetadataFactoryInterface $classMetadataFactory,
    ) {
    }

    public function __invoke(PropertyMetadataEvent $event): void
    {
        $sourceArrayLike = $event->mapperMetadata->isSourceArrayLike();
        $targetArrayLike = $event->mapperMetadata->isTargetArrayLike();

        if ($sourceArrayLike && $targetArrayLike) {
            return;
        }

        if ($targetArrayLike) {
            $contexts = $this->getAttributeMetadata($event->mapperMetadata->source, $event->source->property)?->getNormalizationContexts() ?? [];
        } elseif ($sourceArrayLike) {
            $contexts = $this->getAttributeMetadata($event->mapperMetadata->target, $event->target->property)?->getDenormalizationContexts() ?? [];
        } else {
            $sourceContexts = $this->getCommonContexts($this->getAttributeMetadata($event->mapperMetadata->source, $event->source->property));
            $targetContexts = $this->getCommonContexts($this->getAttributeMetadata($event->mapperMetadata->target, $event->target->property));
            $contexts = $sourceContexts;

            foreach ($targetContexts as $group => $context) {
                $contexts[$group] = array_merge($contexts[$group] ?? [], $context);
            }
        }

        /** @var array<string, array<string, mixed>> $contexts */
        $propertyContexts = [];

        foreach ($contexts as $group => $context) {
            // the options that cannot be written in the generated code, like objects, are left out
            $context = array_filter(AutoMapperNormalizer::translateSerializerContextKeys($context), self::isExportable(...));

            if ([] !== $context) {
                $propertyContexts[(string) $group] = $context;
            }
        }

        if ([] !== $propertyContexts) {
            $event->context = $propertyContexts;
        }
    }

    private function getAttributeMetadata(string $class, string $property): ?AttributeMetadataInterface
    {
        if (!class_exists($class) && !interface_exists($class)) {
            return null;
        }

        return $this->classMetadataFactory->getMetadataFor($class)->getAttributesMetadata()[$property] ?? null;
    }

    /**
     * The Serializer metadata only knows the contexts of each direction: the common context is the one being the same
     * in both directions.
     *
     * @return array<string, array<string, mixed>>
     */
    private function getCommonContexts(?AttributeMetadataInterface $attributeMetadata): array
    {
        if (null === $attributeMetadata) {
            return [];
        }

        $denormalizationContexts = $attributeMetadata->getDenormalizationContexts();
        /** @var array<string, array<string, mixed>> $normalizationContexts */
        $normalizationContexts = $attributeMetadata->getNormalizationContexts();
        $contexts = [];

        foreach ($normalizationContexts as $group => $context) {
            if (($denormalizationContexts[$group] ?? null) === $context) {
                $contexts[(string) $group] = $context;
            }
        }

        return $contexts;
    }

    /**
     * Whether the value can be written in the generated code.
     */
    private static function isExportable(mixed $value): bool
    {
        if (\is_array($value)) {
            foreach ($value as $item) {
                if (!self::isExportable($item)) {
                    return false;
                }
            }

            return true;
        }

        return null === $value || \is_scalar($value) || $value instanceof \UnitEnum;
    }
}

<?php

declare(strict_types=1);

namespace AutoMapper\EventListener\ObjectMapper;

use AutoMapper\AttributeReference\Reference;
use AutoMapper\Event\GenerateMapperEvent;
use AutoMapper\Event\PropertyMetadataEvent;
use AutoMapper\Event\SourcePropertyMetadata;
use AutoMapper\Event\TargetPropertyMetadata;
use AutoMapper\Extractor\DiscardWriteMutator;
use AutoMapper\Metadata\Provider;
use AutoMapper\Transformer\MergeIntoPropertyTransformer;
use AutoMapper\Transformer\MergeIntoTargetTransformer;
use Symfony\Component\ObjectMapper\Attribute\Map;
use Symfony\Component\ObjectMapper\Condition\TargetClass;

final readonly class MapSourceListener extends MapListener
{
    public function __invoke(GenerateMapperEvent $event): void
    {
        // only handle class to class mapping
        if (!$event->mapperMetadata->sourceReflectionClass) {
            return;
        }

        $mapAttribute = null;
        $mapAttributeReference = null;
        $hasAnyMapAttribute = false;

        foreach ($event->mapperMetadata->sourceReflectionClass->getAttributes(Map::class) as $mapAttributeIndex => $sourceAttribute) {
            /** @var Map $attribute */
            $attribute = $sourceAttribute->newInstance();
            $hasAnyMapAttribute = true;

            if (!$attribute->target || $attribute->target === $event->mapperMetadata->target || is_subclass_of($event->mapperMetadata->target, $attribute->target)) {
                $mapAttribute = $attribute;
                $mapAttributeReference = new Reference(Map::class, $mapAttributeIndex, $event->mapperMetadata->sourceReflectionClass->getName());
                break;
            }
        }

        // it means that there is at least one Map attribute but none match the current mapping
        if (!$mapAttribute && $hasAnyMapAttribute) {
            return;
        }

        // get all properties
        $properties = [];
        $mappedTargetProperties = [];

        foreach ($event->mapperMetadata->sourceReflectionClass->getProperties() as $property) {
            foreach ($property->getAttributes(Map::class) as $index => $propertyAttribute) {
                /** @var Map $attribute */
                $attribute = $propertyAttribute->newInstance();
                $reference = new Reference(Map::class, $index, $event->mapperMetadata->sourceReflectionClass->getName(), propertyName: $property->getName());
                $propertyMetadata = new PropertyMetadataEvent(
                    /*
                     * public ?string $if = null,// @TODO
                     */
                    $event->mapperMetadata,
                    new SourcePropertyMetadata($property->getName()),
                    new TargetPropertyMetadata($attribute->target ?? $property->getName()),
                    transformer: $this->getTransformerFromMapAttribute($event->mapperMetadata->sourceReflectionClass->getName(), $attribute, $reference, true),
                    isFromObjectMapper: true,
                );

                if (false === $attribute->if) {
                    // symfony/object-mapper never maps a property with `if: false`
                    $propertyMetadata->ignored = true;
                    $propertyMetadata->ignoreReason = 'Property is ignored by Map Attribute if condition';
                } elseif ($attribute->if instanceof TargetClass) {
                    $reflectionObject = new \ReflectionClass($attribute->if);

                    if ($reflectionObject->hasProperty('className')) {
                        /** @var string $targetClassName */
                        $targetClassName = $reflectionObject->getProperty('className')->getRawValue($attribute->if);

                        if (
                            $targetClassName !== null
                            && $event->mapperMetadata->target !== $targetClassName
                            && !is_subclass_of($event->mapperMetadata->target, $targetClassName)
                        ) {
                            continue;
                        }
                    }

                    if ($reflectionObject->hasProperty('targets')) {
                        /** @var string[] $targets */
                        $targets = $reflectionObject->getProperty('targets')->getRawValue($attribute->if);
                        $anyTrue = false;

                        foreach ($targets as $targetClassName) {
                            if ($event->mapperMetadata->target === $targetClassName
                                || is_subclass_of($event->mapperMetadata->target, $targetClassName)
                            ) {
                                $anyTrue = true;
                                break;
                            }
                        }

                        if (!$anyTrue) {
                            continue;
                        }
                    }
                } elseif ($attribute->if && \is_callable($attribute->if, false)) {
                    // symfony/object-mapper callables have their own calling convention, keep the
                    // attribute reference so the generated code can replicate it
                    $propertyMetadata->if = $reference;
                } elseif (\is_string($attribute->if)) {
                    $propertyMetadata->if = $attribute->if;
                }

                $targetProperty = $propertyMetadata->target->property;

                if (null === $propertyMetadata->transformer && !$propertyMetadata->ignored && isset($mappedTargetProperties[$targetProperty])) {
                    // like symfony/object-mapper, merge the objects that several #[Map] attributes map to the same property
                    $propertyMetadata->transformer = $this->getMergeIntoPropertyTransformer($event, $property, $targetProperty);
                }

                if (!$propertyMetadata->ignored) {
                    $mappedTargetProperties[$targetProperty] = true;
                }

                $properties[] = $propertyMetadata;
            }
        }

        if ($hasAnyMapAttribute || \count($properties) > 0) {
            $properties = [...$properties, ...$this->getMergedProperties($event)];
        }

        $event->properties = [...$event->properties, ...$properties];

        if ($mapAttribute?->transform) {
            $callableName = null;

            if (\is_callable($mapAttribute->transform, false, $callableName)) {
                $event->provider = new Provider(Provider::TYPE_CALLABLE, $callableName, true, $mapAttributeReference, true);
            }

            if (\is_string($mapAttribute->transform) && $this->serviceLocator->has($mapAttribute->transform)) {
                $event->provider = new Provider(Provider::TYPE_SERVICE_CALLABLE, $mapAttribute->transform, true, $mapAttributeReference, true);
            }
        }

        // Stop propagation if any Map attribute is found
        if ($hasAnyMapAttribute || \count($properties) > 0 || $mapAttribute) {
            $event->stopPropagation();
        }
    }

    /**
     * Like symfony/object-mapper, a property holding an object mapped to the same target class is merged into the target
     * when it has no #[Map] attribute and the target has no property with the same name.
     *
     * @return list<PropertyMetadataEvent>
     */
    private function getMergedProperties(GenerateMapperEvent $event): array
    {
        $sourceReflectionClass = $event->mapperMetadata->sourceReflectionClass;
        $targetReflectionClass = $event->mapperMetadata->targetReflectionClass;

        if (null === $sourceReflectionClass || null === $targetReflectionClass) {
            return [];
        }

        $properties = [];
        $preservedProperties = [];

        // the values given to the constructor of the target win over the merged ones
        foreach ($targetReflectionClass->getConstructor()?->getParameters() ?? [] as $parameter) {
            if ($targetReflectionClass->hasProperty($parameter->getName()) && !$targetReflectionClass->getProperty($parameter->getName())->isStatic()) {
                $preservedProperties[] = $parameter->getName();
            }
        }

        foreach ($sourceReflectionClass->getProperties() as $property) {
            if ($property->isStatic() || $property->getAttributes(Map::class) || $targetReflectionClass->hasProperty($property->getName())) {
                continue;
            }

            $nestedClass = $this->getClassName($property);

            // a self-referencing relation maps to the same target by definition, merging it would overwrite the target
            if (null === $nestedClass || is_a($nestedClass, $sourceReflectionClass->getName(), true)) {
                continue;
            }

            foreach ((new \ReflectionClass($nestedClass))->getAttributes(Map::class) as $nestedAttribute) {
                /** @var Map $attribute */
                $attribute = $nestedAttribute->newInstance();

                if (\is_string($attribute->target) && is_a($targetReflectionClass->getName(), $attribute->target, true)) {
                    $properties[] = new PropertyMetadataEvent(
                        $event->mapperMetadata,
                        new SourcePropertyMetadata($property->getName()),
                        new TargetPropertyMetadata($property->getName(), writeMutator: new DiscardWriteMutator()),
                        transformer: new MergeIntoTargetTransformer($nestedClass, $targetReflectionClass->getName(), $preservedProperties),
                        isFromObjectMapper: true,
                    );

                    break;
                }
            }
        }

        return $properties;
    }

    private function getMergeIntoPropertyTransformer(GenerateMapperEvent $event, \ReflectionProperty $property, string $targetProperty): ?MergeIntoPropertyTransformer
    {
        $nestedClass = $this->getClassName($property);

        if (null === $nestedClass) {
            return null;
        }

        $targetPropertyClass = null;

        if ($event->mapperMetadata->targetReflectionClass?->hasProperty($targetProperty)) {
            $targetPropertyClass = $this->getClassName($event->mapperMetadata->targetReflectionClass->getProperty($targetProperty));
        }

        $mergeTarget = null;

        foreach ((new \ReflectionClass($nestedClass))->getAttributes(Map::class) as $nestedAttribute) {
            /** @var Map $attribute */
            $attribute = $nestedAttribute->newInstance();

            if (!\is_string($attribute->target) || !class_exists($attribute->target) || ($targetPropertyClass && !is_a($attribute->target, $targetPropertyClass, true))) {
                continue;
            }

            // the mapping to use is resolved at runtime when several of them match
            if (null !== $mergeTarget || $attribute->transform || null !== $attribute->if) {
                return null;
            }

            $mergeTarget = $attribute->target;
        }

        // readonly properties cannot be written after the constructor ran, so an object with readonly properties is replaced instead
        if (null === $mergeTarget || array_any((new \ReflectionClass($mergeTarget))->getProperties(), static fn (\ReflectionProperty $p): bool => $p->isReadOnly())) {
            return null;
        }

        return new MergeIntoPropertyTransformer($nestedClass, $mergeTarget);
    }

    /**
     * @return class-string|null
     */
    private function getClassName(\ReflectionProperty $property): ?string
    {
        $type = $property->getType();

        if (!$type instanceof \ReflectionNamedType || $type->isBuiltin() || !class_exists($type->getName())) {
            return null;
        }

        return $type->getName();
    }
}

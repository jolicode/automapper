<?php

declare(strict_types=1);

namespace AutoMapper\EventListener\Symfony;

use AutoMapper\Event\PropertyMetadataEvent;
use AutoMapper\Exception\LogicException;
use Symfony\Component\PropertyAccess\PropertyPath;
use Symfony\Component\PropertyInfo\PropertyListExtractorInterface;
use Symfony\Component\PropertyInfo\PropertyReadInfo;
use Symfony\Component\PropertyInfo\PropertyReadInfoExtractorInterface;
use Symfony\Component\Serializer\Mapping\AttributeMetadataInterface;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactoryInterface;

/**
 * Handles the serialized paths, and the serialized names and paths bound to some groups, of the Serializer mapping.
 *
 * The serialized name not bound to any group is already handled by the metadata aware name converter. A serialized path
 * is mapped as a nested property of the array (`[address][city]` is mapped to `address.city`).
 *
 * As the Serializer, the name or path used depends on the groups of the context, in this order:
 *  - the first serialized path bound to one of these groups, in declaration order;
 *  - the serialized path not bound to any group, which wins over any serialized name;
 *  - the first serialized name bound to one of these groups, in declaration order;
 *  - the serialized name not bound to any group, or the name given by the name converter.
 *
 * Each of them is mapped as a variant of the property, with conditions on the context groups making only one of them
 * apply. A serialized name and a serialized path bound to the same group are rejected, as the Serializer does.
 *
 * Serialized paths and names bound to groups are not applied when reading or writing JSON streams.
 *
 * @internal
 */
final readonly class SerializedNameListener
{
    public function __construct(
        private ClassMetadataFactoryInterface $classMetadataFactory,
        private (PropertyListExtractorInterface&PropertyReadInfoExtractorInterface)|null $propertyExtractor = null,
    ) {
    }

    public function __invoke(PropertyMetadataEvent $event): void
    {
        if (!$event->isFromDefaultExtractor || $event->ignored) {
            return;
        }

        $mapperMetadata = $event->mapperMetadata;

        // JSON streams are read and written key by key, nested paths cannot be applied there
        if ($mapperMetadata->isJsonSource() || $mapperMetadata->isJsonTarget()) {
            return;
        }

        if ($mapperMetadata->isSourceArrayLike() && !$mapperMetadata->isTargetArrayLike()) {
            $class = $mapperMetadata->target;
            $property = $event->target->property;
            $arraySide = 'source';
        } elseif ($mapperMetadata->isTargetArrayLike() && !$mapperMetadata->isSourceArrayLike()) {
            $class = $mapperMetadata->source;
            $property = $event->source->property;
            $arraySide = 'target';
        } else {
            return;
        }

        if (!class_exists($class) || !$this->classMetadataFactory->hasMetadataFor($class)) {
            return;
        }

        $attributesMetadata = $this->classMetadataFactory->getMetadataFor($class)->getAttributesMetadata();
        $attributeMetadata = $attributesMetadata[$property] ?? null;
        $defaultName = null;

        // a property named like its accessor (`$isActive` read by `isActive()`) is extracted with the accessor name
        // (`active`), the serialized name or path of the property must still apply
        if ('target' === $arraySide && null !== $accessorNamedProperty = $this->getAccessorNamedProperty($class, $property)) {
            $accessorNamedPropertyMetadata = $attributesMetadata[$accessorNamedProperty] ?? null;

            if (null !== $accessorNamedPropertyMetadata && ([] !== $this->getSerializedPaths($accessorNamedPropertyMetadata) || null !== $accessorNamedPropertyMetadata->getSerializedName() || [] !== $this->getSerializedNames($accessorNamedPropertyMetadata))) {
                $property = $accessorNamedProperty;
                $attributeMetadata = $accessorNamedPropertyMetadata;
                // not handled by the name converter, which only knows the accessor name
                $defaultName = $attributeMetadata->getSerializedName();
            }
        }

        if (null === $attributeMetadata) {
            return;
        }

        $paths = $this->getSerializedPaths($attributeMetadata);
        $names = $this->getSerializedNames($attributeMetadata);

        if ($conflictingGroups = array_intersect_key($names, $paths)) {
            throw new LogicException(\sprintf('Found SerializedName and SerializedPath attributes on property "%s" of class "%s" for the groups "%s".', $property, $class, implode('", "', array_keys($conflictingGroups))));
        }

        if (isset($paths['*'])) {
            $event->{$arraySide}->property = $this->toPropertyName($paths['*']);
        } elseif (null !== $defaultName) {
            $event->{$arraySide}->property = $defaultName;
        }

        /**
         * The names or paths bound to some groups, in the order they are selected.
         *
         * @var list<array{0: string, 1: string}> $entries
         */
        $entries = [];

        foreach ($paths as $group => $path) {
            if ('*' !== $group) {
                $entries[] = [(string) $group, $this->toPropertyName($path)];
            }
        }

        // a serialized path not bound to any group always wins over the serialized names
        if (!isset($paths['*'])) {
            foreach ($names as $group => $name) {
                if ('*' !== $group) {
                    $entries[] = [(string) $group, $name];
                }
            }
        }

        if ([] === $entries) {
            return;
        }

        /**
         * Consecutive groups sharing the same name or path are mapped by the same variant.
         *
         * @var list<array{groups: list<string>, name: string}> $variants
         */
        $variants = [];

        foreach ($entries as [$group, $name]) {
            $last = array_key_last($variants);

            if (null !== $last && $variants[$last]['name'] === $name) {
                $variants[$last]['groups'][] = $group;

                continue;
            }

            $variants[] = ['groups' => [$group], 'name' => $name];
        }

        $previousGroups = [];

        foreach ($variants as ['groups' => $groups, 'name' => $name]) {
            $variant = $event->createVariant();
            $variant->{$arraySide}->property = $name;
            $variant->requiredGroups = $groups;
            $variant->excludedGroups = [] === $previousGroups ? null : $previousGroups;

            $event->variants[] = $variant;
            $previousGroups = array_values(array_unique([...$previousGroups, ...$groups]));
        }

        // the default name or path only applies when no variant does
        $event->excludedGroups = array_values(array_unique([...$event->excludedGroups ?? [], ...$previousGroups]));
    }

    /**
     * The property read by the accessor of the given property, when it is named like this accessor and not mapped on
     * its own.
     *
     * @param class-string $class
     */
    private function getAccessorNamedProperty(string $class, string $property): ?string
    {
        if (null === $this->propertyExtractor || property_exists($class, $property)) {
            return null;
        }

        $readInfo = $this->propertyExtractor->getReadInfo($class, $property);

        if (null === $readInfo || PropertyReadInfo::TYPE_METHOD !== $readInfo->getType()) {
            return null;
        }

        $accessorNamedProperty = $readInfo->getName();

        if (!property_exists($class, $accessorNamedProperty) || \in_array($accessorNamedProperty, $this->propertyExtractor->getProperties($class) ?? [], true)) {
            return null;
        }

        return $accessorNamedProperty;
    }

    /**
     * @return array<string, PropertyPath>
     */
    private function getSerializedPaths(AttributeMetadataInterface $attributeMetadata): array
    {
        // Symfony 8.2+, declared with a @method annotation on the interface
        if (method_exists($attributeMetadata, 'getSerializedPaths')) { // @phpstan-ignore function.alreadyNarrowedType
            /** @var array<string, PropertyPath> */
            return $attributeMetadata->getSerializedPaths();
        }

        $path = $attributeMetadata->getSerializedPath();

        return null === $path ? [] : ['*' => $path];
    }

    /**
     * @return array<string, string>
     */
    private function getSerializedNames(AttributeMetadataInterface $attributeMetadata): array
    {
        // Symfony 8.2+, declared with a @method annotation on the interface; before, only the name not bound to any group
        // exists, which is handled by the name converter
        if (method_exists($attributeMetadata, 'getSerializedNames')) { // @phpstan-ignore function.alreadyNarrowedType
            /** @var array<string, string> */
            return $attributeMetadata->getSerializedNames();
        }

        return [];
    }

    private function toPropertyName(PropertyPath $path): string
    {
        return implode('.', $path->getElements());
    }
}

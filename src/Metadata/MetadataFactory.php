<?php

declare(strict_types=1);

namespace AutoMapper\Metadata;

use AutoMapper\Configuration;
use AutoMapper\Event\GenerateMapperEvent;
use AutoMapper\Event\PropertyMetadataEvent;
use AutoMapper\Event\SourcePropertyMetadata as SourcePropertyMetadataEvent;
use AutoMapper\Event\TargetPropertyMetadata as TargetPropertyMetadataEvent;
use AutoMapper\EventListener\Doctrine\DoctrineIdentifierListener;
use AutoMapper\EventListener\Doctrine\DoctrineProviderListener;
use AutoMapper\EventListener\MapFromListener;
use AutoMapper\EventListener\MapperListener;
use AutoMapper\EventListener\MapProviderListener;
use AutoMapper\EventListener\MapToContextListener;
use AutoMapper\EventListener\MapToListener;
use AutoMapper\EventListener\ObjectMapper\MapSourceListener;
use AutoMapper\EventListener\ObjectMapper\MapTargetListener;
use AutoMapper\EventListener\Symfony\ClassDiscriminatorListener;
use AutoMapper\EventListener\Symfony\NameConverterListener;
use AutoMapper\EventListener\Symfony\SerializedNameListener;
use AutoMapper\EventListener\Symfony\SerializerGroupListener;
use AutoMapper\EventListener\Symfony\SerializerIgnoreListener;
use AutoMapper\EventListener\Symfony\SerializerMaxDepthListener;
use AutoMapper\Extractor\ConstructorWriteMutator;
use AutoMapper\Extractor\FromSourceMappingExtractor;
use AutoMapper\Extractor\FromTargetMappingExtractor;
use AutoMapper\Extractor\SourceTargetMappingExtractor;
use AutoMapper\Generator\Shared\ClassDiscriminatorResolver;
use AutoMapper\Transformer\AllowNullValueTransformerInterface;
use AutoMapper\Transformer\ArrayShapeTransformerFactory;
use AutoMapper\Transformer\ArrayTransformerFactory;
use AutoMapper\Transformer\BuiltinTransformerFactory;
use AutoMapper\Transformer\ChainTransformerFactory;
use AutoMapper\Transformer\CopyTransformerFactory;
use AutoMapper\Transformer\DateIntervalTransformerFactory;
use AutoMapper\Transformer\DateTimeTransformerFactory;
use AutoMapper\Transformer\DependentTransformerInterface;
use AutoMapper\Transformer\DoctrineCollectionTransformerFactory;
use AutoMapper\Transformer\EnumTransformerFactory;
use AutoMapper\Transformer\MergeIntoTargetTransformer;
use AutoMapper\Transformer\MixedTransformerFactory;
use AutoMapper\Transformer\MultipleTransformerFactory;
use AutoMapper\Transformer\NullableTargetTransformerFactory;
use AutoMapper\Transformer\NullableTransformerFactory;
use AutoMapper\Transformer\NumberTransformerFactory;
use AutoMapper\Transformer\ObjectTransformerFactory;
use AutoMapper\Transformer\PropertyTransformer\PropertyTransformerFactory;
use AutoMapper\Transformer\PropertyTransformer\PropertyTransformerSupportInterface;
use AutoMapper\Transformer\SymfonyUidTransformerFactory;
use AutoMapper\Transformer\TransformerFactoryInterface;
use AutoMapper\Transformer\UniqueTypeTransformerFactory;
use AutoMapper\Transformer\VoidTransformer;
use Doctrine\Persistence\ObjectManager;
use Psr\Container\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\PropertyInfo\Extractor\PhpStanExtractor;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\PropertyInfo\PropertyInfoExtractor;
use Symfony\Component\Serializer\Mapping\ClassDiscriminatorFromClassMetadata;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactoryInterface;
use Symfony\Component\Serializer\NameConverter\MetadataAwareNameConverter;
use Symfony\Component\Serializer\NameConverter\NameConverterInterface;
use Symfony\Component\Uid\AbstractUid;

/**
 * @internal
 */
final class MetadataFactory
{
    /** @var array<string, array<string, GeneratorMetadata>> */
    private array $generatorMetadata = [];

    public function __construct(
        private readonly Configuration $configuration,
        private readonly SourceTargetMappingExtractor $sourceTargetPropertiesMappingExtractor,
        private readonly FromSourceMappingExtractor $fromSourcePropertiesMappingExtractor,
        private readonly FromTargetMappingExtractor $fromTargetPropertiesMappingExtractor,
        private readonly TransformerFactoryInterface $transformerFactory,
        private readonly EventDispatcherInterface $eventDispatcher,
        public readonly MetadataRegistry $metadataRegistry,
        private readonly ClassDiscriminatorResolver $classDiscriminatorResolver,
    ) {
    }

    /**
     * @param class-string<object>|'array'|'json' $source
     * @param class-string<object>|'array'|'json' $target
     *
     * @internal
     */
    public function getGeneratorMetadata(string $source, string $target): GeneratorMetadata
    {
        if (!isset($this->generatorMetadata[$source][$target])) {
            $metadata = $this->createGeneratorMetadata($this->metadataRegistry->get($source, $target));
            $this->generatorMetadata[$source][$target] = $metadata;

            // Add dependencies from transformer to the mapper
            foreach ($metadata->propertiesMetadata as $propertyMapping) {
                if ($propertyMapping->transformer instanceof DependentTransformerInterface) {
                    foreach ($propertyMapping->transformer->getDependencies() as $mapperDependency) {
                        $dependencyMetadata = $this->getGeneratorMetadata($mapperDependency->source, $mapperDependency->target);

                        $metadata->addDependency(new Dependency($mapperDependency, $dependencyMetadata));
                    }
                }
            }

            // Add dependencies from discriminator to the mapper
            foreach ($this->classDiscriminatorResolver->getMappersList($metadata, true) as $mapperDependency) {
                $dependencyMetadata = $this->getGeneratorMetadata($mapperDependency->source, $mapperDependency->target);
                $metadata->addDependency(new Dependency($mapperDependency, $dependencyMetadata));
            }

            foreach ($this->classDiscriminatorResolver->getMappersList($metadata, false) as $mapperDependency) {
                $dependencyMetadata = $this->getGeneratorMetadata($mapperDependency->source, $mapperDependency->target);
                $metadata->addDependency(new Dependency($mapperDependency, $dependencyMetadata));
            }
        }

        return $this->generatorMetadata[$source][$target];
    }

    public function resolveAllMetadata(MetadataRegistry $metadataRegistry): void
    {
        $localGeneratorRegistry = [];
        $remainingMetadata = iterator_to_array($metadataRegistry);

        while (!empty($remainingMetadata)) {
            $mapperMetadata = array_shift($remainingMetadata);

            if (isset($localGeneratorRegistry[$mapperMetadata->source][$mapperMetadata->target])) {
                continue;
            }

            $generatorMetadata = $this->createGeneratorMetadata($mapperMetadata);
            $localGeneratorRegistry[$mapperMetadata->source][$mapperMetadata->target] = $generatorMetadata;

            foreach ($generatorMetadata->propertiesMetadata as $propertyMetadata) {
                if ($propertyMetadata->transformer instanceof DependentTransformerInterface) {
                    foreach ($propertyMetadata->transformer->getDependencies() as $mapperDependency) {
                        $remainingMetadata[] = $metadataRegistry->get($mapperDependency->source, $mapperDependency->target);
                    }
                }
            }

            // Add dependencies from discriminator to the mapper
            foreach ($this->classDiscriminatorResolver->getMappersList($generatorMetadata, true) as $mapperDependency) {
                $remainingMetadata[] = $metadataRegistry->get($mapperDependency->source, $mapperDependency->target);
            }

            foreach ($this->classDiscriminatorResolver->getMappersList($generatorMetadata, false) as $mapperDependency) {
                $remainingMetadata[] = $metadataRegistry->get($mapperDependency->source, $mapperDependency->target);
            }
        }
    }

    /**
     * @return iterable<GeneratorMetadata>
     */
    public function listMetadata(): iterable
    {
        foreach ($this->generatorMetadata as $targets) {
            foreach ($targets as $metadata) {
                yield $metadata;
            }
        }
    }

    private function createGeneratorMetadata(MapperMetadata $mapperMetadata): GeneratorMetadata
    {
        $mapperEvent = new GenerateMapperEvent($mapperMetadata);
        $this->eventDispatcher->dispatch($mapperEvent);

        // Resolve "array-like" once, before choosing the extractor and before any property metadata
        // event: honor a #[Mapper(arrayLike: ...)] override (via the event), otherwise infer it.
        $mapperMetadata->sourceArrayLike = $mapperEvent->sourceArrayLike ?? $mapperMetadata->inferSourceArrayLike();
        $mapperMetadata->targetArrayLike = $mapperEvent->targetArrayLike ?? $mapperMetadata->inferTargetArrayLike();

        $extractor = $this->sourceTargetPropertiesMappingExtractor;

        if ($mapperMetadata->isSourceArrayLike()) {
            $extractor = $this->fromTargetPropertiesMappingExtractor;
        }

        if ($mapperMetadata->isTargetArrayLike()) {
            $extractor = $this->fromSourcePropertiesMappingExtractor;
        }

        $propertyEvents = [];

        // First get properties from the source
        foreach ($extractor->getProperties($mapperMetadata->source, arrayLike: $mapperMetadata->isSourceArrayLike()) as $property) {
            $propertyEvent = new PropertyMetadataEvent($mapperMetadata, new SourcePropertyMetadataEvent($property), new TargetPropertyMetadataEvent($property), isFromDefaultExtractor: true);

            $this->eventDispatcher->dispatch($propertyEvent);

            $propertyEvents[$propertyEvent->target->property] = $propertyEvent;
        }

        foreach ($extractor->getProperties($mapperMetadata->target, withConstructorParameters: true, arrayLike: $mapperMetadata->isTargetArrayLike()) as $property) {
            if (isset($propertyEvents[$property])) {
                continue;
            }

            $propertyEvent = new PropertyMetadataEvent($mapperMetadata, new SourcePropertyMetadataEvent($property), new TargetPropertyMetadataEvent($property), isFromDefaultExtractor: true);

            $this->eventDispatcher->dispatch($propertyEvent);

            $propertyEvents[$propertyEvent->target->property] = $propertyEvent;
        }

        foreach ($mapperEvent->properties as $propertyEvent) {
            $this->eventDispatcher->dispatch($propertyEvent);
            $replacedKey = null;

            foreach ($propertyEvents as $existingKey => $propertyEventExisting) {
                if ($propertyEventExisting->source->property === $propertyEvent->source->property && $propertyEventExisting->isFromDefaultExtractor && !$propertyEventExisting->ignored) {
                    $propertyEventExisting->ignored = true;
                    $propertyEventExisting->ignoreReason = 'Default property is ignored because a custom property is defined.';
                    $replacedKey ??= $existingKey;

                    foreach ($propertyEventExisting->variants as $variant) {
                        $variant->ignored = true;
                        $variant->ignoreReason = $propertyEventExisting->ignoreReason;
                    }
                }
            }

            $key = $propertyEvent->target->property;

            // several ObjectMapper properties can write the same target property, they are all mapped in their order
            if ($propertyEvent->isFromObjectMapper) {
                for ($index = 1; isset($propertyEvents[$key]) && $propertyEvents[$key]->isFromObjectMapper; ++$index) {
                    $key = $propertyEvent->target->property . '#' . $index;
                }
            }

            if (null !== $replacedKey && $key === $propertyEvent->target->property && !isset($propertyEvents[$key])) {
                // a renamed property keeps the position of the property it replaces, the repeated writes of the
                // ObjectMapper stay after the first one
                $position = array_search($replacedKey, array_keys($propertyEvents), true) + 1;
                $propertyEvents = \array_slice($propertyEvents, 0, $position, true) + [$key => $propertyEvent] + \array_slice($propertyEvents, $position, null, true);
            } else {
                $propertyEvents[$key] = $propertyEvent;
            }
        }

        if ($this->configuration->propertiesInDeclarationOrder) {
            // the keyword properties are written first, sorted by name like the JSON-LD "@context", "@id" and "@type"
            $keywordPropertyEvents = array_filter($propertyEvents, static fn (string|int $key): bool => str_starts_with((string) $key, '@'), \ARRAY_FILTER_USE_KEY);
            ksort($keywordPropertyEvents, SORT_NATURAL);
            $propertyEvents = $keywordPropertyEvents + $propertyEvents;
        } else {
            // Sort transformations by property name, to ensure consistent order, and easier debugging
            ksort($propertyEvents, SORT_NATURAL);
        }

        // nested objects merged into the target are mapped first, so the values of the source itself win over them
        $propertyEvents = [
            ...array_filter($propertyEvents, static fn (PropertyMetadataEvent $event): bool => $event->transformer instanceof MergeIntoTargetTransformer),
            ...array_filter($propertyEvents, static fn (PropertyMetadataEvent $event): bool => !$event->transformer instanceof MergeIntoTargetTransformer),
        ];

        // Variants are mapped right after their property, only if it has not been replaced by another one: they are kept
        // out of the keyed list until now, so that no other property can replace them, their conditions exclude each other
        $propertyEvents = array_merge(...array_map(
            static fn (PropertyMetadataEvent $propertyEvent): array => [$propertyEvent, ...$propertyEvent->variants],
            array_values($propertyEvents),
        ));

        $propertiesMapping = [];
        $mapperCheckGroups = $mapperEvent->checkGroups ?? $this->configuration->groupChecking;

        foreach ($propertyEvents as $propertyMappedEvent) {
            // Create the source property metadata
            if ($propertyMappedEvent->source->accessor === null) {
                $propertyMappedEvent->source->accessor = $extractor->getReadAccessor($mapperMetadata->source, $propertyMappedEvent->source->property, $mapperEvent->allowExtraProperties ?? $this->configuration->allowExtraProperties, $mapperMetadata->isSourceArrayLike());
            }

            if ($propertyMappedEvent->source->checkExists === null) {
                $propertyMappedEvent->source->checkExists = $extractor->getCheckExists($mapperMetadata->source, $propertyMappedEvent->source->property, $mapperMetadata->isSourceArrayLike());
            }

            if ($propertyMappedEvent->source->extractGroupsIfNull && $propertyMappedEvent->source->groups === null) {
                $propertyMappedEvent->source->groups = $extractor->getGroups($mapperMetadata->source, $propertyMappedEvent->source->property);
            }

            if ($propertyMappedEvent->source->dateTimeFormat === null) {
                $propertyMappedEvent->source->dateTimeFormat = $extractor->getDateTimeFormat($propertyMappedEvent);
            }

            // Create the target property metadata
            if ($propertyMappedEvent->target->readAccessor === null) {
                $propertyMappedEvent->target->readAccessor = $extractor->getReadAccessor($mapperMetadata->target, $propertyMappedEvent->target->property, $mapperEvent->allowExtraProperties ?? $this->configuration->allowExtraProperties, $mapperMetadata->isTargetArrayLike() && !$mapperMetadata->isJsonTarget());
            }

            if ($propertyMappedEvent->target->writeMutator === null) {
                $propertyMappedEvent->target->writeMutator = $extractor->getWriteMutator($mapperMetadata->source, $mapperMetadata->target, $propertyMappedEvent->target->property, [
                    'enable_constructor_extraction' => false,
                ], $mapperEvent->allowExtraProperties ?? $this->configuration->allowExtraProperties, $mapperMetadata->isTargetArrayLike());
            }

            if ($propertyMappedEvent->target->parameterInConstructor === null) {
                $mutator = $extractor->getWriteMutator($mapperMetadata->source, $mapperMetadata->target, $propertyMappedEvent->target->property, [
                    'enable_constructor_extraction' => true,
                ]);

                if ($mutator instanceof ConstructorWriteMutator) {
                    $propertyMappedEvent->target->parameterInConstructor = $mutator->parameter->getName();
                }
            }

            if ($propertyMappedEvent->target->extractGroupsIfNull && $propertyMappedEvent->target->groups === null) {
                $propertyMappedEvent->target->groups = $extractor->getGroups($mapperMetadata->target, $propertyMappedEvent->target->property);
            }

            if ($propertyMappedEvent->target->dateTimeFormat === null) {
                $propertyMappedEvent->target->dateTimeFormat = $extractor->getDateTimeFormat($propertyMappedEvent);
            }

            $sourcePropertyMetadata = SourcePropertyMetadata::fromEvent($propertyMappedEvent->source);
            $targetPropertyMetadata = TargetPropertyMetadata::fromEvent($propertyMappedEvent->target);

            if (null === $sourcePropertyMetadata->type || null === $targetPropertyMetadata->type) {
                [$guessedSourceType, $guessedTargetType] = $extractor->getTypes($mapperMetadata->source, $sourcePropertyMetadata, $mapperMetadata->target, $targetPropertyMetadata, $propertyMappedEvent->extractTypesFromGetter ?? $this->configuration->extractTypesFromGetter);

                if ($sourcePropertyMetadata->type === null) {
                    $sourcePropertyMetadata = $sourcePropertyMetadata->withType($guessedSourceType);
                }

                if ($targetPropertyMetadata->type === null) {
                    $targetPropertyMetadata = $targetPropertyMetadata->withType($guessedTargetType);
                }
            }

            if (null === $propertyMappedEvent->transformer) {
                $transformer = $this->transformerFactory->getTransformer($sourcePropertyMetadata, $targetPropertyMetadata, $mapperMetadata);

                if (null === $transformer) {
                    $propertyMappedEvent->ignored = true;
                    $propertyMappedEvent->ignoreReason = 'We didn\'t find a way to correctly transform this property.';
                }

                $propertyMappedEvent->transformer = $transformer;
            }

            if ($sourcePropertyMetadata->accessor === null && !($propertyMappedEvent->transformer instanceof AllowNullValueTransformerInterface)) {
                $propertyMappedEvent->ignored = true;

                if ($propertyMappedEvent->transformer === null) {
                    $propertyMappedEvent->ignoreReason = 'Property cannot be read from source.';
                } else {
                    $propertyMappedEvent->ignoreReason = 'Property cannot be read from source, and the attached transformer `' . $propertyMappedEvent->transformer::class . '` requires a value.';
                }
            }

            if ($targetPropertyMetadata->writeMutator === null && $targetPropertyMetadata->parameterInConstructor === null) {
                $propertyMappedEvent->ignored = true;
                $propertyMappedEvent->ignoreReason = 'Property cannot be written on target.';
            }

            $propertiesMapping[] = new PropertyMetadata(
                $sourcePropertyMetadata,
                $targetPropertyMetadata,
                $propertyMappedEvent->transformer ?? new VoidTransformer(),
                $propertyMappedEvent->ignored ?? false,
                $propertyMappedEvent->ignoreReason ?? '',
                $propertyMappedEvent->maxDepth,
                $propertyMappedEvent->if,
                $propertyMappedEvent->groups,
                $propertyMappedEvent->disableGroupsCheck ?? !$mapperCheckGroups,
                $propertyMappedEvent->identifier ?? false,
                $propertyMappedEvent->requiredGroups,
                $propertyMappedEvent->excludedGroups,
                // when denormalizing, the context attributes may be given with the PHP property names
                $mapperMetadata->isSourceArrayLike() && !$mapperMetadata->isTargetArrayLike() && $sourcePropertyMetadata->property !== $targetPropertyMetadata->property ? $targetPropertyMetadata->property : null,
            );
        }

        return new GeneratorMetadata(
            $mapperMetadata,
            $propertiesMapping,
            $mapperEvent->checkAttributes ?? $this->configuration->attributeChecking,
            $mapperEvent->constructorStrategy ?? $this->configuration->constructorStrategy,
            $mapperEvent->allowReadOnlyTargetToPopulate ?? $this->configuration->allowReadOnlyTargetToPopulate,
            $mapperEvent->strictTypes ?? $this->configuration->strictTypes,
            $mapperEvent->provider,
            $mapperEvent->sourceDiscriminator,
            $mapperEvent->targetDiscriminator,
        );
    }

    /**
     * @param iterable<string, PropertyTransformerSupportInterface> $propertyTransformersSupportList A list of property transformers that can be applied automatically based on property metadata
     */
    public static function create(
        Configuration $configuration,
        ContainerInterface $serviceLocator,
        iterable $propertyTransformersSupportList,
        MetadataRegistry $metadataRegistry,
        ClassDiscriminatorResolver $classDiscriminatorResolver,
        ?ClassMetadataFactoryInterface $classMetadataFactory = null,
        ?NameConverterInterface $nameConverter = null,
        ExpressionLanguage $expressionLanguage = new ExpressionLanguage(),
        EventDispatcherInterface $eventDispatcher = new EventDispatcher(),
        ?ObjectManager $objectManager = null,
    ): self {
        // Create property info extractors
        $flags = ReflectionExtractor::ALLOW_PUBLIC;

        if ($configuration->mapPrivateProperties) {
            $flags |= ReflectionExtractor::ALLOW_PRIVATE | ReflectionExtractor::ALLOW_PROTECTED;
        }

        $reflectionSourceExtractor = new ReflectionExtractor(mutatorPrefixes: [], arrayMutatorPrefixes: [], enableConstructorExtraction: false, accessFlags: $flags);
        $phpStanSourceExtractor = new PhpStanExtractor(mutatorPrefixes: [], arrayMutatorPrefixes: [], allowPrivateAccess: $configuration->mapPrivateProperties);
        $reflectionTargetExtractor = new ReflectionExtractor(accessorPrefixes: [], accessFlags: $flags);
        $phpStanTargetExtractor = new PhpStanExtractor(accessorPrefixes: [], allowPrivateAccess: $configuration->mapPrivateProperties);

        $sourceTypeExtractor = new PropertyInfoExtractor(typeExtractors: [$phpStanSourceExtractor, $reflectionSourceExtractor]);
        $targetTypeExtractor = new PropertyInfoExtractor(typeExtractors: [$phpStanTargetExtractor, $reflectionTargetExtractor]);

        $reflectionExtractor = new ReflectionExtractor(accessFlags: $flags);

        if (null !== $classMetadataFactory) {
            $eventDispatcher->addListener(PropertyMetadataEvent::class, new NameConverterListener(new MetadataAwareNameConverter($classMetadataFactory, $nameConverter)));
            $eventDispatcher->addListener(PropertyMetadataEvent::class, new SerializerMaxDepthListener($classMetadataFactory));
            $eventDispatcher->addListener(PropertyMetadataEvent::class, new SerializerGroupListener($classMetadataFactory));
            $eventDispatcher->addListener(PropertyMetadataEvent::class, new SerializerIgnoreListener($classMetadataFactory));
            // copies the property metadata into its variants, so it must run after the other listeners
            $eventDispatcher->addListener(PropertyMetadataEvent::class, new SerializedNameListener($classMetadataFactory), -128);
            $eventDispatcher->addListener(GenerateMapperEvent::class, new ClassDiscriminatorListener(new ClassDiscriminatorFromClassMetadata($classMetadataFactory), $configuration));
        } elseif (null !== $nameConverter) {
            $eventDispatcher->addListener(PropertyMetadataEvent::class, new NameConverterListener($nameConverter));
        }

        if (null !== $objectManager) {
            $eventDispatcher->addListener(GenerateMapperEvent::class, new DoctrineProviderListener($objectManager));
            $eventDispatcher->addListener(PropertyMetadataEvent::class, new DoctrineIdentifierListener($objectManager));
        }

        $eventDispatcher->addListener(PropertyMetadataEvent::class, new MapToContextListener($reflectionExtractor));
        $eventDispatcher->addListener(GenerateMapperEvent::class, new MapToListener($serviceLocator, $expressionLanguage));
        $eventDispatcher->addListener(GenerateMapperEvent::class, new MapFromListener($serviceLocator, $expressionLanguage));
        $eventDispatcher->addListener(GenerateMapperEvent::class, new MapperListener());

        $eventDispatcher->addListener(GenerateMapperEvent::class, new MapProviderListener());

        if (interface_exists(ObjectMapperInterface::class)) {
            $eventDispatcher->addListener(GenerateMapperEvent::class, new MapSourceListener($serviceLocator, $expressionLanguage));
            $eventDispatcher->addListener(GenerateMapperEvent::class, new MapTargetListener($serviceLocator, $expressionLanguage));
        }

        // Create transformer factories
        $factories = [
            new DoctrineCollectionTransformerFactory(),
            new MultipleTransformerFactory(),
            new NullableTransformerFactory(),
            new NullableTargetTransformerFactory(),
            new UniqueTypeTransformerFactory($configuration),
            new DateTimeTransformerFactory(),
            new NumberTransformerFactory(),
            new DateIntervalTransformerFactory(),
            new BuiltinTransformerFactory(),
            new ArrayShapeTransformerFactory($sourceTypeExtractor),
            new ArrayTransformerFactory(),
            new ObjectTransformerFactory(),
            new EnumTransformerFactory(),
            new PropertyTransformerFactory($propertyTransformersSupportList),
            new MixedTransformerFactory(),
            new CopyTransformerFactory(),
        ];

        if (class_exists(AbstractUid::class)) {
            $factories[] = new SymfonyUidTransformerFactory();
        }

        $transformerFactory = new ChainTransformerFactory($factories);

        $sourceTargetMappingExtractor = new SourceTargetMappingExtractor(
            $configuration,
            $reflectionExtractor,
            $reflectionExtractor,
            $reflectionExtractor,
            $sourceTypeExtractor,
            $targetTypeExtractor,
        );

        $fromTargetMappingExtractor = new FromTargetMappingExtractor(
            $configuration,
            $reflectionExtractor,
            $reflectionExtractor,
            $reflectionExtractor,
            $sourceTypeExtractor,
            $targetTypeExtractor,
        );

        $fromSourceMappingExtractor = new FromSourceMappingExtractor(
            $configuration,
            $reflectionExtractor,
            $reflectionExtractor,
            $reflectionExtractor,
            $sourceTypeExtractor,
            $targetTypeExtractor,
        );

        return new self(
            $configuration,
            $sourceTargetMappingExtractor,
            $fromSourceMappingExtractor,
            $fromTargetMappingExtractor,
            $transformerFactory,
            $eventDispatcher,
            $metadataRegistry,
            $classDiscriminatorResolver,
        );
    }
}

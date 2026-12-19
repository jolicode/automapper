<?php

declare(strict_types=1);

namespace AutoMapper\EventListener\ApiPlatform;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Exception\OperationNotFoundException;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\Factory\ResourceNameCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\Factory\ViewResolverFactoryInterface;
use ApiPlatform\Metadata\ResourceClassResolverInterface;
use AutoMapper\Attribute\Mapper;
use AutoMapper\Event\GenerateMapperEvent;
use AutoMapper\Event\PropertyMetadataEvent;
use AutoMapper\Event\SourcePropertyMetadata;
use AutoMapper\Event\TargetPropertyMetadata;
use AutoMapper\Metadata\Provider;
use AutoMapper\Provider\ApiPlatform\IriProvider;
use AutoMapper\Transformer\ApiPlatform\JsonLdContextTransformer;
use AutoMapper\Transformer\ApiPlatform\JsonLdIdTransformer;
use AutoMapper\Transformer\FixedValueTransformer;
use AutoMapper\Transformer\PropertyTransformer\PropertyTransformer;
use PhpParser\BuilderHelpers;
use PhpParser\Node\Scalar;
use Symfony\Component\ObjectMapper\Attribute\Map;

final class JsonLdListener
{
    /** @var array<string, list<array{string, Operation}>>|null */
    private ?array $outputOperations = null;

    /**
     * @param ViewResolverFactoryInterface|null $viewResolverFactory API Platform 5.1 and above
     */
    public function __construct(
        private readonly ResourceClassResolverInterface $resourceClassResolver,
        private readonly ResourceMetadataCollectionFactoryInterface $resourceMetadataCollectionFactory,
        private readonly ?ResourceNameCollectionFactoryInterface $resourceNameCollectionFactory = null,
        private readonly ?object $viewResolverFactory = null,
    ) {
    }

    public function __invoke(GenerateMapperEvent $event): void
    {
        if ($event->mapperMetadata->target === 'array') {
            $source = $event->mapperMetadata->source;

            // since API Platform 5.1, an output DTO is a resource: a blank node, or a view of the resource its
            // operations resolve to with their item template
            $viewOf = $this->getViewOf($source);

            if (null === $viewOf && $this->resourceClassResolver->isResourceClass($source)) {
                $this->addJsonLdProperties($event, $source, new PropertyTransformer(JsonLdIdTransformer::class));
            } elseif (null !== $resourceClass = $viewOf ?? $this->getRepresentedResourceClass($source)) {
                // the source is a view or, before API Platform 5.1, an output DTO of a resource: it is written as
                // this resource
                $uriVariables = $this->getUriVariables($resourceClass, $source);

                $this->addJsonLdProperties(
                    $event,
                    $resourceClass,
                    null === $uriVariables ? null : new PropertyTransformer(JsonLdIdTransformer::class, computedValueExpr: BuilderHelpers::normalizeValue([$resourceClass, $uriVariables])),
                );
            }
        }

        if ($event->mapperMetadata->source === 'array' && $this->resourceClassResolver->isResourceClass($event->mapperMetadata->target)) {
            $event->provider ??= new Provider(Provider::TYPE_SERVICE, IriProvider::class);
        }
    }

    private function addJsonLdProperties(GenerateMapperEvent $event, string $resourceClass, ?PropertyTransformer $idTransformer): void
    {
        if (null !== $idTransformer) {
            $event->properties['@id'] = new PropertyMetadataEvent(
                mapperMetadata: $event->mapperMetadata,
                source: new SourcePropertyMetadata('@id'),
                target: new TargetPropertyMetadata('@id'),
                transformer: $idTransformer,
                if: "(context['normalizer_format'] ?? false) === 'jsonld'",
                disableGroupsCheck: true,
            );
        }

        $operation = $this->resourceMetadataCollectionFactory->create($resourceClass)->getOperation();

        $types = $operation instanceof HttpOperation ? $operation->getTypes() : null;

        if (null === $types) {
            $types = [$operation->getShortName()];
        }

        $fixedTypes = 1 === \count($types) ? $types[0] : $types;

        $event->properties['@type'] = new PropertyMetadataEvent(
            mapperMetadata: $event->mapperMetadata,
            source: new SourcePropertyMetadata('@type'),
            target: new TargetPropertyMetadata('@type'),
            transformer: new FixedValueTransformer($fixedTypes),
            if: "(context['normalizer_format'] ?? false) === 'jsonld'",
            disableGroupsCheck: true,
        );

        $event->properties['@context'] = new PropertyMetadataEvent(
            mapperMetadata: $event->mapperMetadata,
            source: new SourcePropertyMetadata('@context'),
            target: new TargetPropertyMetadata('@context'),
            transformer: new PropertyTransformer(JsonLdContextTransformer::class, computedValueExpr: new Scalar\String_($resourceClass)),
            if: "(context['normalizer_format'] ?? false) === 'jsonld' and (context['jsonld_has_context'] ?? false) === false and (context['depth'] ?? 0) <= 1",
            disableGroupsCheck: true,
        );
    }

    /**
     * The resource a non resource class is the output of: the resource declaring it as the output of its operations,
     * or else the resource it is mapped from with the `#[Mapper]` or `#[Map]` attributes.
     */
    private function getRepresentedResourceClass(string $class): ?string
    {
        if (!class_exists($class)) {
            return null;
        }

        $resourceClasses = array_values(array_unique(array_column($this->getOutputOperations()[$class] ?? [], 0)));

        if (!$resourceClasses) {
            $reflectionClass = new \ReflectionClass($class);
            $sources = [];

            foreach ($reflectionClass->getAttributes(Mapper::class) as $attribute) {
                $sources = [...$sources, ...(array) $attribute->newInstance()->source];
            }

            if (class_exists(Map::class)) {
                foreach ($reflectionClass->getAttributes(Map::class) as $attribute) {
                    $sources[] = $attribute->newInstance()->source;
                }
            }

            $resourceClasses = array_values(array_unique(array_filter(
                $sources,
                fn (mixed $source) => \is_string($source) && class_exists($source) && $this->resourceClassResolver->isResourceClass($source),
            )));
        }

        // a class representing several resources is ambiguous: it is left as is
        return 1 === \count($resourceClasses) ? $resourceClasses[0] : null;
    }

    /**
     * The resource a view is a view of: the resource the item template of every operation returning the view
     * resolves to. Null when one of them is not a view, as API Platform writes the output DTO of this operation as a
     * blank node, or when they resolve to several resources.
     */
    private function getViewOf(string $class): ?string
    {
        if (!$this->viewResolverFactory instanceof ViewResolverFactoryInterface) {
            return null;
        }

        $viewResolver = $this->viewResolverFactory->create();
        $resourceClasses = [];

        foreach ($this->getOutputOperations()[$class] ?? [] as [, $operation]) {
            if (null === $itemOperation = $viewResolver->getViewOf($operation)) {
                return null;
            }

            $resourceClasses[] = $itemOperation->getClass();
        }

        $resourceClasses = array_values(array_unique(array_filter($resourceClasses)));

        return 1 === \count($resourceClasses) ? $resourceClasses[0] : null;
    }

    /**
     * @return array<string, list<array{string, Operation}>> output class => resource class and operation returning it
     */
    private function getOutputOperations(): array
    {
        if (null !== $this->outputOperations) {
            return $this->outputOperations;
        }

        $this->outputOperations = [];

        foreach ($this->resourceNameCollectionFactory?->create() ?? [] as $resourceClass) {
            foreach ($this->resourceMetadataCollectionFactory->create($resourceClass) as $resource) {
                foreach ($resource->getOperations() ?? [] as $operation) {
                    $output = $operation->getOutput();
                    $outputClass = \is_array($output) ? $output['class'] ?? null : null;

                    if (\is_string($outputClass) && $outputClass !== $resourceClass) {
                        $this->outputOperations[$outputClass][] = [$resourceClass, $operation];
                    }
                }
            }
        }

        return $this->outputOperations;
    }

    /**
     * The properties of the output class holding the URI variables of the item operation of the resource, null when
     * some cannot be found.
     *
     * The identifiers of the output class are its properties marked with `#[ApiProperty(identifier: true)]`, or else
     * the properties named as the identifiers of the resource.
     *
     * @return array<string, array<string, string>>|null URI variable name => resource identifier => output property
     */
    private function getUriVariables(string $resourceClass, string $outputClass): ?array
    {
        try {
            $operation = $this->resourceMetadataCollectionFactory->create($resourceClass)->getOperation(null, false, true);
        } catch (OperationNotFoundException) {
            return null;
        }

        if (!$operation instanceof HttpOperation || !class_exists($outputClass)) {
            return null;
        }

        $outputProperties = [];
        $outputIdentifiers = [];

        foreach ((new \ReflectionClass($outputClass))->getProperties() as $property) {
            if ($property->isStatic()) {
                continue;
            }

            $outputProperties[] = $property->getName();

            foreach ($property->getAttributes(ApiProperty::class) as $attribute) {
                if ($attribute->newInstance()->isIdentifier()) {
                    $outputIdentifiers[] = $property->getName();
                }
            }
        }

        $candidates = $outputIdentifiers ?: $outputProperties;
        /** @var array<string, Link> $links */
        $links = array_filter($operation->getUriVariables() ?? [], static fn (mixed $link) => $link instanceof Link);
        $uriVariables = [];

        foreach ($links as $parameterName => $link) {
            /** @var list<string> $identifiers */
            $identifiers = $link->getIdentifiers() ?? [$parameterName];

            foreach ($identifiers as $identifier) {
                $property = match (true) {
                    \in_array($identifier, $candidates, true) => $identifier,
                    1 === \count($identifiers) && \in_array($parameterName, $candidates, true) => $parameterName,
                    // a single identifier on both sides, whatever its name
                    1 === \count($links) && 1 === \count($identifiers) && 1 === \count($outputIdentifiers) => $outputIdentifiers[0],
                    default => null,
                };

                if (null === $property) {
                    return null;
                }

                $uriVariables[$parameterName][$identifier] = $property;
            }
        }

        return $uriVariables;
    }
}

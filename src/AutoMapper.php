<?php

declare(strict_types=1);

namespace AutoMapper;

use AutoMapper\Exception\InvalidMappingException;
use AutoMapper\Generator\MapperGenerator;
use AutoMapper\Generator\Shared\ClassDiscriminatorResolver;
use AutoMapper\Loader\ClassLoaderInterface;
use AutoMapper\Loader\EvalLoader;
use AutoMapper\Loader\FileLoader;
use AutoMapper\Metadata\MetadataFactory;
use AutoMapper\Metadata\MetadataRegistry;
use AutoMapper\Provider\Doctrine\DoctrineProvider;
use AutoMapper\Provider\ProviderInterface;
use AutoMapper\Symfony\ExpressionLanguageProvider;
use AutoMapper\Transformer\PropertyTransformer\PropertyTransformerInterface;
use AutoMapper\Transformer\PropertyTransformer\PropertyTransformerSupportInterface;
use Doctrine\Persistence\ObjectManager;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\FlockStore;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactory;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactoryInterface;
use Symfony\Component\Serializer\Mapping\Loader\AttributeLoader;
use Symfony\Component\Serializer\NameConverter\NameConverterInterface;

/**
 * Maps a source data structure (object or array) to a target one.
 *
 * @author Joel Wurtz <jwurtz@jolicode.com>
 */
class AutoMapper implements AutoMapperInterface, AutoMapperRegistryInterface
{
    /** @var array<GeneratedMapper<object, object>|GeneratedMapper<array<mixed>, object>|GeneratedMapper<object, array<mixed>>> */
    private array $mapperRegistry = [];

    public function __construct(
        private readonly ClassLoaderInterface $classLoader,
        private readonly MetadataRegistry $metadataRegistry,
        private readonly ContainerInterface $serviceLocator,
        private readonly ?ExpressionLanguageProvider $expressionLanguageProvider = null,
    ) {
    }

    /**
     * @template Source of object
     * @template Target of object
     *
     * @param class-string<Source>|'array'|'json' $source
     * @param class-string<Target>|'array'|'json' $target
     *
     * @return ($source is class-string ? ($target is 'array' ? MapperInterface<Source, array<mixed>> : MapperInterface<Source, Target>) : MapperInterface<array<mixed>, Target>)
     */
    public function getMapper(string $source, string $target): MapperInterface
    {
        $metadata = $this->metadataRegistry->get($source, $target);
        $className = $metadata->className;

        if (\array_key_exists($className, $this->mapperRegistry)) {
            /** @var GeneratedMapper<Source, Target>|GeneratedMapper<array<mixed>, Target>|GeneratedMapper<Source, array<mixed>> */
            return $this->mapperRegistry[$className];
        }

        if (!class_exists($className)) {
            $this->classLoader->loadClass($metadata);
        }

        /** @var GeneratedMapper<Source, Target>|GeneratedMapper<array<mixed>, Target>|GeneratedMapper<Source, array<mixed>> $mapper */
        $mapper = new $className(
            $this->serviceLocator,
            $this->expressionLanguageProvider,
        );

        $this->mapperRegistry[$className] = $mapper;

        $mapper->registerMappers($this);

        return $mapper;
    }

    public function map(array|object $source, string|array|object $target, array $context = []): array|object|null
    {
        if (\is_object($source)) {
            $sourceType = $source::class;
        } else {
            $sourceType = 'array';
        }

        if (\is_object($target)) {
            $targetType = $target::class;
            $context[MapperContext::TARGET_TO_POPULATE] = $target;
            $context[MapperContext::DEEP_TARGET_TO_POPULATE] ??= true;
        } elseif (\is_array($target)) {
            $targetType = 'array';
            $context[MapperContext::TARGET_TO_POPULATE] = $target;
            $context[MapperContext::DEEP_TARGET_TO_POPULATE] ??= true;
        } else {
            $targetType = $target;
        }

        if ('array' === $sourceType && 'array' === $targetType) {
            throw new InvalidMappingException('Cannot map this value, both source and target are array.');
        }

        if ('json' === $targetType) {
            // `json` is a serialization target, not a mapping one: it is only reachable through the
            // JsonStreamer integration, which asks for the mapper directly.
            throw new InvalidMappingException('Cannot map to the "json" target, use the JsonStreamer integration to serialize an object to JSON.');
        }

        return $this->getMapper($sourceType, $targetType)->map($source, $context);
    }

    public function mapCollection(iterable $collection, string $target, array $context = []): array
    {
        $output = [];
        /** @var string|int $k */
        foreach ($collection as $k => $item) {
            if (\is_array($item) && 'array' === $target) {
                throw new InvalidMappingException('Cannot map this value, both source and target are array.');
            }

            $output[$k] = $this->map($item, $target, $context);
        }

        return $output;
    }

    /**
     * @param ProviderInterface[]                                $providers
     * @param iterable<string|int, PropertyTransformerInterface> $propertyTransformers
     * @param iterable<string|int, object>                       $extraMapperServices
     * @param ClassMetadataFactoryInterface|null                 $classMetadataFactory Serializer metadata to use, instead of the one built from the attributes
     *
     * @return self
     */
    public static function create(
        Configuration $configuration = new Configuration(),
        ?string $cacheDirectory = null,
        ?NameConverterInterface $nameConverter = null,
        iterable $propertyTransformers = [],
        ?ExpressionLanguageProvider $expressionLanguageProvider = null,
        EventDispatcherInterface $eventDispatcher = new EventDispatcher(),
        iterable $providers = [],
        ?ObjectManager $objectManager = null,
        iterable $extraMapperServices = [],
        ?ClassMetadataFactoryInterface $classMetadataFactory = null,
    ): AutoMapperInterface {
        $expressionLanguage = new ExpressionLanguage();

        if (null !== $expressionLanguageProvider) {
            $expressionLanguage->registerProvider($expressionLanguageProvider);
        }

        if (null === $classMetadataFactory && class_exists(ClassMetadataFactory::class) && class_exists(AttributeLoader::class)) {
            $classMetadataFactory = new ClassMetadataFactory(new AttributeLoader());
        }

        $providers = iterator_to_array($providers);

        if (null !== $objectManager) {
            $providers[] = new DoctrineProvider($objectManager);
        }

        $serviceLocator = new Container();
        $propertyTransformersSupportList = [];

        foreach ($providers as $key => $provider) {
            if (\is_int($key)) {
                $key = $provider::class;
            }

            $serviceLocator->set($key, $provider);
        }

        foreach ($propertyTransformers as $key => $propertyTransformer) {
            if (\is_int($key)) {
                $key = $propertyTransformer::class;
            }

            $serviceLocator->set($key, $propertyTransformer);

            if ($propertyTransformer instanceof PropertyTransformerSupportInterface) {
                $propertyTransformersSupportList[$key] = $propertyTransformer;
            }
        }

        foreach ($extraMapperServices as $key => $mapperService) {
            if (\is_int($key)) {
                $key = $mapperService::class;
            }

            $serviceLocator->set($key, $mapperService);
        }

        $metadataRegistry = new MetadataRegistry($configuration);
        $classDiscriminatorResolver = new ClassDiscriminatorResolver();

        // The loader needs the metadata factory and the generator only to write a mapper: they are not built
        // (with their PHP parsers and transformer factories) when the mappers are already generated
        $metadataFactory = new \ReflectionClass(MetadataFactory::class)->newLazyProxy(static fn (): MetadataFactory => MetadataFactory::create(
            $configuration,
            $serviceLocator,
            $propertyTransformersSupportList,
            $metadataRegistry,
            $classDiscriminatorResolver,
            $classMetadataFactory,
            $nameConverter,
            $expressionLanguage,
            $eventDispatcher,
            $objectManager,
        ));

        $mapperGenerator = new \ReflectionClass(MapperGenerator::class)->newLazyGhost(static function (MapperGenerator $mapperGenerator) use ($classDiscriminatorResolver, $configuration, $expressionLanguage): void {
            $mapperGenerator->__construct(
                $classDiscriminatorResolver,
                $configuration,
                $expressionLanguage,
            );
        });

        $lockFactory = new LockFactory(new FlockStore());

        if (null === $cacheDirectory) {
            $loader = new EvalLoader($mapperGenerator, $metadataFactory);
        } else {
            $loader = new FileLoader($mapperGenerator, $metadataFactory, $cacheDirectory, $lockFactory, $configuration->reloadStrategy);
        }

        return new self($loader, $metadataRegistry, $serviceLocator, $expressionLanguageProvider);
    }
}

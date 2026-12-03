<?php

declare(strict_types=1);

namespace AutoMapper\ObjectMapper;

use AutoMapper\AutoMapper;
use AutoMapper\AutoMapperInterface;
use AutoMapper\MapperContext;
use Psr\Container\ContainerInterface;
use Symfony\Component\ObjectMapper\Exception\MappingException;
use Symfony\Component\ObjectMapper\Exception\MappingTransformException;
use Symfony\Component\ObjectMapper\Metadata\Mapping;
use Symfony\Component\ObjectMapper\Metadata\ObjectMapperMetadataFactoryInterface;
use Symfony\Component\ObjectMapper\Metadata\ReflectionObjectMapperMetadataFactory;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

/**
 * @phpstan-import-type MapperContextArray from MapperContext
 */
final class ObjectMapper implements ObjectMapperInterface
{
    private readonly AutoMapperInterface $autoMapper;
    private readonly ObjectMapperMetadataFactoryInterface $metadataFactory;

    /**
     * The context of the mapping calling this object mapper again, from a transform.
     *
     * @var array<string, mixed>|null
     */
    private ?array $parentContext = null;

    /**
     * @param ObjectMapperMetadataFactoryInterface|null $metadataFactory Resolves the target when none is given to map(),
     *                                                                   use the ReverseClassObjectMapperMetadataFactory of
     *                                                                   symfony/object-mapper to find the targets declaring
     *                                                                   a #[Map(source: ...)] attribute
     */
    public function __construct(
        ?AutoMapperInterface $autoMapper = null,
        private readonly ?ContainerInterface $serviceLocator = null,
        ?ObjectMapperMetadataFactoryInterface $metadataFactory = null,
    ) {
        $this->autoMapper = $autoMapper ?? AutoMapper::create();
        $this->metadataFactory = $metadataFactory ?? new ReflectionObjectMapperMetadataFactory();
    }

    /**
     * Returns an object mapper continuing the mapping of the given context, like Symfony shares its already mapped objects
     * between the calls made from a transform: a circular reference then reuses the object already mapped.
     *
     * @internal
     *
     * @param array<string, mixed> $context
     */
    public function withParentContext(array $context): self
    {
        $objectMapper = clone $this;
        $objectMapper->parentContext = $context;

        return $objectMapper;
    }

    public function map(object $source, object|string|null $target = null): object
    {
        $metadata = $this->filterMetadataByTarget($this->metadataFactory->create($source), $target);
        $map = $this->getMapTarget($metadata, null, $source, null);

        if (null === $target) {
            /** @var class-string $target */
            $target = $map?->target;
        }

        if ($target && $map && $map->transform) {
            // Support only one transform for object mapper at the moment
            /** @var (string|callable(mixed $value, object $source, ?object $target): mixed) $transform */
            $transform = \is_array($map->transform) ? $map->transform[0] : $map->transform;

            if ($fn = $this->getCallable($transform)) {
                $targetRefl = new \ReflectionClass($target);

                $mappedTarget = $this->call($fn, $targetRefl->newInstanceWithoutConstructor(), $source, null, $map);

                if (!\is_object($mappedTarget)) {
                    throw new MappingTransformException(\sprintf('Cannot map "%s" to a non-object target of type "%s".', get_debug_type($source), get_debug_type($mappedTarget)));
                }

                if (!is_a($mappedTarget, $targetRefl->getName(), false)) {
                    throw new MappingException(\sprintf('Expected the mapped object to be an instance of "%s" but got "%s".', $targetRefl->getName(), get_debug_type($mappedTarget)));
                }

                $target = $mappedTarget;
            }
        }

        if (!$target) {
            throw new MappingException(\sprintf('Mapping target not found for source "%s".', get_debug_type($source)));
        }

        if (\is_string($target) && !class_exists($target)) {
            throw new MappingException(\sprintf('Mapping target class "%s" does not exist for source "%s".', $target, get_debug_type($source)));
        }

        if (null !== $this->parentContext) {
            // the target to populate and the parent objects of the parent mapping are not the ones of this mapping, which maps a root object
            $context = $this->parentContext;
            unset($context[MapperContext::TARGET_TO_POPULATE], $context[MapperContext::OBJECT_MAPPER_PARENT]);
        } else {
            $context = [
                MapperContext::SKIP_UNINITIALIZED_VALUES => true,
                MapperContext::INITIALIZE_LAZY_OBJECT => true,
                MapperContext::OBJECT_MAPPER => $this,
            ];
        }

        /** @var MapperContextArray $context */
        return $this->autoMapper->map($source, $target, $context);
    }

    /**
     * @param (callable(mixed $value, object $source, ?object $target): mixed)|callable-string $fn
     */
    private function call(callable $fn, mixed $value, object $source, ?object $target = null, ?Mapping $mapping = null): mixed
    {
        if (\is_string($fn)) {
            return \call_user_func($fn, $value);
        }

        return TransformCaller::call($fn, $mapping, $value, $source, $target, [MapperContext::OBJECT_MAPPER => $this]);
    }

    /**
     * Like Symfony, narrows the class-level mappings of a source to the ones related to the target the caller asked for.
     *
     * A mapping declaring a subclass of that target is kept: its transform can still produce an instance the caller accepts.
     *
     * @param Mapping[] $metadata
     *
     * @return Mapping[]
     */
    private function filterMetadataByTarget(array $metadata, object|string|null $target): array
    {
        if (null === $target) {
            return $metadata;
        }

        $targetClass = \is_object($target) ? $target::class : $target;

        return array_filter($metadata, static fn (Mapping $m): bool => null === $m->target || is_a($targetClass, $m->target, true) || is_a($m->target, $targetClass, true));
    }

    /**
     * @param Mapping[] $metadata
     */
    private function getMapTarget(array $metadata, mixed $value, object $source, ?object $target): ?Mapping
    {
        $mapTo = null;
        foreach ($metadata as $mapAttribute) {
            /** @var string|callable(mixed $value, object $source, ?object $target):mixed|null $if */
            $if = $mapAttribute->if;

            if ($if && ($fn = $this->getCallable($if)) && !$this->call($fn, $value, $source, $target)) {
                continue;
            }

            $mapTo = $mapAttribute;
        }

        return $mapTo;
    }

    /**
     * @param (string|callable(mixed $value, object $source, ?object $target): mixed) $fn
     */
    private function getCallable(string|callable $fn): ?callable
    {
        if (\is_callable($fn)) {
            return $fn;
        }

        if ($this->serviceLocator?->has($fn)) {
            /** @var callable(mixed $value, object $source, ?object $target): mixed */
            return $this->serviceLocator->get($fn);
        }

        return null;
    }
}

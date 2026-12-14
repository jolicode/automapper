<?php

declare(strict_types=1);

namespace AutoMapper\Normalizer;

use AutoMapper\AutoMapperInterface;
use AutoMapper\Exception\CircularReferenceException;
use AutoMapper\Exception\MissingConstructorArgumentsException;
use AutoMapper\MapperContext;
use AutoMapper\Metadata\MetadataRegistry;
use AutoMapper\ValueObjectTypes;
use Symfony\Component\Serializer\Exception\CircularReferenceException as SymfonyCircularReferenceException;
use Symfony\Component\Serializer\Exception\MissingConstructorArgumentsException as SymfonyMissingConstructorArgumentsException;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Bridge for symfony/serializer.
 *
 * @author Joel Wurtz <jwurtz@jolicode.com>
 *
 * @phpstan-import-type MapperContextArray from MapperContext
 */
readonly class AutoMapperNormalizer implements NormalizerInterface, DenormalizerInterface
{
    private const array SERIALIZER_CONTEXT_MAPPING = [
        AbstractNormalizer::GROUPS => MapperContext::GROUPS,
        'ignored_groups' => MapperContext::IGNORED_GROUPS, // AbstractNormalizer::IGNORED_GROUPS, Symfony >= 8.2
        'enable_default_groups' => MapperContext::ENABLE_DEFAULT_GROUPS, // AbstractNormalizer::ENABLE_DEFAULT_GROUPS, Symfony >= 8.2
        AbstractNormalizer::ATTRIBUTES => MapperContext::ALLOWED_ATTRIBUTES,
        AbstractNormalizer::IGNORED_ATTRIBUTES => MapperContext::IGNORED_ATTRIBUTES,
        AbstractNormalizer::OBJECT_TO_POPULATE => MapperContext::TARGET_TO_POPULATE,
        AbstractObjectNormalizer::DEEP_OBJECT_TO_POPULATE => MapperContext::DEEP_TARGET_TO_POPULATE,
        AbstractObjectNormalizer::SKIP_NULL_VALUES => MapperContext::SKIP_NULL_VALUES,
        DateTimeNormalizer::FORMAT_KEY => MapperContext::DATETIME_FORMAT,
        DateTimeNormalizer::TIMEZONE_KEY => MapperContext::DATETIME_TIMEZONE,
    ];

    public function __construct(
        private AutoMapperInterface $autoMapper,
        private ?MetadataRegistry $onlyMetadataRegistry = null,
    ) {
    }

    /**
     * @param object               $object
     * @param array<string, mixed> $context
     *
     * @return array<mixed>|null
     */
    public function normalize(mixed $object, ?string $format = null, array $context = []): ?array
    {
        try {
            return $this->autoMapper->map($object, 'array', $this->createAutoMapperContext($format, $context));
        } catch (CircularReferenceException $e) {
            throw self::circularReferenceException($e);
        } catch (MissingConstructorArgumentsException $e) {
            throw self::missingConstructorArgumentsException($e);
        }
    }

    /**
     * @template T of object
     *
     * @param array<string, mixed> $data
     * @param class-string<T>      $type
     * @param array<string, mixed> $context
     *
     * @return T|null
     */
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        $autoMapperContext = $this->createAutoMapperContext($format, $context);

        // like the Symfony ObjectNormalizer, an object to populate of another class is ignored
        if (\array_key_exists(MapperContext::TARGET_TO_POPULATE, $autoMapperContext) && !$autoMapperContext[MapperContext::TARGET_TO_POPULATE] instanceof $type) {
            unset($autoMapperContext[MapperContext::TARGET_TO_POPULATE]);
        }

        try {
            return $this->autoMapper->map($data, $type, $autoMapperContext);
        } catch (CircularReferenceException $e) {
            throw self::circularReferenceException($e);
        } catch (MissingConstructorArgumentsException $e) {
            throw self::missingConstructorArgumentsException($e);
        }
    }

    /**
     * Report the exception with the message of the Symfony Serializer.
     */
    private static function circularReferenceException(CircularReferenceException $e): SymfonyCircularReferenceException
    {
        if (null === $e->type || null === $e->limit) {
            return new SymfonyCircularReferenceException($e->getMessage(), $e->getCode(), $e);
        }

        return new SymfonyCircularReferenceException(\sprintf('A circular reference has been detected when serializing the object of class "%s" (configured limit: %d).', $e->type, $e->limit), $e->getCode(), $e);
    }

    /**
     * Report the exception with the message of the Symfony Serializer.
     */
    private static function missingConstructorArgumentsException(MissingConstructorArgumentsException $e): SymfonyMissingConstructorArgumentsException
    {
        if (null === $e->class || [] === $e->missingArguments) {
            return new SymfonyMissingConstructorArgumentsException($e->getMessage(), $e->getCode(), $e, $e->missingArguments, $e->class);
        }

        return new SymfonyMissingConstructorArgumentsException(
            \sprintf('Cannot create an instance of "%s" from serialized data because its constructor requires the following parameters to be present : "$%s".', $e->class, implode('", "$', $e->missingArguments)),
            $e->getCode(),
            $e,
            $e->missingArguments,
            $e->class,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        if (!\is_object($data) || $data instanceof \stdClass) {
            return false;
        }

        if (is_iterable($data)) {
            return false;
        }

        if (ValueObjectTypes::isUnsupported($data::class)) {
            return false;
        }

        if ($this->onlyMetadataRegistry === null) {
            return true;
        }

        return $this->onlyMetadataRegistry->has($data::class, 'array', true);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        if (!class_exists($type) && !interface_exists($type)) {
            return false;
        }

        if (ValueObjectTypes::isUnsupported($type)) {
            return false;
        }

        if ($this->onlyMetadataRegistry === null) {
            return true;
        }

        return $this->onlyMetadataRegistry->has('array', $type, true);
    }

    public function getSupportedTypes(?string $format): array
    {
        if ($this->onlyMetadataRegistry === null) {
            return ['object' => true];
        }

        $types = [];

        foreach ($this->onlyMetadataRegistry as $metadata) {
            if ($metadata->source === 'array') {
                $hasTarget = $this->onlyMetadataRegistry->has($metadata->target, 'array', true);

                // Only cache when both source and target exist in the registry
                $types[$metadata->target] = $hasTarget;
            } elseif ($metadata->target === 'array') {
                $hasSource = $this->onlyMetadataRegistry->has($metadata->target, 'array', true);

                // Only cache when both source and target exist in the registry
                $types[$metadata->source] = $hasSource;
            }
        }

        return $types;
    }

    /**
     * @param array<string, mixed> $serializerContext
     *
     * @return MapperContextArray
     */
    private function createAutoMapperContext(?string $format = null, array $serializerContext = []): array
    {
        /** @var MapperContextArray $context */
        $context = [];

        foreach (self::SERIALIZER_CONTEXT_MAPPING as $serializerContextName => $autoMapperContextName) {
            if (!\array_key_exists($serializerContextName, $serializerContext)) {
                continue;
            }

            $context[$autoMapperContextName] = $serializerContext[$serializerContextName] ?? null;
            unset($serializerContext[$serializerContextName]);
        }

        if (\is_scalar($context[MapperContext::IGNORED_GROUPS] ?? null)) {
            $context[MapperContext::IGNORED_GROUPS] = (array) $context[MapperContext::IGNORED_GROUPS];
        }

        if (\array_key_exists(AbstractNormalizer::DEFAULT_CONSTRUCTOR_ARGUMENTS, $serializerContext) && is_iterable($serializerContext[AbstractNormalizer::DEFAULT_CONSTRUCTOR_ARGUMENTS])) {
            /**
             * @var string               $class
             * @var array<string, mixed> $keyArgs
             */
            foreach ($serializerContext[AbstractNormalizer::DEFAULT_CONSTRUCTOR_ARGUMENTS] as $class => $keyArgs) {
                foreach ($keyArgs as $key => $value) {
                    $context[MapperContext::CONSTRUCTOR_ARGUMENTS][$class][$key] = $value;
                }
            }

            unset($serializerContext[AbstractNormalizer::DEFAULT_CONSTRUCTOR_ARGUMENTS]);
        }

        if (\array_key_exists(MapperContext::TARGET_TO_POPULATE, $context)) {
            if (!\is_object($context[MapperContext::TARGET_TO_POPULATE]) && !\is_array($context[MapperContext::TARGET_TO_POPULATE])) {
                unset($context[MapperContext::TARGET_TO_POPULATE]);
            }
        }

        if ($format !== null) {
            $context[MapperContext::NORMALIZER_FORMAT] = $format;
        }

        if (\array_key_exists(AbstractNormalizer::CIRCULAR_REFERENCE_HANDLER, $serializerContext)) {
            /** @var (callable(mixed, string|null, array<mixed>): mixed) $callback */
            $callback = $serializerContext[AbstractNormalizer::CIRCULAR_REFERENCE_HANDLER];
            $context[MapperContext::CIRCULAR_REFERENCE_HANDLER] = static function ($object, array $context) use ($format, $callback) {
                return $callback($object, $format, $context);
            };

            unset($serializerContext[AbstractNormalizer::CIRCULAR_REFERENCE_HANDLER]);
        }

        $context[MapperContext::CIRCULAR_REFERENCE_LIMIT] = $serializerContext[AbstractNormalizer::CIRCULAR_REFERENCE_LIMIT] ?? 1;
        unset($serializerContext[AbstractNormalizer::CIRCULAR_REFERENCE_LIMIT]);

        /** @var MapperContextArray */
        return $context + $serializerContext;
    }
}

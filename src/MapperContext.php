<?php

declare(strict_types=1);

namespace AutoMapper;

use AutoMapper\Exception\CircularReferenceException;
use AutoMapper\Exception\InvalidArgumentException;

/**
 * Context for mapping.
 *
 * Allows to customize how is done the mapping
 *
 * @author Joel Wurtz <jwurtz@jolicode.com>
 *
 * @phpstan-type MapperContextArray array{
 *   "groups"?: string[]|null,
 *   "ignored_groups"?: string[]|null,
 *   "enable_default_groups"?: bool,
 *   "allowed_attributes"?: string[]|array<string, string[]>|null,
 *   "ignored_attributes"?: string[]|array<string, string[]>|null,
 *   "circular_reference_limit"?: int|null,
 *   "circular_reference_handler"?: (callable(mixed, array<string, mixed> $context): mixed)|null,
 *   "circular_reference_registry"?: array<string, mixed>,
 *   "circular_count_reference_registry"?: array<string, int>,
 *   "depth"?: int,
 *   "target_to_populate"?: mixed,
 *   "deep_target_to_populate"?: bool,
 *   "constructor_arguments"?: array<string, array<string, mixed>>,
 *   "skip_null_values"?: bool,
 *   "skip_uninitialized_values"?: bool,
 *   "allow_readonly_target_to_populate"?: bool,
 *   "datetime_format"?: string,
 *   "datetime_force_timezone"?: string,
 *   "datetime_timezone"?: string|\DateTimeZone,
 *   "dateinterval_format"?: string,
 *   "uid_format"?: string,
 *   "map_to_accessor_parameter"?: array<string, string>,
 *   "normalizer_format"?: string,
 *   "initialize_lazy_object"?: bool,
 *   "lazy_mapping"?: bool,
 *   "stream"?: bool,
 *   "object_mapper"?: \Symfony\Component\ObjectMapper\ObjectMapperInterface,
 *   "object_mapper_parent"?: array{object, object|null},
 * }
 */
class MapperContext
{
    public const string GROUPS = 'groups';

    /**
     * Exclude the properties belonging to any of these groups, whichever groups are allowed.
     */
    public const string IGNORED_GROUPS = 'ignored_groups';

    /**
     * Put the properties without explicit groups in the `Default` and class short name groups.
     */
    public const string ENABLE_DEFAULT_GROUPS = 'enable_default_groups';
    public const string ALLOWED_ATTRIBUTES = 'allowed_attributes';
    public const string IGNORED_ATTRIBUTES = 'ignored_attributes';
    public const string CIRCULAR_REFERENCE_LIMIT = 'circular_reference_limit';
    public const string CIRCULAR_REFERENCE_HANDLER = 'circular_reference_handler';
    public const string CIRCULAR_REFERENCE_REGISTRY = 'circular_reference_registry';
    public const string CIRCULAR_COUNT_REFERENCE_REGISTRY = 'circular_count_reference_registry';
    public const string DEPTH = 'depth';
    public const string TARGET_TO_POPULATE = 'target_to_populate';
    public const string DEEP_TARGET_TO_POPULATE = 'deep_target_to_populate';
    public const string CONSTRUCTOR_ARGUMENTS = 'constructor_arguments';
    public const string SKIP_NULL_VALUES = 'skip_null_values';
    public const string SKIP_UNINITIALIZED_VALUES = 'skip_uninitialized_values';
    public const string ALLOW_READONLY_TARGET_TO_POPULATE = 'allow_readonly_target_to_populate';
    public const string DATETIME_FORMAT = 'datetime_format';
    public const string DATETIME_FORCE_TIMEZONE = 'datetime_force_timezone';

    /**
     * The timezone of the dates, like the `datetime_timezone` option of the Symfony serializer: written
     * dates are converted to it, read dates without timezone information are created in it.
     */
    public const string DATETIME_TIMEZONE = 'datetime_timezone';
    public const string DATEINTERVAL_FORMAT = 'dateinterval_format';

    /**
     * The representation of the written Symfony Uids: "canonical" (default), "rfc4122", "base32" or "base58".
     */
    public const string UID_FORMAT = 'uid_format';
    public const string MAP_TO_ACCESSOR_PARAMETER = 'map_to_accessor_parameter';
    public const string NORMALIZER_FORMAT = 'normalizer_format';
    public const string INITIALIZE_LAZY_OBJECT = 'initialize_lazy_object';
    public const string LAZY_MAPPING = 'lazy_mapping';

    /**
     * When true, lazy collections are streamed without buffering: they can only be iterated
     * once and cannot be counted or rewound, but never hold more than a single element.
     */
    public const string STREAM = 'stream';

    /**
     * The source and the target of the parent mapping, given to the ObjectMapper transform of a nested object.
     *
     * @internal
     */
    public const string OBJECT_MAPPER_PARENT = 'object_mapper_parent';

    /**
     * The object mapper injected into the transforms implementing the Symfony ObjectMapperAwareInterface.
     *
     * @internal set by the object mapper bridge
     */
    public const string OBJECT_MAPPER = 'object_mapper';

    /** @var MapperContextArray */
    private array $context = [
        self::DEPTH => 0,
        self::CIRCULAR_REFERENCE_REGISTRY => [],
        self::CIRCULAR_COUNT_REFERENCE_REGISTRY => [],
        self::CONSTRUCTOR_ARGUMENTS => [],
        self::MAP_TO_ACCESSOR_PARAMETER => [],
    ];

    /** @return MapperContextArray */
    public function toArray(): array
    {
        return $this->context;
    }

    /**
     * @param string[]|null $groups
     */
    public function setGroups(?array $groups): self
    {
        $this->context[self::GROUPS] = $groups;

        return $this;
    }

    public function setEnableDefaultGroups(bool $enableDefaultGroups): self
    {
        $this->context[self::ENABLE_DEFAULT_GROUPS] = $enableDefaultGroups;

        return $this;
    }

    /**
     * @param string[]|null $ignoredGroups
     */
    public function setIgnoredGroups(?array $ignoredGroups): self
    {
        $this->context[self::IGNORED_GROUPS] = $ignoredGroups;

        return $this;
    }

    /**
     * @param string[]|array<string, string[]>|null $allowedAttributes
     */
    public function setAllowedAttributes(?array $allowedAttributes): self
    {
        $this->context[self::ALLOWED_ATTRIBUTES] = $allowedAttributes;

        return $this;
    }

    /**
     * @param string[]|array<string, string[]>|null $ignoredAttributes
     */
    public function setIgnoredAttributes(?array $ignoredAttributes): self
    {
        $this->context[self::IGNORED_ATTRIBUTES] = $ignoredAttributes;

        return $this;
    }

    public function setCircularReferenceLimit(?int $circularReferenceLimit): self
    {
        $this->context[self::CIRCULAR_REFERENCE_LIMIT] = $circularReferenceLimit;

        return $this;
    }

    public function setCircularReferenceHandler(?callable $circularReferenceHandler): self
    {
        $this->context[self::CIRCULAR_REFERENCE_HANDLER] = $circularReferenceHandler;

        return $this;
    }

    public function setTargetToPopulate(mixed $target): self
    {
        $this->context[self::TARGET_TO_POPULATE] = $target;

        return $this;
    }

    public function setConstructorArgument(string $class, string $key, mixed $value): self
    {
        $this->context[self::CONSTRUCTOR_ARGUMENTS][$class][$key] = $value;

        return $this;
    }

    public function setSkipNullValues(bool $skipNullValues): self
    {
        $this->context[self::SKIP_NULL_VALUES] = $skipNullValues;

        return $this;
    }

    public function setSkipUnitializedValues(bool $skipUnitializedValues): self
    {
        $this->context[self::SKIP_UNINITIALIZED_VALUES] = $skipUnitializedValues;

        return $this;
    }

    public function setAllowReadOnlyTargetToPopulate(bool $allowReadOnlyTargetToPopulate): self
    {
        $this->context[self::ALLOW_READONLY_TARGET_TO_POPULATE] = $allowReadOnlyTargetToPopulate;

        return $this;
    }

    /**
     * Whether a reference has reached its limit.
     *
     * @param MapperContextArray $context
     */
    public static function shouldHandleCircularReference(array $context, string $reference, ?int $circularReferenceLimit = null): bool
    {
        if (!\array_key_exists($reference, $context[self::CIRCULAR_REFERENCE_REGISTRY] ?? [])) {
            return false;
        }

        if (null === $circularReferenceLimit) {
            $circularReferenceLimit = $context[self::CIRCULAR_REFERENCE_LIMIT] ?? null;
        }

        if (null !== $circularReferenceLimit) {
            return $circularReferenceLimit <= ($context[self::CIRCULAR_COUNT_REFERENCE_REGISTRY][$reference] ?? 0);
        }

        return true;
    }

    /**
     * Handle circular reference for a specific reference.
     *
     * By default, will try to keep it and return the previous value
     *
     * @param MapperContextArray &$context
     */
    public static function &handleCircularReference(array &$context, string $reference, mixed $object, ?int $circularReferenceLimit = null, ?callable $callback = null): mixed
    {
        if (null === $callback) {
            $callback = $context[self::CIRCULAR_REFERENCE_HANDLER] ?? null;
        }

        if (null !== $callback) {
            // Cannot directly return here, as we need to return by reference, and callback may not be declared as reference return
            $value = $callback($object, $context);

            return $value;
        }

        if (null === $circularReferenceLimit) {
            $circularReferenceLimit = $context[self::CIRCULAR_REFERENCE_LIMIT] ?? null;
        }

        if (null !== $circularReferenceLimit) {
            if ($circularReferenceLimit <= ($context[self::CIRCULAR_COUNT_REFERENCE_REGISTRY][$reference] ?? 0)) {
                throw new CircularReferenceException(\sprintf('A circular reference has been detected when mapping the object of type "%s" (configured limit: %d).', \is_object($object) ? $object::class : 'array', $circularReferenceLimit));
            }

            $context[self::CIRCULAR_COUNT_REFERENCE_REGISTRY][$reference] ??= 0;

            ++$context[self::CIRCULAR_COUNT_REFERENCE_REGISTRY][$reference];
        }

        $context[self::CIRCULAR_REFERENCE_REGISTRY] ??= [];

        if (!\array_key_exists($reference, $context[self::CIRCULAR_REFERENCE_REGISTRY])) {
            throw new CircularReferenceException(\sprintf('Circular reference detected for reference "%s" but no object found in the registry.', $reference));
        }

        // When no limit defined return the object referenced
        return $context[self::CIRCULAR_REFERENCE_REGISTRY][$reference];
    }

    /**
     * Create a new context with a new reference.
     *
     * @param MapperContextArray $context
     *
     * @return MapperContextArray
     */
    public static function withReference(array $context, string $reference, mixed &$object): array
    {
        $context[self::CIRCULAR_REFERENCE_REGISTRY][$reference] = &$object;
        $context[self::CIRCULAR_COUNT_REFERENCE_REGISTRY][$reference] = $context[self::CIRCULAR_COUNT_REFERENCE_REGISTRY][$reference] ?? 0;
        ++$context[self::CIRCULAR_COUNT_REFERENCE_REGISTRY][$reference];

        return $context;
    }

    /**
     * Check whether an attribute is allowed to be mapped.
     *
     * The attribute is matched by its name or by its alias: the PHP property name when denormalizing a renamed key.
     *
     * @param MapperContextArray $context
     *
     * @internal
     */
    public static function isAllowedAttribute(array $context, string $attribute, callable $valueIsNull, bool $valueIsUndefined, ?string $alias = null): bool
    {
        if (($context[self::SKIP_UNINITIALIZED_VALUES] ?? false) && $valueIsUndefined) {
            return false;
        }

        if (($context[self::SKIP_NULL_VALUES] ?? false) && !$valueIsUndefined && $valueIsNull()) {
            return false;
        }

        if (($context[self::IGNORED_ATTRIBUTES] ?? false) && (\in_array($attribute, $context[self::IGNORED_ATTRIBUTES], true) || (null !== $alias && \in_array($alias, $context[self::IGNORED_ATTRIBUTES], true)))) {
            return false;
        }

        if (!($context[self::ALLOWED_ATTRIBUTES] ?? false)) {
            return true;
        }

        return \in_array($attribute, $context[self::ALLOWED_ATTRIBUTES], true) // current field is allowed
            || isset($context[self::ALLOWED_ATTRIBUTES][$attribute]) // some nested fields are allowed
            || (null !== $alias && (\in_array($alias, $context[self::ALLOWED_ATTRIBUTES], true) || isset($context[self::ALLOWED_ATTRIBUTES][$alias])))
        ;
    }

    /**
     * Whether a value read through a getter is undefined because the getter accesses an uninitialized typed property.
     *
     * The getter is only called when the `skip_uninitialized_values` option is set, as the value is otherwise never
     * considered undefined.
     *
     * @param MapperContextArray $context
     * @param \Closure(): mixed  $read
     *
     * @internal
     */
    public static function isUninitializedValue(array $context, \Closure $read): bool
    {
        if (!($context[self::SKIP_UNINITIALIZED_VALUES] ?? false)) {
            return false;
        }

        try {
            $read();
        } catch (\Error $e) {
            if (str_starts_with($e->getMessage(), 'Typed property') && str_ends_with($e->getMessage(), 'must not be accessed before initialization')) {
                return true;
            }

            throw $e;
        }

        return false;
    }

    /**
     * Clone context with a incremented depth.
     *
     * @param MapperContextArray $context
     *
     * @return MapperContextArray
     */
    public static function withIncrementedDepth(array $context): array
    {
        $context[self::DEPTH] = $context[self::DEPTH] ?? 0;
        ++$context[self::DEPTH];

        return $context;
    }

    /**
     * Check wether an argument exist for the constructor for a specific class.
     *
     * @param MapperContextArray $context
     */
    public static function hasConstructorArgument(array $context, string $class, string $key): bool
    {
        return \array_key_exists($key, $context[self::CONSTRUCTOR_ARGUMENTS][$class] ?? []);
    }

    /**
     * Get constructor argument for a specific class.
     *
     * @param MapperContextArray $context
     */
    public static function getConstructorArgument(array $context, string $class, string $key): mixed
    {
        return $context[self::CONSTRUCTOR_ARGUMENTS][$class][$key] ?? null;
    }

    /**
     * Create a new context, and reload attribute mapping for it.
     *
     * The nested attributes are looked up by the attribute name, then by its alias: the PHP property name when
     * denormalizing a renamed key.
     *
     * @param MapperContextArray $context
     *
     * @return MapperContextArray
     */
    public static function withNewContext(array $context, string $attribute, mixed $deepObjectToPopulate = null, ?string $alias = null): array
    {
        $context[self::TARGET_TO_POPULATE] = $deepObjectToPopulate;

        if (!($context[self::ALLOWED_ATTRIBUTES] ?? false) && !($context[self::IGNORED_ATTRIBUTES] ?? false)) {
            return $context;
        }

        if (($context[self::IGNORED_ATTRIBUTES] ?? false) && null !== $ignoredAttributes = self::nestedAttributes($context[self::IGNORED_ATTRIBUTES], $attribute, $alias)) {
            $context[self::IGNORED_ATTRIBUTES] = $ignoredAttributes;
        }

        if (($context[self::ALLOWED_ATTRIBUTES] ?? false) && null !== $allowedAttributes = self::nestedAttributes($context[self::ALLOWED_ATTRIBUTES], $attribute, $alias)) {
            $context[self::ALLOWED_ATTRIBUTES] = $allowedAttributes;
        } else {
            unset($context[self::ALLOWED_ATTRIBUTES]);
        }

        return $context;
    }

    /**
     * @param array<array<string>|string> $attributes
     *
     * @return array<string>|null
     */
    private static function nestedAttributes(array $attributes, string $attribute, ?string $alias): ?array
    {
        if (\is_array($attributes[$attribute] ?? null)) {
            return $attributes[$attribute];
        }

        if (null !== $alias && \is_array($attributes[$alias] ?? null)) {
            return $attributes[$alias];
        }

        return null;
    }

    /**
     * @param MapperContextArray $context
     */
    public static function getForcedTimezone(array $context): ?\DateTimeZone
    {
        $timezone = $context[self::DATETIME_FORCE_TIMEZONE] ?? null;

        if (null === $timezone) {
            return null;
        }

        try {
            return new \DateTimeZone($timezone);
        } catch (\Exception $e) {
            throw new InvalidArgumentException("Invalid timezone \"$timezone\" passed to automapper context.", previous: $e);
        }
    }

    /**
     * @param MapperContextArray $context
     */
    public static function getTimezone(array $context): ?\DateTimeZone
    {
        $timezone = $context[self::DATETIME_TIMEZONE] ?? null;

        if (null === $timezone || $timezone instanceof \DateTimeZone) {
            return $timezone;
        }

        try {
            return new \DateTimeZone($timezone);
        } catch (\Exception $e) {
            throw new InvalidArgumentException("Invalid timezone \"$timezone\" passed to automapper context.", previous: $e);
        }
    }

    /**
     * Convert the date time to the timezone of the context, if any, without modifying the given instance.
     *
     * @param MapperContextArray $context
     */
    public static function withTimezone(\DateTimeInterface $dateTime, array $context): \DateTimeInterface
    {
        $timezone = self::getTimezone($context);

        if (null === $timezone) {
            return $dateTime;
        }

        return \DateTimeImmutable::createFromInterface($dateTime)->setTimezone($timezone);
    }

    /**
     * @param array{lazy_mapping?: bool} $context
     */
    public static function shouldLazyLoad(array $context): bool
    {
        return $context[self::LAZY_MAPPING] ?? false;
    }

    /**
     * @param array{stream?: bool} $context
     */
    public static function shouldStream(array $context): bool
    {
        return $context[self::STREAM] ?? false;
    }
}

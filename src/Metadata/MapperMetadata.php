<?php

declare(strict_types=1);

namespace AutoMapper\Metadata;

use Composer\InstalledVersions;

class MapperMetadata
{
    /** @var class-string<object> */
    public string $className;

    /** @var \ReflectionClass<object>|null */
    public readonly ?\ReflectionClass $sourceReflectionClass;

    /** @var \ReflectionClass<object>|null */
    public readonly ?\ReflectionClass $targetReflectionClass;

    /**
     * Whether the source is read as a keyed array shape rather than a typed object. Resolved once
     * during metadata discovery: a `#[Mapper(arrayLike: ...)]` override, otherwise inferred.
     */
    public ?bool $sourceArrayLike = null;

    /**
     * Whether the target is built as a keyed array shape rather than a typed object. Resolved once
     * during metadata discovery: a `#[Mapper(arrayLike: ...)]` override, otherwise inferred.
     */
    public ?bool $targetArrayLike = null;

    /**
     * @param class-string<object>|'array' $source
     * @param class-string<object>|'array' $target
     */
    public function __construct(
        public string $source,
        public string $target,
        public bool $registered,
        private string $classPrefix = 'Mapper_',
        public ?string $dateTimeFormat = null,
    ) {
        if ((class_exists($this->source) || interface_exists($this->source)) && $this->source !== \stdClass::class) {
            $reflectionSource = new \ReflectionClass($this->source);
            $this->sourceReflectionClass = $reflectionSource;
        } else {
            $this->sourceReflectionClass = null;
        }

        if ((class_exists($this->target) || interface_exists($this->target)) && $this->target !== \stdClass::class) {
            $reflectionTarget = new \ReflectionClass($this->target);
            $this->targetReflectionClass = $reflectionTarget;
        } else {
            $this->targetReflectionClass = null;
        }

        /** @var class-string<object> $className */
        $className = \sprintf('%s%s_%s', $this->classPrefix, $this->formatSourceTarget($this->source, $this->sourceReflectionClass?->isAnonymous() ?? false), $this->formatSourceTarget($this->target, $this->targetReflectionClass?->isAnonymous() ?? false));
        $this->className = $className;
    }

    public function isJsonTarget(): bool
    {
        return 'json' === $this->target;
    }

    public function isJsonSource(): bool
    {
        return 'json' === $this->source;
    }

    /**
     * Whether the target is built by projecting the source (array shape) rather than hydrating a
     * class. `json` behaves like `array` here: it is the same object → array projection, only
     * serialized instead of assigned.
     *
     * Returns the value resolved during discovery ({@see $targetArrayLike}) when set, otherwise the
     * inferred default.
     */
    public function isTargetArrayLike(): bool
    {
        return $this->targetArrayLike ?? $this->inferTargetArrayLike();
    }

    /**
     * Whether the source is read as an array shape rather than an object. Returns the value resolved
     * during discovery ({@see $sourceArrayLike}) when set, otherwise the inferred default.
     */
    public function isSourceArrayLike(): bool
    {
        return $this->sourceArrayLike ?? $this->inferSourceArrayLike();
    }

    /**
     * The default array-like inference used when no `#[Mapper(arrayLike: ...)]` override is given.
     */
    public function inferTargetArrayLike(): bool
    {
        return \in_array($this->target, ['array', \stdClass::class, 'json'], true);
    }

    public function inferSourceArrayLike(): bool
    {
        return \in_array($this->source, ['array', \stdClass::class, 'json'], true);
    }

    public function getHash(): string
    {
        $hash = '';

        if ($reflection = $this->sourceReflectionClass) {
            if ($filename = $reflection->getFileName()) {
                $hash .= filemtime($filename);
            } else {
                $hash .= PHP_VERSION;
            }
        }

        if ($reflection = $this->targetReflectionClass) {
            if ($filename = $reflection->getFileName()) {
                $hash .= filemtime($filename);
            } else {
                $hash .= PHP_VERSION;
            }
        }

        $hash .= InstalledVersions::getVersion('jolicode/automapper');

        return $hash;
    }

    /**
     * The type of the source to use in the PHPDoc of the generated mapper.
     */
    public function getSourceDocType(): string
    {
        return $this->formatDocType($this->source, $this->sourceReflectionClass);
    }

    /**
     * The type of the target to use in the PHPDoc of the generated mapper.
     */
    public function getTargetDocType(): string
    {
        return $this->formatDocType($this->target, $this->targetReflectionClass);
    }

    /**
     * @param \ReflectionClass<object>|null $reflectionClass
     */
    private function formatDocType(string $name, ?\ReflectionClass $reflectionClass): string
    {
        if ('array' === $name) {
            return $name;
        }

        // An anonymous class cannot be referenced by name
        if ($reflectionClass?->isAnonymous()) {
            return 'object';
        }

        return '\\' . $name;
    }

    private function formatSourceTarget(string $name, bool $isAnonymous): string
    {
        if ($isAnonymous) {
            // The name of an anonymous class contains its file, line and position, which makes it unique and stable
            return 'Anonymous_' . hash('xxh128', $name);
        }

        return str_replace('\\', '_', $name);
    }
}

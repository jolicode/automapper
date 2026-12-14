<?php

declare(strict_types=1);

namespace AutoMapper\Event;

use AutoMapper\AttributeReference\Reference;
use AutoMapper\Metadata\MapperMetadata;
use AutoMapper\Transformer\TransformerInterface;

/**
 * @internal
 */
final class PropertyMetadataEvent
{
    /**
     * Other ways of mapping this property, each one selected by the groups of the context, e.g. the serialized
     * names and paths of the Serializer bound to some groups.
     *
     * Their conditions must exclude each other and this property: they all write the same value, only one of them
     * should be mapped.
     *
     * @var list<PropertyMetadataEvent>
     */
    public array $variants = [];

    /**
     * @param string[]|null                            $groups
     * @param string[]|null                            $requiredGroups groups of which at least one must be in the context, on top of the other groups checks
     * @param string[]|null                            $excludedGroups groups of which none must be in the context
     * @param array<string, array<string, mixed>>|null $context        options added to the context when mapping this property, by group (`*` for the ones applied whatever the groups)
     */
    public function __construct(
        public readonly MapperMetadata $mapperMetadata,
        public readonly SourcePropertyMetadata $source,
        public readonly TargetPropertyMetadata $target,
        public ?int $maxDepth = null,
        public ?TransformerInterface $transformer = null,
        public ?string $dateTimeFormat = null,
        public ?bool $ignored = null,
        public ?string $ignoreReason = null,
        public string|Reference|null $if = null,
        public ?array $groups = null,
        public ?bool $disableGroupsCheck = null,
        public int $priority = 0,
        public readonly bool $isFromDefaultExtractor = false,
        public ?bool $extractTypesFromGetter = null,
        public ?bool $identifier = null,
        /**
         * Whether the property comes from a #[Map] attribute of the Symfony ObjectMapper: several of these properties can
         * write the same target property, they are then all mapped in their order instead of the last one replacing the others.
         */
        public readonly bool $isFromObjectMapper = false,
        public ?array $requiredGroups = null,
        public ?array $excludedGroups = null,
        public ?array $context = null,
    ) {
    }

    /**
     * Creates a copy of this property, to be mapped as one of its variants.
     */
    public function createVariant(): self
    {
        return new self(
            mapperMetadata: $this->mapperMetadata,
            source: clone $this->source,
            target: clone $this->target,
            maxDepth: $this->maxDepth,
            transformer: $this->transformer,
            dateTimeFormat: $this->dateTimeFormat,
            ignored: $this->ignored,
            ignoreReason: $this->ignoreReason,
            if: $this->if,
            groups: $this->groups,
            disableGroupsCheck: $this->disableGroupsCheck,
            priority: $this->priority,
            isFromDefaultExtractor: $this->isFromDefaultExtractor,
            extractTypesFromGetter: $this->extractTypesFromGetter,
            identifier: $this->identifier,
            requiredGroups: $this->requiredGroups,
            excludedGroups: $this->excludedGroups,
            context: $this->context,
        );
    }
}

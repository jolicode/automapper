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
     * @param string[]|null $groups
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
    ) {
    }
}

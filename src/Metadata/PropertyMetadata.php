<?php

declare(strict_types=1);

namespace AutoMapper\Metadata;

use AutoMapper\AttributeReference\Reference;
use AutoMapper\Transformer\TransformerInterface;

/**
 * Source Property metadata.
 *
 * @author Joel Wurtz <jwurtz@jolicode.com>
 *
 * @internal
 */
final class PropertyMetadata
{
    /**
     * @param string[]|null                            $groups
     * @param string[]|null                            $requiredGroups groups of which at least one must be in the context, on top of the other groups checks
     * @param string[]|null                            $excludedGroups groups of which none must be in the context
     * @param array<string, array<string, mixed>>|null $context        options added to the context when mapping this property, by group (`*` for the ones applied whatever the groups)
     */
    public function __construct(
        public readonly SourcePropertyMetadata $source,
        public readonly TargetPropertyMetadata $target,
        public TransformerInterface $transformer,
        public bool $ignored = false,
        public string $ignoreReason = '',
        public ?int $maxDepth = null,
        public string|Reference|null $if = null,
        public ?array $groups = null,
        public ?bool $disableGroupsCheck = null,
        public bool $identifier = false,
        public ?array $requiredGroups = null,
        public ?array $excludedGroups = null,
        public ?array $context = null,
    ) {
    }
}

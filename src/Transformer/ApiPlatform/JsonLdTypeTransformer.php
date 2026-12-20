<?php

declare(strict_types=1);

namespace AutoMapper\Transformer\ApiPlatform;

use AutoMapper\Transformer\PropertyTransformer\PropertyTransformerInterface;

/**
 * The type of an output class: the one of the resource it is a view of in the operation being written, or else its own.
 */
final readonly class JsonLdTypeTransformer implements PropertyTransformerInterface
{
    /**
     * The computed value is the types of the class, and those of each view by item template.
     *
     * @param array{default: string|list<string>, views: array<string, string|list<string>>} $computed
     */
    public function transform(mixed $value, object|array $source, array $context, mixed $computed = null): mixed
    {
        if (!\is_array($computed)) {
            return null;
        }

        $itemUriTemplate = $context['item_uri_template'] ?? null;

        return (\is_string($itemUriTemplate) ? $computed['views'][$itemUriTemplate] ?? null : null) ?? $computed['default'] ?? null;
    }
}

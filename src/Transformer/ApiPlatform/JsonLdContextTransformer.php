<?php

declare(strict_types=1);

namespace AutoMapper\Transformer\ApiPlatform;

use ApiPlatform\JsonLd\AnonymousContextBuilderInterface;
use ApiPlatform\JsonLd\ContextBuilderInterface;
use ApiPlatform\Metadata\ResourceClassResolverInterface;
use AutoMapper\Transformer\PropertyTransformer\PropertyTransformerInterface;

final readonly class JsonLdContextTransformer implements PropertyTransformerInterface
{
    public function __construct(
        private ContextBuilderInterface $contextBuilder,
        private ResourceClassResolverInterface $resourceClassResolver,
    ) {
    }

    /**
     * The computed value is the resource class, or the class and the resource of each view by item template.
     *
     * @param string|array{default: string, views: array<string, string>}|null $computed
     */
    public function transform(mixed $value, object|array $source, array $context, mixed $computed = null): mixed
    {
        if (!\is_object($source)) {
            return null;
        }

        if (\is_array($computed)) {
            // the resource of the view being written, by its item template, or else the default one
            $itemUriTemplate = $context['item_uri_template'] ?? null;
            $computed = (\is_string($itemUriTemplate) ? $computed['views'][$itemUriTemplate] ?? null : null) ?? $computed['default'] ?? null;
        }

        // a computed resource class takes precedence, otherwise resolve it only when the source is a resource
        $resourceClass = \is_string($computed) ? $computed : ($this->resourceClassResolver->isResourceClass($source::class)
            ? $this->resourceClassResolver->getResourceClass($source)
            : null);

        if (null === $resourceClass) {
            if ($this->contextBuilder instanceof AnonymousContextBuilderInterface) {
                return $this->contextBuilder->getAnonymousResourceContext(
                    $source,
                    /* @phpstan-ignore-next-line */
                    ($context['output'] ?? []) + ['api_resource' => $context['api_resource'] ?? null]
                );
            }

            return null;
        }

        if (isset($context['jsonld_embed_context'])) {
            return $this->contextBuilder->getResourceContext($resourceClass);
        }

        return $this->contextBuilder->getResourceContextUri($resourceClass);
    }
}

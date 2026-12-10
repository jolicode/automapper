<?php

declare(strict_types=1);

namespace AutoMapper\Transformer\ApiPlatform;

use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Metadata\UrlGeneratorInterface;
use ApiPlatform\Metadata\Util\CompositeIdentifierParser;
use AutoMapper\Transformer\PropertyTransformer\PropertyTransformerInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

final readonly class JsonLdIdTransformer implements PropertyTransformerInterface
{
    private PropertyAccessorInterface $propertyAccessor;

    public function __construct(
        private IriConverterInterface $iriConverter,
        ?PropertyAccessorInterface $propertyAccessor = null,
    ) {
        $this->propertyAccessor = $propertyAccessor ?? PropertyAccess::createPropertyAccessor();
    }

    /**
     * @param array{class-string, array<string, array<string, string>>}|null $computed the resource class and its URI
     *                                                                                 variables read from the source,
     *                                                                                 when the source is an output DTO
     */
    public function transform(mixed $value, object|array $source, array $context, mixed $computed = null): mixed
    {
        if (\is_array($source)) {
            return null;
        }

        if (!\is_array($computed)) {
            return $this->iriConverter->getIriFromResource($source);
        }

        [$resourceClass, $uriVariablesProperties] = $computed;
        $uriVariables = [];

        foreach ($uriVariablesProperties as $parameterName => $properties) {
            $identifiers = [];

            foreach ($properties as $identifier => $property) {
                $identifiers[$identifier] = $this->propertyAccessor->getValue($source, $property);
            }

            $uriVariables[$parameterName] = 1 === \count($identifiers) ? reset($identifiers) : CompositeIdentifierParser::stringify($identifiers);
        }

        return $this->iriConverter->getIriFromResource($resourceClass, UrlGeneratorInterface::ABS_PATH, null, ['uri_variables' => $uriVariables]);
    }
}

<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Configuration;
use AutoMapper\Metadata\MapperMetadata;
use AutoMapper\Metadata\SourcePropertyMetadata;
use AutoMapper\Metadata\TargetPropertyMetadata;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\TypeIdentifier;

/**
 * Reduce array of type to only one type on source and target.
 *
 * @author Joel Wurtz <jwurtz@jolicode.com>
 *
 * @internal
 */
final class UniqueTypeTransformerFactory implements TransformerFactoryInterface, PrioritizedTransformerFactoryInterface, ChainTransformerFactoryAwareInterface
{
    use ChainTransformerFactoryAwareTrait;

    public function __construct(
        private readonly ?Configuration $configuration = null,
    ) {
    }

    public function getTransformer(SourcePropertyMetadata $source, TargetPropertyMetadata $target, MapperMetadata $mapperMetadata): ?TransformerInterface
    {
        if (null === $source->type) {
            return null;
        }

        if (!$target->type instanceof Type\UnionType) {
            return null;
        }

        if ($transformer = $this->getUnionTargetTransformer($source, $target, $mapperMetadata)) {
            return $transformer;
        }

        foreach ($target->type->getTypes() as $targetType) {
            $newTarget = $target->withType($targetType);
            $transformer = $this->chainTransformerFactory->getTransformer($source, $newTarget, $mapperMetadata);

            if (null !== $transformer) {
                return $transformer;
            }
        }

        return null;
    }

    /**
     * When a value that is not an object is mapped into a union of classes, the class cannot be guessed from the value
     * type: each class is tried in order until one of them can be created from the value.
     */
    private function getUnionTargetTransformer(SourcePropertyMetadata $source, TargetPropertyMetadata $target, MapperMetadata $mapperMetadata): ?TransformerInterface
    {
        if (!($this->configuration->unionTriesEachClass ?? false)) {
            return null;
        }

        if (null === $source->type || !$target->type instanceof Type\UnionType || $source->type->isIdentifiedBy(TypeIdentifier::OBJECT)) {
            return null;
        }

        $transformers = [];

        foreach ($target->type->getTypes() as $targetType) {
            if ($targetType->isIdentifiedBy(TypeIdentifier::NULL)) {
                continue;
            }

            if (!$targetType instanceof Type\ObjectType) {
                return null;
            }

            $transformer = $this->chainTransformerFactory->getTransformer($source, $target->withType($targetType), $mapperMetadata);

            if (!$transformer instanceof ObjectTransformer) {
                return null;
            }

            $transformers[] = $transformer;
        }

        if (\count($transformers) < 2) {
            return null;
        }

        return new UnionTargetTransformer($transformers);
    }

    public function getPriority(): int
    {
        return 8;
    }
}

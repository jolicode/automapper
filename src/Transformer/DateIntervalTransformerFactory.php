<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Metadata\MapperMetadata;
use AutoMapper\Metadata\SourcePropertyMetadata;
use AutoMapper\Metadata\TargetPropertyMetadata;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\TypeIdentifier;

/**
 * Maps a \DateInterval from and to its ISO 8601 duration string, like the Symfony serializer and
 * JsonStreamer do, and clones it when mapped to another \DateInterval.
 *
 * @internal
 */
final class DateIntervalTransformerFactory implements TransformerFactoryInterface, PrioritizedTransformerFactoryInterface
{
    public function getTransformer(SourcePropertyMetadata $source, TargetPropertyMetadata $target, MapperMetadata $mapperMetadata): ?TransformerInterface
    {
        // a \DateInterval is mutable: the target gets its own instance
        if ($this->isDateInterval($source->type) && $this->isDateInterval($target->type)) {
            return new CloneTransformer(\DateInterval::class);
        }

        if ($this->isDateInterval($source->type) && $target->type?->isIdentifiedBy(TypeIdentifier::STRING)) {
            return new DateIntervalToStringTransformer();
        }

        if ($this->isDateInterval($target->type) && $source->type?->isIdentifiedBy(TypeIdentifier::STRING)) {
            return new StringToDateIntervalTransformer();
        }

        return null;
    }

    private function isDateInterval(?Type $type): bool
    {
        return $type instanceof Type\ObjectType && is_a($type->getClassName(), \DateInterval::class, true);
    }

    public function getPriority(): int
    {
        return 32;
    }
}

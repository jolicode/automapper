<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Metadata\MapperMetadata;
use AutoMapper\Metadata\SourcePropertyMetadata;
use AutoMapper\Metadata\TargetPropertyMetadata;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\TypeIdentifier;

/**
 * Maps a \DateTimeZone from and to its name, like the Symfony serializer does, and copies it when
 * mapped to another \DateTimeZone.
 *
 * @internal
 */
final class DateTimeZoneTransformerFactory implements TransformerFactoryInterface, PrioritizedTransformerFactoryInterface
{
    public function getTransformer(SourcePropertyMetadata $source, TargetPropertyMetadata $target, MapperMetadata $mapperMetadata): ?TransformerInterface
    {
        // a \DateTimeZone is immutable: the instance is shared
        if ($this->isDateTimeZone($source->type) && $this->isDateTimeZone($target->type)) {
            return new CopyTransformer();
        }

        if ($this->isDateTimeZone($source->type) && $target->type?->isIdentifiedBy(TypeIdentifier::STRING)) {
            return new DateTimeZoneToStringTransformer();
        }

        if ($this->isDateTimeZone($target->type) && $source->type?->isIdentifiedBy(TypeIdentifier::STRING)) {
            return new StringToDateTimeZoneTransformer();
        }

        return null;
    }

    private function isDateTimeZone(?Type $type): bool
    {
        return $type instanceof Type\ObjectType && is_a($type->getClassName(), \DateTimeZone::class, true);
    }

    public function getPriority(): int
    {
        return 32;
    }
}

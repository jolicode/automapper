<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Metadata\MapperMetadata;
use AutoMapper\Metadata\SourcePropertyMetadata;
use AutoMapper\Metadata\TargetPropertyMetadata;
use Symfony\Component\TypeInfo\Type;

/**
 * Maps a \DateInterval from and to its ISO 8601 duration string, like the Symfony serializer and
 * JsonStreamer do.
 *
 * @internal
 */
final class DateIntervalTransformerFactory implements TransformerFactoryInterface, PrioritizedTransformerFactoryInterface
{
    public function getTransformer(SourcePropertyMetadata $source, TargetPropertyMetadata $target, MapperMetadata $mapperMetadata): ?TransformerInterface
    {
        $isSourceInterval = $this->isDateInterval($source->type);
        $isTargetInterval = $this->isDateInterval($target->type);

        // an interval to interval mapping keeps the existing behavior
        if ($isSourceInterval === $isTargetInterval) {
            return null;
        }

        if ($isSourceInterval) {
            return new DateIntervalToStringTransformer();
        }

        return new StringToDateIntervalTransformer();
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

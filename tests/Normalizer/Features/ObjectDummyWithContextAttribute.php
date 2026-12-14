<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Normalizer\Features;

use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;

final class ObjectDummyWithContextAttribute
{
    public function __construct(
        #[Context([DateTimeNormalizer::FORMAT_KEY => 'm-d-Y'])]
        #[SerializedName('property_with_serialized_name')]
        public \DateTimeImmutable $propertyWithSerializedName,
        #[Context([DateTimeNormalizer::FORMAT_KEY => 'm-d-Y'])]
        public \DateTimeImmutable $propertyWithoutSerializedName,
    ) {
    }
}

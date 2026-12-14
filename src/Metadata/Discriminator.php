<?php

declare(strict_types=1);

namespace AutoMapper\Metadata;

final readonly class Discriminator
{
    public function __construct(
        /** @var array<string, class-string> */
        public array $mapping,
        public ?string $propertyName = null,
        /** Type used when the discriminator property is missing from the source */
        public ?string $defaultType = null,
    ) {
    }
}

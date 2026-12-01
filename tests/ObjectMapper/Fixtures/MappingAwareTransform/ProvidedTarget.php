<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform;

class ProvidedTarget
{
    public function __construct(
        public string $mappingTarget,
    ) {
    }
}

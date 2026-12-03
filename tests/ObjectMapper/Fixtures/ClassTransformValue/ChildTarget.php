<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ClassTransformValue;

class ChildTarget
{
    public function __construct(
        public string $valueType,
        public string $sourceType = '',
        public string $targetType = '',
    ) {
    }
}

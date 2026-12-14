<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\Normalizer;

class ConstructorWithRequiredArgumentsDummy
{
    public function __construct(
        public int $foo,
        public int $bar,
        public int $baz,
    ) {
    }
}

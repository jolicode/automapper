<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\Normalizer;

class ThrowingGetterDummy
{
    public function getFoo(): string
    {
        throw new \Error('Unrelated error');
    }
}

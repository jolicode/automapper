<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\Numbers;

use AutoMapper\Tests\AutoMapperBuilder;
use PHPUnit\Framework\TestCase;

class HasNumbers
{
    public ?\BcMath\Number $bcmath = null;
    public ?\GMP $gmp = null;
}

class SwappedNumbers
{
    public ?\GMP $bcmath = null;
    public ?\BcMath\Number $gmp = null;
}

return (static function () {
    if (!class_exists(\BcMath\Number::class) || !class_exists(\GMP::class)) {
        TestCase::markTestSkipped('The bcmath and gmp extensions are required.');
    }

    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    $numbers = new HasNumbers();
    $numbers->bcmath = new \BcMath\Number('1.50');
    $numbers->gmp = new \GMP('42');

    yield 'object-to-array' => $autoMapper->map($numbers, 'array');

    yield 'array-to-object' => $autoMapper->map(['bcmath' => '1.50', 'gmp' => 42], HasNumbers::class);

    yield 'object-to-object' => $autoMapper->map($numbers, HasNumbers::class);

    // through the numeric string
    $numbers->bcmath = new \BcMath\Number('12');
    yield 'number-to-other-number' => $autoMapper->map($numbers, SwappedNumbers::class);
})();

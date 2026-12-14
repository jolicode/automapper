<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\Normalizer;

/**
 * @author Kévin Dunglas <dunglas@gmail.com>
 */
class ToBeProxyfiedDummy
{
    private $foo;

    public function setFoo($foo): void
    {
        $this->foo = $foo;
    }

    public function getFoo()
    {
        return $this->foo;
    }
}

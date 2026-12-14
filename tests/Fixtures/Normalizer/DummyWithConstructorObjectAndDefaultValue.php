<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\Normalizer;

use AutoMapper\Tests\Normalizer\Features\ObjectInner;

class DummyWithConstructorObjectAndDefaultValue
{
    private $foo;
    private $inner;

    public function __construct($foo = 'a', ?ObjectInner $inner = null)
    {
        $this->foo = $foo;
        $this->inner = $inner;
    }

    public function getFoo()
    {
        return $this->foo;
    }

    public function getInner()
    {
        return $this->inner;
    }
}

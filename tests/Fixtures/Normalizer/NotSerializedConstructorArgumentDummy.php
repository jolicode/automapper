<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\Normalizer;

class NotSerializedConstructorArgumentDummy
{
    private $bar;

    public function __construct($foo)
    {
    }

    public function getBar()
    {
        return $this->bar;
    }

    public function setBar($bar): void
    {
        $this->bar = $bar;
    }
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\Normalizer;

/**
 * @author Jérôme Desjardin <jewome62@gmail.com>
 */
class DeepObjectPopulateChildDummy
{
    public $foo;

    public $bar;

    // needed to have GetSetNormalizer consider this class as supported
    public function getFoo()
    {
        return $this->foo;
    }

    public function setFoo($foo): void
    {
        $this->foo = $foo;
    }

    public function setBar($bar): void
    {
        $this->bar = $bar;
    }
}

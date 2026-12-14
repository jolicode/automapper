<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Normalizer\Features;

class ObjectOuter
{
    public $foo;
    public $bar;
    private $inner;
    private $date;

    /**
     * @var array<int, ObjectInner>
     */
    private $inners;

    public function getFoo()
    {
        return $this->foo;
    }

    public function setFoo($foo): void
    {
        $this->foo = $foo;
    }

    public function getBar()
    {
        return $this->bar;
    }

    public function setBar($bar): void
    {
        $this->bar = $bar;
    }

    /**
     * @return ObjectInner
     */
    public function getInner()
    {
        return $this->inner;
    }

    public function setInner(ObjectInner $inner): void
    {
        $this->inner = $inner;
    }

    public function setDate(\DateTimeInterface $date): void
    {
        $this->date = $date;
    }

    public function getDate()
    {
        return $this->date;
    }

    public function setInners(array $inners): void
    {
        $this->inners = $inners;
    }

    public function getInners()
    {
        return $this->inners;
    }
}

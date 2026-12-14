<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\Normalizer;

use Symfony\Component\Serializer\Attribute\MaxDepth;

class MaxDepthRecursiveDummy
{
    public $name;

    #[MaxDepth(1)]
    public $linked;

    public function getName()
    {
        return $this->name;
    }

    public function getLinked()
    {
        return $this->linked;
    }
}

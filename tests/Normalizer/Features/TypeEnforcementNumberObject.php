<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Normalizer\Features;

class TypeEnforcementNumberObject
{
    /**
     * @var float
     */
    public $number;

    public function setNumber($number): void
    {
        $this->number = $number;
    }
}

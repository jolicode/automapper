<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\DiscriminatorMapType;

use Symfony\Component\Serializer\Attribute\DiscriminatorMapType;

#[DiscriminatorMapType('car', Vehicle::class)]
class Car extends Vehicle
{
    public int $wheels = 4;
}

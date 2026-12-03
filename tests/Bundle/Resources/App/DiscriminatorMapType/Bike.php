<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\DiscriminatorMapType;

use Symfony\Component\Serializer\Attribute\DiscriminatorMapType;

#[DiscriminatorMapType('bike', Vehicle::class)]
class Bike extends Vehicle
{
    public int $wheels = 2;
}

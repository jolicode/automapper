<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\DiscriminatorMapType;

use Symfony\Component\Serializer\Attribute\DiscriminatorMap;

/**
 * The discriminator map is only filled by the child classes, registered as services so the serializer finds them.
 */
#[DiscriminatorMap(typeProperty: 'kind')]
abstract class Vehicle
{
    public int $wheels = 0;
}

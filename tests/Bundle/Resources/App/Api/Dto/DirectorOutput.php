<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\Api\Dto;

use AutoMapper\Attribute\Mapper;
use AutoMapper\Tests\Bundle\Resources\App\Api\Entity\Director;

#[Mapper(source: Director::class, target: 'array')]
class DirectorOutput
{
    public int $id;

    public string $name;
}

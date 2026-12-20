<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\Api\Dto;

use ApiPlatform\Metadata\ApiProperty;
use AutoMapper\Attribute\Mapper;

#[Mapper(target: 'array')]
class ShowCard
{
    #[ApiProperty(identifier: true)]
    public int $id;

    public string $title;
}

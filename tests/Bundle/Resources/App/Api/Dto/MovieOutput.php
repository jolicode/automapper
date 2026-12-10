<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\Api\Dto;

use ApiPlatform\Metadata\ApiProperty;
use AutoMapper\Attribute\Mapper;

#[Mapper(target: 'array')]
class MovieOutput
{
    #[ApiProperty(identifier: true)]
    public int $reference;

    public string $title;

    public ?DirectorOutput $director = null;
}

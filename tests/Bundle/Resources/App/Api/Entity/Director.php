<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\Api\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use AutoMapper\Tests\Bundle\Resources\App\Api\Provider\MovieProvider;

#[ApiResource(operations: [new Get(provider: MovieProvider::class)])]
class Director
{
    public ?int $id = null;

    public string $name = '';
}

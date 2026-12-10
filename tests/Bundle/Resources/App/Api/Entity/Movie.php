<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\Api\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use AutoMapper\Tests\Bundle\Resources\App\Api\Dto\MovieOutput;
use AutoMapper\Tests\Bundle\Resources\App\Api\Provider\MovieProvider;

#[ApiResource(
    types: ['https://schema.org/Movie'],
    operations: [new Get(), new GetCollection()],
    output: MovieOutput::class,
    provider: MovieProvider::class,
)]
class Movie
{
    public ?int $id = null;

    public string $title = '';

    public ?Director $director = null;
}

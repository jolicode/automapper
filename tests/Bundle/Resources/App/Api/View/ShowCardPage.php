<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\Api\View;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use AutoMapper\Tests\Bundle\Resources\App\Api\Dto\ShowCard;
use AutoMapper\Tests\Bundle\Resources\App\Api\Provider\ShowProvider;

/**
 * Item operations returning the same output class: a view of the Show resource, as its canonical template resolves to
 * the item operation of Show, and a blank node. Item operations have a canonical template since API Platform 5.1.
 */
#[ApiResource(operations: [
    new Get(uriTemplate: '/shows/{id}/card', output: ShowCard::class, canonicalUriTemplate: '/shows/{id}', provider: ShowProvider::class),
    new Get(uriTemplate: '/shows/{id}/summary', output: ShowCard::class, provider: ShowProvider::class),
])]
class ShowCardPage
{
    public ?int $id = null;
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\Api\View;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use AutoMapper\Tests\Bundle\Resources\App\Api\Dto\ShowCard;
use AutoMapper\Tests\Bundle\Resources\App\Api\Provider\ShowProvider;

/**
 * An item operation returning a view of the Show resource: its canonical template resolves to the item operation of
 * Show. Item operations have a canonical template since API Platform 5.1.
 */
#[ApiResource(operations: [
    new Get(uriTemplate: '/shows/{id}/card', output: ShowCard::class, canonicalUriTemplate: '/shows/{id}', provider: ShowProvider::class),
])]
class ShowCardPage
{
    public ?int $id = null;
}

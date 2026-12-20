<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\Api\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use AutoMapper\Tests\Bundle\Resources\App\Api\Dto\ShowCard;
use AutoMapper\Tests\Bundle\Resources\App\Api\Provider\ShowProvider;

/**
 * A resource with an output DTO that is a view of it: the item template of the operation resolves to the item
 * operation of the resource. The item operation with a view is in App/Api/View, for API Platform 5.1 and above.
 */
#[ApiResource(
    types: ['https://schema.org/TVSeries'],
    operations: [
        new Get(uriTemplate: '/shows/{id}'),
        new GetCollection(uriTemplate: '/show-cards', output: ShowCard::class, itemUriTemplate: '/shows/{id}'),
    ],
    provider: ShowProvider::class,
)]
class Show
{
    public ?int $id = null;
    public string $title = '';
}

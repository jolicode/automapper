<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\Api\Provider;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use AutoMapper\Tests\Bundle\Resources\App\Api\Dto\ShowCard;
use AutoMapper\Tests\Bundle\Resources\App\Api\Entity\Show;

/**
 * @implements ProviderInterface<object>
 */
class ShowProvider implements ProviderInterface
{
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if (ShowCard::class !== ($operation->getOutput()['class'] ?? null)) {
            $show = new Show();
            $show->id = 3;
            $show->title = 'Twin Peaks';

            return $show;
        }

        $card = new ShowCard();
        $card->id = 3;
        $card->title = 'Twin Peaks';

        return $operation instanceof CollectionOperationInterface ? [$card] : $card;
    }
}

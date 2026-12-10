<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\Api\Provider;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use AutoMapper\Tests\Bundle\Resources\App\Api\Dto\DirectorOutput;
use AutoMapper\Tests\Bundle\Resources\App\Api\Dto\MovieOutput;
use AutoMapper\Tests\Bundle\Resources\App\Api\Entity\Director;

class MovieProvider implements ProviderInterface
{
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if (Director::class === $operation->getClass()) {
            $director = new Director();
            $director->id = 7;
            $director->name = 'Agnès Varda';

            return $director;
        }

        $director = new DirectorOutput();
        $director->id = 7;
        $director->name = 'Agnès Varda';

        $movie = new MovieOutput();
        $movie->reference = 1;
        $movie->title = 'Cléo from 5 to 7';
        $movie->director = $director;

        if ($operation instanceof CollectionOperationInterface) {
            return [$movie];
        }

        return $movie;
    }
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\Entity;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedPath;

class Article
{
    #[Groups(['public', 'admin'])]
    #[SerializedPath('[meta][title]')]
    public string $title;

    #[Groups(['public', 'admin'])]
    public string $slug;
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App\Entity;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Attribute\SerializedPath;

/**
 * Serialized names and paths bound to groups require symfony/serializer 8.2.
 */
class ArticleWithGroupNames
{
    #[Groups(['public', 'admin'])]
    #[SerializedPath('[meta][title]')]
    public string $title;

    #[Groups(['public', 'admin'])]
    #[SerializedName('admin_slug', groups: 'admin')]
    public string $slug;
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures;

use Symfony\Component\Serializer\Attribute\SerializedPath;

class SerializedPathUser
{
    #[SerializedPath('[profile][name]')]
    public string $name = 'Jane';

    public int $age = 30;
}

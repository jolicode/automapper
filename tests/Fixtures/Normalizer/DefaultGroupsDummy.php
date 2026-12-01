<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\Normalizer;

use Symfony\Component\Serializer\Attribute\Groups;

class DefaultGroupsDummy
{
    public string $noGroup = 'noGroup';

    #[Groups(['custom'])]
    public string $customGroup = 'customGroup';

    #[Groups(['Default'])]
    public string $defaultGroup = 'defaultGroup';

    #[Groups(['DefaultGroupsDummy'])]
    public string $classGroup = 'classGroup';
}

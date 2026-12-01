<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\Normalizer;

use Symfony\Component\Serializer\Attribute\Groups;

class DefaultGroupsConferenceDummy
{
    public string $name = 'SymfonyCon';

    /** @var DefaultGroupsTalkDummy[] */
    #[Groups(['detail'])]
    public array $talks = [];
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\Normalizer;

use Symfony\Component\Serializer\Attribute\Groups;

class DefaultGroupsConferenceDummy
{
    public string $name = 'SymfonyCon';

    #[Groups(['detail'])]
    public array $talks = [];

    public function getName(): string
    {
        return $this->name;
    }

    public function getTalks(): array
    {
        return $this->talks;
    }
}

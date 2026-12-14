<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\WildcardGroup;

use AutoMapper\Attribute\MapTo;
use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\Groups;

class Foo
{
    #[Groups(['read'])]
    public string $read = 'read';

    #[Groups(['internal'])]
    public string $internal = 'internal';

    #[MapTo(target: 'array', groups: ['admin'])]
    public string $admin = 'admin';

    public string $ungrouped = 'ungrouped';
}

class Bar
{
    #[Groups(['read'])]
    public string $read = 'default';

    #[Groups(['internal'])]
    public string $internal = 'default';

    public string $ungrouped = 'default';
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    yield 'to-array' => $autoMapper->map(new Foo(), 'array', ['groups' => ['*']]);

    yield 'to-array-with-other-groups' => $autoMapper->map(new Foo(), 'array', ['groups' => ['other', '*']]);

    yield 'to-array-ignored-groups' => $autoMapper->map(new Foo(), 'array', ['groups' => ['*'], 'ignored_groups' => ['internal']]);

    $data = ['read' => 'read', 'internal' => 'internal', 'ungrouped' => 'ungrouped'];

    yield 'from-array' => $autoMapper->map($data, Bar::class, ['groups' => ['*']]);

    yield 'from-array-ignored-groups' => $autoMapper->map($data, Bar::class, ['groups' => ['*'], 'ignored_groups' => ['internal']]);
})();

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\IgnoredGroups;

use AutoMapper\Attribute\MapTo;
use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\Groups;

class Foo
{
    #[Groups(['read'])]
    public string $id = 'id';

    #[Groups(['read', 'internal'])]
    public string $secret = 'secret';

    #[Groups(['internal'])]
    public string $internal = 'internal';

    #[MapTo(target: 'array', groups: ['read', 'admin'])]
    public string $admin = 'admin';

    #[Groups(['internal'])]
    #[MapTo(target: 'array', groups: ['read'])]
    public string $overridden = 'overridden';

    public string $ungrouped = 'ungrouped';
}

class Bar
{
    #[Groups(['read'])]
    public string $id;

    #[Groups(['read', 'internal'])]
    public string $secret;
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    yield 'groups' => $autoMapper->map(new Foo(), 'array', ['groups' => ['read', 'internal'], 'ignored_groups' => ['internal']]);

    yield 'overridden-groups' => $autoMapper->map(new Foo(), 'array', ['groups' => ['read'], 'ignored_groups' => ['internal']]);

    yield 'map-to-groups' => $autoMapper->map(new Foo(), 'array', ['groups' => ['read'], 'ignored_groups' => ['admin']]);

    yield 'target-groups' => $autoMapper->map(['id' => 'id', 'secret' => 'secret'], Bar::class, ['groups' => ['read'], 'ignored_groups' => ['internal']]);
})();

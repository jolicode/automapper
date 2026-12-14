<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\IgnoredDefaultGroup;

use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\Groups;

class Foo
{
    public string $ungrouped = 'ungrouped';

    #[Groups(['g'])]
    public string $grouped = 'grouped';
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    yield 'groups' => $autoMapper->map(new Foo(), 'array', ['groups' => ['g', 'Default'], 'enable_default_groups' => true, 'ignored_groups' => ['Default']]);

    yield 'without-default-groups' => $autoMapper->map(new Foo(), 'array', ['groups' => ['g', 'Default'], 'ignored_groups' => ['Default']]);

    $autoMapper = AutoMapperBuilder::buildAutoMapper(classPrefix: 'IgnoredDefaultGroup_', ungroupedContextIncludesAllProperties: true);

    yield 'no-groups' => $autoMapper->map(new Foo(), 'array', ['enable_default_groups' => true, 'ignored_groups' => ['Default']]);

    yield 'class-name' => $autoMapper->map(new Foo(), 'array', ['enable_default_groups' => true, 'ignored_groups' => ['Foo']]);
})();

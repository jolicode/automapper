<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\AllowedAttributesSerializedName;

use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\SerializedName;

class Child
{
    #[SerializedName('child_name')]
    public ?string $childName = null;

    public ?string $other = null;
}

class Project
{
    #[SerializedName('subproject_id')]
    public ?int $subproject = null;

    public ?string $name = null;

    #[SerializedName('the_child')]
    public ?Child $child = null;
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    $data = [
        'subproject_id' => 1,
        'name' => 'foo',
        'the_child' => ['child_name' => 'bar', 'other' => 'baz'],
    ];

    yield 'allowed-php-name' => $autoMapper->map($data, Project::class, [MapperContext::ALLOWED_ATTRIBUTES => ['subproject']]);
    yield 'allowed-serialized-name' => $autoMapper->map($data, Project::class, [MapperContext::ALLOWED_ATTRIBUTES => ['subproject_id']]);
    yield 'ignored-php-name' => $autoMapper->map($data, Project::class, [MapperContext::IGNORED_ATTRIBUTES => ['subproject']]);
    yield 'ignored-serialized-name' => $autoMapper->map($data, Project::class, [MapperContext::IGNORED_ATTRIBUTES => ['subproject_id']]);
    yield 'allowed-nested-php-name' => $autoMapper->map($data, Project::class, [MapperContext::ALLOWED_ATTRIBUTES => ['child' => ['childName']]]);
    yield 'allowed-nested-serialized-name' => $autoMapper->map($data, Project::class, [MapperContext::ALLOWED_ATTRIBUTES => ['the_child' => ['child_name']]]);
    yield 'ignored-nested-php-name' => $autoMapper->map($data, Project::class, [MapperContext::IGNORED_ATTRIBUTES => ['child' => ['childName']]]);
    yield 'ignored-nested-serialized-name' => $autoMapper->map($data, Project::class, [MapperContext::IGNORED_ATTRIBUTES => ['the_child' => ['child_name']]]);
    yield 'normalize-allowed-php-name' => $autoMapper->map($autoMapper->map($data, Project::class), 'array', [MapperContext::ALLOWED_ATTRIBUTES => ['subproject', 'child' => ['childName']]]);
})();

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\ConstructorArgumentsContextFilters;

use AutoMapper\Exception\MissingConstructorArgumentsException;
use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\Groups;

class WithDefault
{
    public function __construct(
        public string $foo = 'a',
        public string $bar = 'b',
    ) {
    }
}

class WithNullable
{
    public function __construct(
        public ?string $foo,
        public string $bar,
    ) {
    }
}

class WithGroups
{
    public function __construct(
        #[Groups(['read'])]
        public string $bar,
        #[Groups(['internal'])]
        public string $foo = 'a',
        public string $ungrouped = 'u',
    ) {
    }
}

class WithRequired
{
    public function __construct(
        public string $foo,
        public string $bar,
        public string $baz,
    ) {
    }
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();
    $data = ['foo' => 'x', 'bar' => 'y'];

    yield 'attributes' => $autoMapper->map($data, WithDefault::class, [MapperContext::ALLOWED_ATTRIBUTES => ['bar']]);

    yield 'ignored-attributes' => $autoMapper->map($data, WithDefault::class, [MapperContext::IGNORED_ATTRIBUTES => ['foo']]);

    yield 'attributes-nullable' => $autoMapper->map($data, WithNullable::class, [MapperContext::ALLOWED_ATTRIBUTES => ['bar']]);

    yield 'attributes-default-constructor-argument' => $autoMapper->map($data, WithDefault::class, [
        MapperContext::ALLOWED_ATTRIBUTES => ['bar'],
        MapperContext::CONSTRUCTOR_ARGUMENTS => [WithDefault::class => ['foo' => 'from-context']],
    ]);

    $groupsData = ['foo' => 'x', 'bar' => 'y', 'ungrouped' => 'z'];

    yield 'groups' => $autoMapper->map($groupsData, WithGroups::class, [MapperContext::GROUPS => ['read']]);

    yield 'ignored-groups' => $autoMapper->map($groupsData, WithGroups::class, [MapperContext::GROUPS => ['read', 'internal'], MapperContext::IGNORED_GROUPS => ['internal']]);

    yield 'no-groups' => $autoMapper->map($groupsData, WithGroups::class);

    try {
        $autoMapper->map(['bar' => 'y'], WithRequired::class);
    } catch (MissingConstructorArgumentsException $e) {
        yield 'several-missing' => [
            'message' => $e->getMessage(),
            'missingArguments' => $e->missingArguments,
            'class' => $e->class,
        ];
    }

    try {
        $autoMapper->map(['foo' => 'x', 'bar' => 'y', 'baz' => 'z'], WithRequired::class, [MapperContext::IGNORED_ATTRIBUTES => ['foo', 'baz']]);
    } catch (MissingConstructorArgumentsException $e) {
        yield 'ignored-required' => [
            'message' => $e->getMessage(),
            'missingArguments' => $e->missingArguments,
            'class' => $e->class,
        ];
    }
})();

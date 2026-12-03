<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\DiscriminatorSharedClass;

use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\DiscriminatorMap;

#[DiscriminatorMap(typeProperty: 'type', mapping: [
    'cat' => Cat::class,
    'kitten' => Cat::class,
    'dog' => Dog::class,
])]
abstract class Pet
{
    public string $name = 'Tom';
}

class Cat extends Pet
{
    public function __construct(
        private string $type = 'cat',
    ) {
    }
}

class Dog extends Pet
{
}

class Owner
{
    /** @var Pet[] */
    public array $pets = [];
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper(discriminatorTypeFromObject: true);

    yield 'kitten' => $autoMapper->map(new Cat('kitten'), 'array');

    yield 'cat' => $autoMapper->map(new Cat('cat'), 'array');

    yield 'unknown-type' => $autoMapper->map(new Cat('lion'), 'array');

    $owner = new Owner();
    $owner->pets = [new Cat('kitten'), new Cat(), new Dog()];

    yield 'through-parent' => $autoMapper->map($owner, 'array');

    yield 'denormalize' => $autoMapper->map(['pets' => [['type' => 'kitten', 'name' => 'Felix'], ['type' => 'dog', 'name' => 'Rex']]], Owner::class);

    $autoMapper = AutoMapperBuilder::buildAutoMapper(classPrefix: 'DiscriminatorTypeFromObjectDisabled_', discriminatorTypeFromObject: false);

    yield 'disabled' => $autoMapper->map(new Cat('kitten'), 'array');
})();

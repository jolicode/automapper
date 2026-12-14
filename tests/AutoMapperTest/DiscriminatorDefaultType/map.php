<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\DiscriminatorDefaultType;

use AutoMapper\Attribute\Mapper;
use AutoMapper\Metadata\Discriminator;
use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\DiscriminatorMap;

#[DiscriminatorMap(typeProperty: 'type', mapping: [
    'cat' => Cat::class,
    'dog' => Dog::class,
], defaultType: 'cat')]
interface Animal
{
}

class Cat implements Animal
{
    public string $name;
}

class Dog implements Animal
{
    public string $name;
}

#[Mapper(source: 'array', discriminator: new Discriminator([
    'car' => Car::class,
    'bike' => Bike::class,
], propertyName: 'kind', defaultType: 'bike'))]
abstract class Vehicle
{
    public string $name;
}

class Car extends Vehicle
{
}

class Bike extends Vehicle
{
}

class Zoo
{
    /** @var list<Animal> */
    public array $animals = [];
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    yield 'without-type' => $autoMapper->map(['name' => 'Tom'], Animal::class);
    yield 'null-type' => $autoMapper->map(['type' => null, 'name' => 'Tom'], Animal::class);
    yield 'with-type' => $autoMapper->map(['type' => 'dog', 'name' => 'Rex'], Animal::class);
    yield 'nested' => $autoMapper->map(['animals' => [['name' => 'Tom'], ['type' => 'dog', 'name' => 'Rex']]], Zoo::class);
    yield 'mapper-attribute-without-type' => $autoMapper->map(['name' => 'BMX'], Vehicle::class);
    yield 'mapper-attribute-with-type' => $autoMapper->map(['kind' => 'car', 'name' => 'Clio'], Vehicle::class);
})();

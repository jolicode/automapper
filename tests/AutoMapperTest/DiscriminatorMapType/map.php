<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\DiscriminatorMapType;

use AutoMapper\Tests\AutoMapperBuilder;
use PHPUnit\Framework\Assert;
use Symfony\Component\Serializer\Attribute\DiscriminatorMap;
use Symfony\Component\Serializer\Attribute\DiscriminatorMapType;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactory;
use Symfony\Component\Serializer\Mapping\Loader\AttributeLoader;

if (!class_exists(DiscriminatorMapType::class)) {
    Assert::markTestSkipped('The #[DiscriminatorMapType] attribute requires Symfony 8.2.');
}

#[DiscriminatorMap(typeProperty: 'type')]
abstract class Pet
{
    public string $name = 'Tom';
}

#[DiscriminatorMapType('cat', Pet::class)]
class Cat extends Pet
{
}

#[DiscriminatorMapType('dog', Pet::class)]
class Dog extends Pet
{
}

#[DiscriminatorMap(typeProperty: 'kind', mapping: ['car' => Car::class])]
abstract class Vehicle
{
}

class Car extends Vehicle
{
    public int $wheels = 4;
}

#[DiscriminatorMapType('bike', Vehicle::class)]
class Bike extends Vehicle
{
    public int $wheels = 2;
}

class Owner
{
    /** @var Pet[] */
    public array $pets = [];

    /** @var Vehicle[] */
    public array $vehicles = [];
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper(classMetadataFactory: new ClassMetadataFactory(new AttributeLoader(discriminatorMapTypes: [
        Pet::class => ['cat' => Cat::class, 'dog' => Dog::class],
        Vehicle::class => ['bike' => Bike::class],
    ])));

    $owner = new Owner();
    $owner->pets = [new Cat(), new Dog()];
    $owner->vehicles = [new Car(), new Bike()];

    yield 'normalize' => $autoMapper->map($owner, 'array');

    yield 'denormalize' => $autoMapper->map([
        'pets' => [['type' => 'dog', 'name' => 'Rex'], ['type' => 'cat', 'name' => 'Felix']],
        'vehicles' => [['kind' => 'bike', 'wheels' => 3], ['kind' => 'car', 'wheels' => 6]],
    ], Owner::class);
})();

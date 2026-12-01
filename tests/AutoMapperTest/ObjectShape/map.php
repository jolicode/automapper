<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\ObjectShape;

use AutoMapper\Tests\AutoMapperBuilder;
use PHPUnit\Framework\Assert;
use Symfony\Component\TypeInfo\Type\ObjectShapeType;
use Symfony\Component\TypeInfo\TypeResolver\StringTypeResolver;

class Address
{
    public string $city;
}

class AddressDto
{
    public string $city;
}

class Dto
{
    /** @var object{name: string, age: int, nickname?: string, address: Address} */
    public object $profile;
}

class TargetDto
{
    /** @var object{name: string, age: int, nickname?: string, address: AddressDto} */
    public object $profile;
}

class QuotedKeyDto
{
    /** @var object{'zip-code': int} */
    public object $location;
}

class ArrayShapeDto
{
    /** @var array{name: string, age: int, nickname?: string, address: array{city: string}} */
    public array $profile;
}

return (static function () {
    if (!class_exists(ObjectShapeType::class)) {
        Assert::markTestSkipped('Object shapes require symfony/type-info >= 8.1.');
    }

    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    yield 'array-to-object' => $dto = $autoMapper->map([
        'profile' => ['name' => 'John', 'age' => '30', 'address' => ['city' => 'Lille']],
    ], Dto::class);

    yield 'object-to-array' => $autoMapper->map($dto, 'array');

    yield 'object-to-object' => $autoMapper->map($dto, TargetDto::class);

    yield 'object-to-array-shape' => $autoMapper->map($dto, ArrayShapeDto::class);

    $arrayShape = $autoMapper->map(['profile' => ['name' => 'Jane', 'age' => 25, 'nickname' => 'JJ', 'address' => ['city' => 'Paris']]], ArrayShapeDto::class);

    yield 'object-to-stdclass' => $autoMapper->map($dto, \stdClass::class);

    $source = new \stdClass();
    $source->profile = new \stdClass();
    $source->profile->name = 'Jack';
    $source->profile->age = '40';
    $source->profile->address = new \stdClass();
    $source->profile->address->city = 'Roubaix';

    yield 'stdclass-to-object' => $autoMapper->map($source, Dto::class);

    // Quoted keys are resolved without their quotes since symfony/type-info 8.2
    $quotedKeyType = (new StringTypeResolver())->resolve("object{'zip-code': int}");
    if ($quotedKeyType instanceof ObjectShapeType && isset($quotedKeyType->getShape()['zip-code'])) {
        yield 'quoted-key' => $autoMapper->map(['location' => ['zip-code' => '59000']], QuotedKeyDto::class);
    }

    yield 'array-shape-to-object-shape' => $autoMapper->map($arrayShape, Dto::class);
})();

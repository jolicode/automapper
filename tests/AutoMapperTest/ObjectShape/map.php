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

class NullableDto
{
    /** @var object{name: string, age: int}|null */
    public ?object $profile = null;
}

class Profile
{
    public string $name = 'Jo';
    public string $age = '5';
    public string $nickname;
    public string $extra = 'not in the shape';
    public Address $address;
}

class ClassSource
{
    public Profile $profile;
}

class StdClassSource
{
    public \stdClass $profile;
}

class ObjectSource
{
    public object $profile;
}

class MixedSource
{
    public mixed $profile;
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

    $profile = new Profile();
    $profile->address = new Address();
    $profile->address->city = 'Lens';

    // Field types are read from the Profile class, and the uninitialized optional "nickname" is skipped
    $classSource = new ClassSource();
    $classSource->profile = $profile;

    yield 'class-source' => $autoMapper->map($classSource, Dto::class);

    $profileWithNickname = clone $profile;
    $profileWithNickname->nickname = 'Joe';
    $classSource = new ClassSource();
    $classSource->profile = $profileWithNickname;

    yield 'class-source-with-optional' => $autoMapper->map($classSource, Dto::class);

    // Only the keys of the shape are kept, in a new \stdClass
    $objectSource = new ObjectSource();
    $objectSource->profile = $profile;

    yield 'object-source' => $autoMapper->map($objectSource, Dto::class);

    $json = json_decode('{"name": "Jill", "age": "33", "address": {"city": "Arras"}}');

    $stdClassSource = new StdClassSource();
    $stdClassSource->profile = $json;

    yield 'stdclass-source' => $autoMapper->map($stdClassSource, Dto::class);

    $mixedSource = new MixedSource();
    $mixedSource->profile = $json;

    yield 'mixed-source-with-stdclass' => $autoMapper->map($mixedSource, Dto::class);

    $mixedSource = new MixedSource();
    $mixedSource->profile = ['name' => 'Jim', 'age' => '44', 'nickname' => 'J', 'address' => ['city' => 'Douai']];

    yield 'mixed-source-with-array' => $autoMapper->map($mixedSource, Dto::class);

    yield 'nullable-null' => $autoMapper->map(['profile' => null], NullableDto::class);

    yield 'nullable-array' => $autoMapper->map(['profile' => ['name' => 'Jo', 'age' => '7']], NullableDto::class);

    yield 'nullable-object' => $autoMapper->map($classSource, NullableDto::class);
})();

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\SerializedPathDuplicate;

use AutoMapper\Exception\LogicException;
use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Attribute\SerializedPath;
use Symfony\Component\Serializer\Mapping\AttributeMetadata;

class SamePath
{
    #[SerializedPath('[one][two][three]')]
    public string $foo = 'foo';

    #[SerializedPath('[one][two][three]')]
    public string $bar = 'bar';

    public string $baz = 'baz';
}

class PathAndSerializedName
{
    #[SerializedPath('[contact]')]
    public string $email = 'jane@example.com';

    #[SerializedName('contact')]
    public string $phone = '0102030405';
}

class PathAndPropertyName
{
    #[SerializedPath('[phone]')]
    public string $email = 'jane@example.com';

    public string $phone = '0102030405';
}

class SamePathInDifferentGroups
{
    #[Groups(['email', 'phone'])]
    #[SerializedPath('[contact][value]', groups: 'email')]
    public string $email = 'jane@example.com';

    #[Groups(['email', 'phone'])]
    #[SerializedPath('[contact][value]', groups: 'phone')]
    public string $phone = '0102030405';
}

class SamePathInSameGroup
{
    #[Groups(['public', 'admin'])]
    #[SerializedPath('[contact][value]', groups: ['public', 'admin'])]
    public string $email = 'jane@example.com';

    #[Groups(['public', 'admin'])]
    #[SerializedPath('[contact][value]', groups: 'admin')]
    public string $phone = '0102030405';
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    $map = static function (callable $map): mixed {
        try {
            return $map();
        } catch (LogicException $e) {
            return $e->getMessage();
        }
    };

    yield 'same-path-object-to-array' => $map(static fn () => $autoMapper->map(new SamePath(), 'array'));
    yield 'same-path-array-to-object' => $map(static fn () => $autoMapper->map(['one' => ['two' => ['three' => 'value']]], SamePath::class));
    yield 'path-and-serialized-name' => $map(static fn () => $autoMapper->map(new PathAndSerializedName(), 'array'));
    yield 'path-and-property-name' => $map(static fn () => $autoMapper->map(new PathAndPropertyName(), 'array'));

    // serialized paths bound to groups, Symfony 8.2+
    if (method_exists(AttributeMetadata::class, 'getSerializedPaths')) {
        yield 'different-groups-email' => $map(static fn () => $autoMapper->map(new SamePathInDifferentGroups(), 'array', [MapperContext::GROUPS => ['email']]));
        yield 'different-groups-phone' => $map(static fn () => $autoMapper->map(new SamePathInDifferentGroups(), 'array', [MapperContext::GROUPS => ['phone']]));
        yield 'different-groups-array-to-object' => $map(static fn () => $autoMapper->map(['contact' => ['value' => 'value'], 'email' => 'email'], SamePathInDifferentGroups::class, [MapperContext::GROUPS => ['phone']]));
        yield 'same-group' => $map(static fn () => $autoMapper->map(new SamePathInSameGroup(), 'array', [MapperContext::GROUPS => ['public']]));
    }
})();

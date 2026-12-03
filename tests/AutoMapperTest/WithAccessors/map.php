<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\WithAccessors;

use AutoMapper\Tests\AutoMapperBuilder;
use PHPUnit\Framework\Assert;
use Symfony\Component\PropertyInfo\Attribute\WithAccessors;

class User
{
    #[WithAccessors(getter: 'fetchName', setter: 'assignName')]
    private string $name = '';

    /** @var list<string> */
    #[WithAccessors(getter: 'listTags', adder: 'tag', remover: 'untag')]
    private array $tags = [];

    /** @var list<string> */
    public array $calls = [];

    public function fetchName(): string
    {
        return $this->name;
    }

    public function assignName(string $name): void
    {
        $this->calls[] = 'assignName';
        $this->name = $name;
    }

    /**
     * @return list<string>
     */
    public function listTags(): array
    {
        return $this->tags;
    }

    public function tag(string $tag): void
    {
        $this->calls[] = 'tag';
        $this->tags[] = $tag;
    }

    public function untag(string $tag): void
    {
        $this->calls[] = 'untag';
        $this->tags = array_values(array_diff($this->tags, [$tag]));
    }
}

class UserDto
{
    public string $name;

    /** @var list<string> */
    public array $tags = [];
}

return (static function () {
    if (!class_exists(WithAccessors::class)) {
        Assert::markTestSkipped('The #[WithAccessors] attribute requires symfony/property-info >= 8.2.');
    }

    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    yield 'array-to-object' => $autoMapper->map(['name' => 'Jane', 'tags' => ['admin', 'editor']], User::class);

    $user = new User();
    $user->assignName('John');
    $user->tag('admin');

    yield 'object-to-array' => $autoMapper->map($user, 'array');

    yield 'object-to-object' => $autoMapper->map($user, UserDto::class);

    $existing = new User();
    $existing->tag('old');
    $existing->calls = [];

    yield 'array-to-existing-object' => $autoMapper->map(['tags' => ['new']], $existing);
})();

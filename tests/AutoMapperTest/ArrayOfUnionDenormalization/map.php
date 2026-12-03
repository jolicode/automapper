<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\ArrayOfUnionDenormalization;

use AutoMapper\Exception\MissingConstructorArgumentsException;
use AutoMapper\Tests\AutoMapperBuilder;

class Foo
{
    public function __construct(
        public readonly bool $foo,
    ) {
    }
}

class Bar
{
    public function __construct(
        public readonly bool $bar,
    ) {
    }
}

class UnionContainer
{
    public function __construct(
        public readonly Foo|Bar $fooOrBar,
    ) {
    }
}

class ArrayOfUnionContainer
{
    /** @param array<Foo|Bar> $items */
    public function __construct(
        public readonly array $items = [],
    ) {
    }
}

class NullableArrayOfUnionContainer
{
    /** @param array<Foo|Bar|null> $items */
    public function __construct(
        public readonly array $items = [],
    ) {
    }
}

class StringKeyedArrayOfUnionContainer
{
    /** @param array<string, Foo|Bar> $items */
    public function __construct(
        public readonly array $items = [],
    ) {
    }
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper(unionTriesEachClass: true);

    yield 'union-foo' => $autoMapper->map(['fooOrBar' => ['foo' => true]], UnionContainer::class);

    yield 'union-bar' => $autoMapper->map(['fooOrBar' => ['bar' => true]], UnionContainer::class);

    yield 'array' => $autoMapper->map(['items' => [['foo' => true], ['bar' => true], ['foo' => false]]], ArrayOfUnionContainer::class);

    yield 'nullable' => $autoMapper->map(['items' => [['foo' => true], null, ['bar' => false]]], NullableArrayOfUnionContainer::class);

    yield 'string-keyed' => $autoMapper->map(['items' => ['first' => ['foo' => true], 'second' => ['bar' => true]]], StringKeyedArrayOfUnionContainer::class);

    try {
        $autoMapper->map(['fooOrBar' => ['baz' => true]], UnionContainer::class);
    } catch (MissingConstructorArgumentsException $e) {
        // The error of the first class tried is reported
        yield 'no-class-matches' => $e->getMessage();
    }

    $autoMapper = AutoMapperBuilder::buildAutoMapper(classPrefix: 'UnionTriesEachClassDisabled_', unionTriesEachClass: false);

    yield 'disabled' => $autoMapper->map(['fooOrBar' => ['foo' => true, 'bar' => true]], UnionContainer::class);
})();

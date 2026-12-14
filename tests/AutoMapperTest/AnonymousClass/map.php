<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\AnonymousClass;

use AutoMapper\Attribute\MapTo;
use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;

class Base
{
    public string $foo = '';
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    $first = new class {
        public string $foo = '';
    };

    $second = new class {
        public int $bar = 0;
    };

    $withConstructor = new class('default') extends Base {
        public function __construct(
            public string $name,
        ) {
        }
    };

    $withCondition = new class {
        #[MapTo('array', if: 'shouldMap')]
        public string $foo = 'foo';

        public string $bar = 'bar';

        public static function shouldMap(object $source): bool
        {
            return 'bar' !== $source->bar;
        }
    };

    yield 'array-to-first' => $autoMapper->map(['foo' => 'foo', 'bar' => 1], $first::class);

    yield 'array-to-second' => $autoMapper->map(['foo' => 'foo', 'bar' => 1], $second::class);

    yield 'array-to-constructor' => $autoMapper->map(['foo' => 'foo', 'name' => 'name'], $withConstructor::class);

    $lazy = $autoMapper->map(['foo' => 'lazy'], $first::class, [MapperContext::LAZY_MAPPING => true]);

    yield 'array-to-first-lazy' => ['lazy' => (new \ReflectionClass($lazy))->isUninitializedLazyObject($lazy), 'foo' => $lazy->foo];

    yield 'first-to-array' => $autoMapper->map($first, 'array');

    yield 'second-to-array' => $autoMapper->map($second, 'array');

    yield 'condition-to-array' => $autoMapper->map($withCondition, 'array');

    yield 'target-to-populate' => $autoMapper->map(['foo' => 'populated'], $first);
})();

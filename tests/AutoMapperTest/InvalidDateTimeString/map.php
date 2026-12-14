<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\InvalidDateTimeString;

use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;

class Typed
{
    public \DateTimeImmutable $date;
}

class Untyped
{
    /** @var \DateTimeImmutable */
    public $date;
}

class Nullable
{
    public ?\DateTimeImmutable $date = null;
}

class Interval
{
    public \DateInterval $interval;
}

class IntervalAsString
{
    public string $interval = 'P1X';
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    $map = static function (array|object $source, string $target, array $context = []) use ($autoMapper) {
        try {
            return $autoMapper->map($source, $target, $context);
        } catch (\Throwable $th) {
            return $th;
        }
    };

    // a date string which does not match the format throws instead of assigning false
    yield 'typed' => $map(['date' => 'not a date'], Typed::class);
    yield 'untyped' => $map(['date' => 'not a date'], Untyped::class);
    yield 'with-format' => $map(['date' => '2021-01-01'], Typed::class, [MapperContext::DATETIME_FORMAT => 'd/m/Y']);
    yield 'empty-string' => $map(['date' => ''], Nullable::class);

    // null is kept on a nullable property
    yield 'null' => $map(['date' => null], Nullable::class);

    // an invalid duration string throws the same exception
    yield 'interval' => $map(new IntervalAsString(), Interval::class);
})();

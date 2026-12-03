<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\ContextFormats;

use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

class Formats
{
    public ?Uuid $uuid = null;
    public ?Ulid $ulid = null;
    public ?\DateTimeImmutable $date = null;
}

class Interval
{
    public ?\DateInterval $interval = null;
}

class IntervalAsString
{
    public ?string $interval = null;
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    $formats = new Formats();
    $formats->uuid = new Uuid('9dbee72c-ebe5-450e-843c-bb06ea7fd4be');
    $formats->ulid = new Ulid('01EXE87A54256F05N8P6SB2M9M');
    $formats->date = new \DateTimeImmutable('2026-03-11 17:00:00', new \DateTimeZone('UTC'));

    yield 'object-to-array' => $autoMapper->map($formats, 'array');

    yield 'object-to-array-with-formats' => $autoMapper->map($formats, 'array', [
        MapperContext::UID_FORMAT => 'base58',
        MapperContext::DATETIME_TIMEZONE => 'Europe/Paris',
    ]);

    // the forced timezone only applies when reading
    yield 'object-to-array-forced-timezone' => $autoMapper->map($formats, 'array', [
        MapperContext::DATETIME_FORCE_TIMEZONE => 'Europe/Paris',
    ]);

    yield 'array-to-object-timezone' => $autoMapper->map(
        ['date' => '2026-03-11 17:00:00'],
        Formats::class,
        [MapperContext::DATETIME_FORMAT => 'Y-m-d H:i:s', MapperContext::DATETIME_TIMEZONE => 'Europe/Paris'],
    )->date->format('Y-m-d H:i:s e');

    yield 'array-to-object-non-canonical-uid' => $autoMapper->map([
        'uuid' => $formats->uuid->toBase58(),
        'ulid' => $formats->ulid->toRfc4122(),
    ], Formats::class);

    $interval = new Interval();
    $interval->interval = new \DateInterval('P1Y2M3DT4H5M6S');

    // only to a string, the array mapping keeps its behavior
    yield 'interval-to-array' => $autoMapper->map($interval, 'array');
    yield 'interval-to-string' => $autoMapper->map($interval, IntervalAsString::class);
    yield 'interval-to-string-with-format' => $autoMapper->map($interval, IntervalAsString::class, [MapperContext::DATEINTERVAL_FORMAT => '%dD%hH']);

    $intervalAsString = new IntervalAsString();
    $intervalAsString->interval = '-P1DT2H';

    // the dump of a \DateInterval depends on the PHP version
    yield 'string-to-interval' => $autoMapper->map($intervalAsString, Interval::class)->interval->format('%R %yY %mM %dD %hH %iM %sS');
})();

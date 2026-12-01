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
    public ?\DateInterval $interval = null;
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    $formats = new Formats();
    $formats->uuid = new Uuid('9dbee72c-ebe5-450e-843c-bb06ea7fd4be');
    $formats->ulid = new Ulid('01EXE87A54256F05N8P6SB2M9M');
    $formats->date = new \DateTimeImmutable('2026-03-11 17:00:00', new \DateTimeZone('UTC'));
    $formats->interval = new \DateInterval('P1Y2M3DT4H5M6S');

    yield 'object-to-array' => $autoMapper->map($formats, 'array');

    yield 'object-to-array-with-formats' => $autoMapper->map($formats, 'array', [
        MapperContext::UID_FORMAT => 'base58',
        MapperContext::DATETIME_FORCE_TIMEZONE => 'Europe/Paris',
        MapperContext::DATEINTERVAL_FORMAT => '%dD%hH',
    ]);

    yield 'array-to-object' => $autoMapper->map([
        'uuid' => '9dbee72c-ebe5-450e-843c-bb06ea7fd4be',
        'ulid' => '01EXE87A54256F05N8P6SB2M9M',
    ], Formats::class);

    // the dump of a \DateInterval depends on the PHP version
    yield 'array-to-object-interval' => $autoMapper->map(['interval' => '-P1DT2H'], Formats::class)->interval->format('%R %yY %mM %dD %hH %iM %sS');

    yield 'array-to-object-non-canonical-uid' => $autoMapper->map([
        'uuid' => $formats->uuid->toBase58(),
        'ulid' => $formats->ulid->toRfc4122(),
    ], Formats::class);
})();

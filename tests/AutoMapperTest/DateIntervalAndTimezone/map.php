<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\DateIntervalAndTimezone;

use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;

class Schedule
{
    public \DateInterval $interval;
    public \DateTimeZone $timezone;
    public ?\DateInterval $nullableInterval = null;
    public ?\DateTimeZone $nullableTimezone = null;
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    $schedule = new Schedule();
    $schedule->interval = new \DateInterval('P1Y2M3DT4H5M6S');
    $schedule->interval->invert = 1;
    $schedule->timezone = new \DateTimeZone('Europe/Paris');

    yield 'object-to-array' => $autoMapper->map($schedule, 'array');
    yield 'object-to-array-with-format' => $autoMapper->map($schedule, 'array', [MapperContext::DATEINTERVAL_FORMAT => '%rP%dDT%hH']);

    $schedule->nullableInterval = new \DateInterval('PT30M');
    $schedule->nullableTimezone = new \DateTimeZone('+02:00');

    yield 'object-to-array-nullable' => $autoMapper->map($schedule, 'array');

    // the dump of a \DateInterval depends on the PHP version
    $describe = static fn (Schedule $schedule) => [
        'interval' => $schedule->interval->format('%R %yY %mM %dD %hH %iM %sS'),
        'timezone' => $schedule->timezone->getName(),
        'nullableInterval' => $schedule->nullableInterval?->format('%R %yY %mM %dD %hH %iM %sS'),
        'nullableTimezone' => $schedule->nullableTimezone?->getName(),
    ];

    yield 'array-to-object' => $describe($autoMapper->map([
        'interval' => '-P1Y2M3DT4H5M6S',
        'timezone' => 'Europe/Paris',
        'nullableInterval' => 'P0Y0M1DT0H0M0S',
        'nullableTimezone' => '+02:00',
    ], Schedule::class));

    yield 'array-to-object-null' => $describe($autoMapper->map([
        'interval' => 'P0Y0M0DT0H0M0S',
        'timezone' => 'UTC',
        'nullableInterval' => null,
        'nullableTimezone' => null,
    ], Schedule::class));

    yield 'array-to-object-with-format' => $describe($autoMapper->map([
        'interval' => '-P3DT4H',
        'timezone' => 'UTC',
    ], Schedule::class, [MapperContext::DATEINTERVAL_FORMAT => '%rP%dDT%hH']));

    yield 'array-to-object-with-signed-format' => $describe($autoMapper->map([
        'interval' => '+P3DT4H',
        'timezone' => 'UTC',
        'nullableInterval' => '-P1D',
        'nullableTimezone' => 'America/New_York',
    ], Schedule::class, [MapperContext::DATEINTERVAL_FORMAT => '%RP%dDT%hH']));

    yield 'array-to-object-interval-not-matching-format' => (static function () use ($autoMapper) {
        try {
            $autoMapper->map(['interval' => 'P1Y', 'timezone' => 'UTC'], Schedule::class, [MapperContext::DATEINTERVAL_FORMAT => '%rP%dDT%hH']);
        } catch (\Throwable $e) {
            return $e::class . ': ' . $e->getMessage();
        }

        return 'no exception';
    })();

    yield 'array-to-object-invalid-timezone' => (static function () use ($autoMapper) {
        try {
            $autoMapper->map(['interval' => 'P1D', 'timezone' => 'Not/AZone'], Schedule::class);
        } catch (\Throwable $e) {
            return $e->getMessage();
        }

        return 'no exception';
    })();

    // object to object: the interval is cloned, the immutable timezone is shared
    $copy = $autoMapper->map($schedule, Schedule::class);

    yield 'object-to-object' => [
        'sameInterval' => $copy->interval === $schedule->interval,
        'sameNullableInterval' => $copy->nullableInterval === $schedule->nullableInterval,
        'nullableInterval' => $copy->nullableInterval?->format('%R %yY %mM %dD %hH %iM %sS'),
        'nullableTimezone' => $copy->nullableTimezone?->getName(),
        'sameTimezone' => $copy->timezone === $schedule->timezone,
        'timezone' => $copy->timezone->getName(),
        'interval' => $copy->interval->format('%R %yY %mM %dD %hH %iM %sS'),
    ];
})();

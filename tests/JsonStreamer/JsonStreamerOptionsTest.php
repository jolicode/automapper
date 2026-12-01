<?php

declare(strict_types=1);

namespace AutoMapper\Tests\JsonStreamer;

use AutoMapper\JsonStreamer\JsonStreamReader;
use AutoMapper\JsonStreamer\JsonStreamWriter;
use AutoMapper\Tests\AutoMapperBuilder;
use AutoMapper\Tests\AutoMapperTestCase;
use AutoMapper\Tests\Fixtures\JsonStreamer\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\JsonStreamer\JsonStreamReader as FallbackJsonStreamReader;
use Symfony\Component\JsonStreamer\JsonStreamWriter as FallbackJsonStreamWriter;
use Symfony\Component\JsonStreamer\Transformer\UuidValueObjectTransformer;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

/**
 * @covers \AutoMapper\JsonStreamer\JsonStreamerOptions
 */
class JsonStreamerOptionsTest extends AutoMapperTestCase
{
    private static function event(): Event
    {
        $event = new Event();
        $event->id = new Uuid('9dbee72c-ebe5-450e-843c-bb06ea7fd4be');
        $event->ulid = new Ulid('01EXE87A54256F05N8P6SB2M9M');
        $event->startAt = new \DateTimeImmutable('2026-03-11 17:00:00', new \DateTimeZone('UTC'));
        $event->duration = new \DateInterval('P1DT2H');

        return $event;
    }

    public function testDefaultRepresentation(): void
    {
        $writer = new JsonStreamWriter(AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerOptionsDefault_'), FallbackJsonStreamWriter::create());

        self::assertJsonStringEqualsJsonString(
            '{"id":"9dbee72c-ebe5-450e-843c-bb06ea7fd4be","ulid":"01EXE87A54256F05N8P6SB2M9M","startAt":"2026-03-11T17:00:00+00:00","duration":"P0Y0M1DT2H0M0S"}',
            (string) $writer->write(self::event(), Type::object(Event::class)),
        );
    }

    public function testWriteWithOptions(): void
    {
        $writer = new JsonStreamWriter(AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerOptionsWrite_'), FallbackJsonStreamWriter::create());

        $json = (string) $writer->write(self::event(), Type::object(Event::class), [
            'date_time_format' => 'Y-m-d H:i:s',
            'date_time_timezone' => 'Europe/Paris',
            'date_interval_format' => 'P%dDT%hH',
            'uid_format' => 'base58',
        ]);

        self::assertJsonStringEqualsJsonString(
            '{"id":"' . self::event()->id->toBase58() . '","ulid":"' . self::event()->ulid->toBase58() . '","startAt":"2026-03-11 18:00:00","duration":"P1DT2H"}',
            $json,
        );
    }

    public function testReadWithOptions(): void
    {
        $autoMapper = AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerOptionsRead_');
        $writer = new JsonStreamWriter($autoMapper, FallbackJsonStreamWriter::create());
        $reader = new JsonStreamReader($autoMapper, FallbackJsonStreamReader::create());
        $options = ['date_time_format' => 'Y-m-d H:i:s', 'date_time_timezone' => new \DateTimeZone('Europe/Paris'), 'uid_format' => 'base58'];

        $json = (string) $writer->write(self::event(), Type::object(Event::class), $options);
        $event = $reader->read($json, Type::object(Event::class), $options);

        self::assertInstanceOf(Event::class, $event);
        // a non canonical uid is read with fromString(), which gives the versioned uuid class, as Symfony does
        self::assertTrue(self::event()->id->equals($event->id));
        self::assertEquals(self::event()->ulid, $event->ulid);
        self::assertSame('2026-03-11 18:00:00 Europe/Paris', $event->startAt->format('Y-m-d H:i:s e'));
        self::assertEquals(self::event()->duration, $event->duration);
    }

    public function testAutoMapperContextTakesPrecedence(): void
    {
        $writer = new JsonStreamWriter(AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerOptionsPrecedence_'), FallbackJsonStreamWriter::create());

        $json = (string) $writer->write(self::event(), Type::object(Event::class), ['date_time_format' => 'Y', 'datetime_format' => 'Y-m']);

        self::assertSame('2026-03', json_decode($json, true)['startAt']);
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideOptions')]
    public function testSameOutputAsSymfony(array $options): void
    {
        if (!class_exists(UuidValueObjectTransformer::class)) {
            self::markTestSkipped('These options are supported since Symfony 8.2.');
        }

        $writer = new JsonStreamWriter(AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerOptionsParity_'), FallbackJsonStreamWriter::create());

        self::assertJsonStringEqualsJsonString(
            (string) FallbackJsonStreamWriter::create()->write(self::event(), Type::object(Event::class), $options),
            (string) $writer->write(self::event(), Type::object(Event::class), $options),
        );
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function provideOptions(): iterable
    {
        yield 'default' => [[]];
        yield 'date time' => [['date_time_format' => \DateTimeInterface::ATOM, 'date_time_timezone' => 'America/New_York']];
        yield 'date interval' => [['date_interval_format' => '%rP%dDT%hH%iM']];
        yield 'canonical uid' => [['uid_format' => 'canonical']];
        yield 'rfc4122 uid' => [['uid_format' => 'rfc4122']];
        yield 'base32 uid' => [['uid_format' => 'base32']];
        yield 'base58 uid' => [['uid_format' => 'base58']];
    }
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\JsonStreamer;

use AutoMapper\Exception\InvalidArgumentException;
use AutoMapper\JsonStreamer\JsonStreamerOptions;
use AutoMapper\JsonStreamer\JsonStreamReader;
use AutoMapper\JsonStreamer\JsonStreamWriter;
use AutoMapper\MapperContext;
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

    public function testCallTimeOptionsWinOverDefaultOptions(): void
    {
        // whichever naming each side uses, the call time option wins
        self::assertSame('Y', JsonStreamerOptions::toMapperContext(['date_time_format' => 'Y'], ['datetime_format' => 'Y-m-d'])[MapperContext::DATETIME_FORMAT]);
        self::assertSame('Y', JsonStreamerOptions::toMapperContext(['datetime_format' => 'Y'], ['date_time_format' => 'Y-m-d'])[MapperContext::DATETIME_FORMAT]);
        self::assertSame('Y', JsonStreamerOptions::toMapperContext(['date_time_format' => 'Y'], ['date_time_format' => 'Y-m-d'])[MapperContext::DATETIME_FORMAT]);

        // and the default options apply otherwise
        self::assertSame('Y-m-d', JsonStreamerOptions::toMapperContext([], ['date_time_format' => 'Y-m-d'])[MapperContext::DATETIME_FORMAT]);
        self::assertSame('Europe/Paris', JsonStreamerOptions::toMapperContext(['date_time_format' => 'Y'], ['date_time_timezone' => 'Europe/Paris'])[MapperContext::DATETIME_TIMEZONE]);
    }

    public function testForcedTimezoneIsNotAppliedOnWrite(): void
    {
        $writer = new JsonStreamWriter(AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerOptionsForcedTimezone_'), FallbackJsonStreamWriter::create());

        $json = (string) $writer->write(self::event(), Type::object(Event::class), [MapperContext::DATETIME_FORCE_TIMEZONE => 'Europe/Paris']);

        self::assertSame('2026-03-11T17:00:00+00:00', json_decode($json, true)['startAt']);
    }

    public function testInvalidUidFormat(): void
    {
        $writer = new JsonStreamWriter(AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerOptionsInvalidUid_'), FallbackJsonStreamWriter::create());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The "base64" format is not valid.');

        iterator_to_array($writer->write(self::event(), Type::object(Event::class), ['uid_format' => 'base64']), false);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideInvalidIntervals(): iterable
    {
        yield 'malformed' => ['"P1X"', 'Cannot create a "DateInterval" from "P1X"'];
        yield 'not a string' => ['12', 'Cannot create a "DateInterval" from a value of type "int"'];
    }

    #[DataProvider('provideInvalidIntervals')]
    public function testInvalidInterval(string $interval, string $message): void
    {
        $reader = new JsonStreamReader(AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerOptionsInvalidInterval_'), FallbackJsonStreamReader::create());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $reader->read('{"duration":' . $interval . '}', Type::object(Event::class));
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
        yield 'date time zone object' => [['date_time_timezone' => new \DateTimeZone('Asia/Tokyo')]];
        yield 'date interval' => [['date_interval_format' => '%rP%dDT%hH%iM']];
        yield 'canonical uid' => [['uid_format' => 'canonical']];
        yield 'rfc4122 uid' => [['uid_format' => 'rfc4122']];
        yield 'base32 uid' => [['uid_format' => 'base32']];
        yield 'base58 uid' => [['uid_format' => 'base58']];
    }
}

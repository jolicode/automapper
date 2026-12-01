<?php

declare(strict_types=1);

namespace AutoMapper\Tests\JsonStreamer;

use AutoMapper\JsonStreamer\JsonStreamReader;
use AutoMapper\JsonStreamer\JsonStreamWriter;
use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;
use AutoMapper\Tests\AutoMapperTestCase;
use AutoMapper\Tests\Fixtures\HasDateTimeImmutable;
use Symfony\Component\JsonStreamer\JsonStreamReader as FallbackJsonStreamReader;
use Symfony\Component\JsonStreamer\JsonStreamWriter as FallbackJsonStreamWriter;
use Symfony\Component\TypeInfo\Type;

/**
 * @covers \AutoMapper\JsonStreamer\JsonStreamReader
 * @covers \AutoMapper\JsonStreamer\JsonStreamWriter
 */
class DefaultOptionsTest extends AutoMapperTestCase
{
    public function testDefaultOptionsAreAppliedUnlessOverridden(): void
    {
        $autoMapper = AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerDefaultOptions_');
        $defaultOptions = [MapperContext::DATETIME_FORMAT => 'Y-m-d'];
        $writer = new JsonStreamWriter($autoMapper, FallbackJsonStreamWriter::create(), defaultOptions: $defaultOptions);
        $reader = new JsonStreamReader($autoMapper, FallbackJsonStreamReader::create(), defaultOptions: $defaultOptions);

        $object = HasDateTimeImmutable::create();

        $write = static fn (mixed $data, Type $type, array $options = []): mixed => json_decode((string) $writer->write($data, $type, $options), true);

        self::assertSame('2024-01-01', $write($object, Type::object(HasDateTimeImmutable::class))['dateTime']);
        self::assertSame('2024-01-01', $write([$object], Type::list(Type::object(HasDateTimeImmutable::class)))[0]['dateTime']);
        self::assertSame('2024', $write($object, Type::object(HasDateTimeImmutable::class), [MapperContext::DATETIME_FORMAT => 'Y'])['dateTime']);

        $read = $reader->read('{"dateTime":"2024-01-01"}', Type::object(HasDateTimeImmutable::class));
        self::assertSame('2024-01-01', $read->dateTime->format('Y-m-d'));

        $read = $reader->read('{"dateTime":"2024"}', Type::object(HasDateTimeImmutable::class), [MapperContext::DATETIME_FORMAT => 'Y']);
        self::assertSame('2024', $read->dateTime->format('Y'));
    }
}

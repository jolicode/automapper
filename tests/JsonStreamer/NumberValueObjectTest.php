<?php

declare(strict_types=1);

namespace AutoMapper\Tests\JsonStreamer;

use AutoMapper\Exception\InvalidArgumentException;
use AutoMapper\JsonStreamer\JsonStreamReader;
use AutoMapper\JsonStreamer\JsonStreamWriter;
use AutoMapper\Tests\AutoMapperBuilder;
use AutoMapper\Tests\AutoMapperTestCase;
use AutoMapper\Tests\Fixtures\HasNumbers;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\JsonStreamer\JsonStreamReader as FallbackJsonStreamReader;
use Symfony\Component\JsonStreamer\JsonStreamWriter as FallbackJsonStreamWriter;
use Symfony\Component\JsonStreamer\Transformer\BcMathNumberValueObjectTransformer;
use Symfony\Component\TypeInfo\Type;

/**
 * @covers \AutoMapper\JsonStreamer\JsonStreamReader
 * @covers \AutoMapper\JsonStreamer\JsonStreamWriter
 */
class NumberValueObjectTest extends AutoMapperTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!class_exists(\BcMath\Number::class) || !class_exists(\GMP::class)) {
            self::markTestSkipped('The bcmath and gmp extensions are required.');
        }
    }

    public function testTopLevelNumbersAreDelegatedToTheFallback(): void
    {
        if (!class_exists(BcMathNumberValueObjectTransformer::class)) {
            self::markTestSkipped('Numbers are streamed as value objects since Symfony 8.2.');
        }

        $autoMapper = AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerNumber_');
        $writer = new JsonStreamWriter($autoMapper, FallbackJsonStreamWriter::create());
        $reader = new JsonStreamReader($autoMapper, FallbackJsonStreamReader::create());

        self::assertSame('"1.50"', (string) $writer->write(new \BcMath\Number('1.50'), Type::object(\BcMath\Number::class)));
        self::assertSame('"42"', (string) $writer->write(new \GMP('42'), Type::object(\GMP::class)));

        self::assertEquals(new \BcMath\Number('1.50'), $reader->read('"1.50"', Type::object(\BcMath\Number::class)));
        self::assertEquals(new \GMP('42'), $reader->read('"42"', Type::object(\GMP::class)));
    }

    public function testNestedNumbersAreStreamedAsStrings(): void
    {
        $autoMapper = AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerNestedNumber_');
        $writer = new JsonStreamWriter($autoMapper, FallbackJsonStreamWriter::create());
        $reader = new JsonStreamReader($autoMapper, FallbackJsonStreamReader::create());

        $numbers = new HasNumbers();
        $numbers->bcmath = new \BcMath\Number('1.50');
        $numbers->gmp = new \GMP('42');

        $json = (string) $writer->write($numbers, Type::object(HasNumbers::class));

        self::assertJsonStringEqualsJsonString('{"bcmath":"1.50","gmp":"42"}', $json);
        self::assertEquals($numbers, $reader->read($json, Type::object(HasNumbers::class)));

        $fromInt = $reader->read('{"bcmath":3,"gmp":7}', Type::object(HasNumbers::class));
        self::assertEquals(new \BcMath\Number(3), $fromInt->bcmath);
        self::assertEquals(new \GMP(7), $fromInt->gmp);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideInvalidNumbers(): iterable
    {
        yield 'float bcmath' => ['{"bcmath":1.5}', 'Cannot create a "BcMath\\Number" from a value of type "float"'];
        yield 'float gmp' => ['{"gmp":1.5}', 'Cannot create a "GMP" from a value of type "float"'];
        yield 'boolean' => ['{"gmp":true}', 'Cannot create a "GMP" from a value of type "bool"'];
        yield 'malformed bcmath' => ['{"bcmath":"abc"}', 'Cannot create a "BcMath\\Number" from "abc"'];
        yield 'malformed gmp' => ['{"gmp":"1.5"}', 'Cannot create a "GMP" from "1.5"'];
    }

    #[DataProvider('provideInvalidNumbers')]
    public function testInvalidNestedNumbersAreRejected(string $json, string $message): void
    {
        $autoMapper = AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerInvalidNumber_');
        $reader = new JsonStreamReader($autoMapper, FallbackJsonStreamReader::create());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $reader->read($json, Type::object(HasNumbers::class));
    }
}

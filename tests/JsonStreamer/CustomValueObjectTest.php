<?php

declare(strict_types=1);

namespace AutoMapper\Tests\JsonStreamer;

use AutoMapper\JsonStreamer\JsonStreamReader;
use AutoMapper\JsonStreamer\JsonStreamWriter;
use AutoMapper\JsonStreamer\ValueObjectPropertyTransformer;
use AutoMapper\Tests\AutoMapperBuilder;
use AutoMapper\Tests\AutoMapperTestCase;
use AutoMapper\Tests\Fixtures\JsonStreamer\Invoice;
use AutoMapper\Tests\Fixtures\JsonStreamer\InvoiceWithUnion;
use AutoMapper\Tests\Fixtures\JsonStreamer\Money;
use AutoMapper\Tests\Fixtures\JsonStreamer\MoneyValueObjectTransformer;
use Symfony\Component\JsonStreamer\JsonStreamReader as FallbackJsonStreamReader;
use Symfony\Component\JsonStreamer\JsonStreamWriter as FallbackJsonStreamWriter;
use Symfony\Component\JsonStreamer\Transformer\ValueObjectTransformerInterface;
use Symfony\Component\TypeInfo\Type;

/**
 * @covers \AutoMapper\JsonStreamer\JsonStreamReader
 * @covers \AutoMapper\JsonStreamer\JsonStreamWriter
 * @covers \AutoMapper\JsonStreamer\ValueObjectPropertyTransformer
 */
class CustomValueObjectTest extends AutoMapperTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!interface_exists(ValueObjectTransformerInterface::class)) {
            self::markTestSkipped('Value objects are supported by the JsonStreamer since Symfony 8.1.');
        }
    }

    public function testTopLevelValueObjectIsDelegatedToTheFallback(): void
    {
        $autoMapper = AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerCustomValueObject_');
        $transformers = [Money::class => new MoneyValueObjectTransformer()];
        $writer = new JsonStreamWriter($autoMapper, FallbackJsonStreamWriter::create($transformers), valueObjectClasses: [Money::class]);
        $reader = new JsonStreamReader($autoMapper, FallbackJsonStreamReader::create($transformers), valueObjectClasses: [Money::class]);

        self::assertSame('"10 EUR"', (string) $writer->write(new Money(10, 'EUR'), Type::object(Money::class)));
        self::assertSame('["10 EUR"]', (string) $writer->write([new Money(10, 'EUR')], Type::list(Type::object(Money::class))));

        self::assertEquals(new Money(10, 'EUR'), $reader->read('"10 EUR"', Type::object(Money::class)));
    }

    public function testNestedValueObjectIsStreamedByItsTransformer(): void
    {
        $autoMapper = AutoMapperBuilder::buildAutoMapper(
            classPrefix: 'JsonStreamerNestedCustomValueObject_',
            propertyTransformers: ['money' => new ValueObjectPropertyTransformer(new MoneyValueObjectTransformer(), Money::class)],
        );
        $writer = new JsonStreamWriter($autoMapper, FallbackJsonStreamWriter::create(), valueObjectClasses: [Money::class]);
        $reader = new JsonStreamReader($autoMapper, FallbackJsonStreamReader::create(), valueObjectClasses: [Money::class]);

        $invoice = new Invoice();
        $invoice->reference = 'F-1';
        $invoice->total = new Money(10, 'EUR');

        $json = (string) $writer->write($invoice, Type::object(Invoice::class));

        self::assertJsonStringEqualsJsonString('{"reference":"F-1","total":"10 EUR"}', $json);
        self::assertEquals($invoice, $reader->read($json, Type::object(Invoice::class)));

        $invoice->total = null;
        $json = (string) $writer->write($invoice, Type::object(Invoice::class));
        self::assertEquals($invoice, $reader->read($json, Type::object(Invoice::class)));

        // the other mappings are left untouched
        $invoice->total = new Money(10, 'EUR');
        self::assertSame(['amount' => 10, 'currency' => 'EUR'], $autoMapper->map($invoice, 'array')['total']);
    }

    public function testUnionWithValueObject(): void
    {
        $autoMapper = AutoMapperBuilder::buildAutoMapper(
            classPrefix: 'JsonStreamerUnionCustomValueObject_',
            propertyTransformers: ['money' => new ValueObjectPropertyTransformer(new MoneyValueObjectTransformer(), Money::class)],
        );
        $writer = new JsonStreamWriter($autoMapper, FallbackJsonStreamWriter::create(), valueObjectClasses: [Money::class]);
        $reader = new JsonStreamReader($autoMapper, FallbackJsonStreamReader::create(), valueObjectClasses: [Money::class]);

        // writing: only the value object is transformed
        $invoice = new InvoiceWithUnion();
        $invoice->total = 'plain';
        $invoice->discount = 5;
        self::assertJsonStringEqualsJsonString('{"total":"plain","discount":5}', (string) $writer->write($invoice, Type::object(InvoiceWithUnion::class)));

        $invoice->total = new Money(10, 'EUR');
        $invoice->discount = new Money(2, 'EUR');
        self::assertJsonStringEqualsJsonString('{"total":"10 EUR","discount":"2 EUR"}', (string) $writer->write($invoice, Type::object(InvoiceWithUnion::class)));

        // reading: like Symfony, a value of the stream type of the value object (string) is reverse transformed
        $read = $reader->read('{"total":"10 EUR","discount":5}', Type::object(InvoiceWithUnion::class));
        self::assertEquals(new Money(10, 'EUR'), $read->total);
        self::assertSame(5, $read->discount);

        $read = $reader->read('{"total":null,"discount":"2 EUR"}', Type::object(InvoiceWithUnion::class));
        self::assertNull($read->total);
        self::assertEquals(new Money(2, 'EUR'), $read->discount);
    }
}

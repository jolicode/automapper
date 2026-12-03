<?php

declare(strict_types=1);

namespace AutoMapper\Tests\JsonStreamer;

use AutoMapper\JsonStreamer\JsonStreamWriter;
use AutoMapper\Tests\AutoMapperBuilder;
use AutoMapper\Tests\AutoMapperTestCase;
use AutoMapper\Tests\Fixtures\SerializedPathUser;
use Symfony\Component\JsonStreamer\JsonStreamWriter as FallbackJsonStreamWriter;
use Symfony\Component\TypeInfo\Type;

/**
 * Serialized paths are not applied to JSON streams, the property is written under its own name.
 */
class SerializedPathTest extends AutoMapperTestCase
{
    public function testSerializedPathPropertyIsWrittenUnderItsName(): void
    {
        $writer = new JsonStreamWriter(
            AutoMapperBuilder::buildAutoMapper(classPrefix: 'JsonStreamerSerializedPath_'),
            FallbackJsonStreamWriter::create(),
        );

        $json = (string) $writer->write(new SerializedPathUser(), Type::object(SerializedPathUser::class));

        self::assertSame(['age' => 30, 'name' => 'Jane'], json_decode($json, true, flags: \JSON_THROW_ON_ERROR));
    }
}

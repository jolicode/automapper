<?php

declare(strict_types=1);

namespace AutoMapper\Tests;

use AutoMapper\Configuration;
use PHPUnit\Framework\TestCase;

class ConfigurationTest extends TestCase
{
    public function testFlagsDefaultToFalseWithADeprecation(): void
    {
        $deprecations = [];
        set_error_handler(static function (int $type, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, \E_USER_DEPRECATED);

        try {
            $configuration = new Configuration();
        } finally {
            restore_error_handler();
        }

        self::assertFalse($configuration->discriminatorTypeFromObject);
        self::assertContains('Since jolicode/automapper 10.4: Not setting the "discriminatorTypeFromObject" configuration option is deprecated, it defaults to false and will default to true in 11.0. Set it explicitly.', $deprecations);
        self::assertFalse($configuration->unionTriesEachClass);
        self::assertContains('Since jolicode/automapper 10.4: Not setting the "unionTriesEachClass" configuration option is deprecated, it defaults to false and will default to true in 11.0. Set it explicitly.', $deprecations);
        self::assertFalse($configuration->objectMapperNestedTransformReceivesSource);
        self::assertContains('Since jolicode/automapper 10.4: Not setting the "objectMapperNestedTransformReceivesSource" configuration option is deprecated, it defaults to false and will default to true in 11.0. Set it explicitly.', $deprecations);
        self::assertFalse($configuration->ungroupedContextIncludesAllProperties);
        self::assertContains('Since jolicode/automapper 10.4: Not setting the "ungroupedContextIncludesAllProperties" configuration option is deprecated, it defaults to false and will default to true in 11.0. Set it explicitly.', $deprecations);
    }

    public function testDiscriminatorTypeFromObjectCanBeEnabled(): void
    {
        self::assertTrue((new Configuration(discriminatorTypeFromObject: true, unionTriesEachClass: false, objectMapperNestedTransformReceivesSource: false, ungroupedContextIncludesAllProperties: false))->discriminatorTypeFromObject);
    }

    public function testUnionTriesEachClassCanBeEnabled(): void
    {
        self::assertTrue((new Configuration(discriminatorTypeFromObject: false, unionTriesEachClass: true, objectMapperNestedTransformReceivesSource: false, ungroupedContextIncludesAllProperties: false))->unionTriesEachClass);
    }

    public function testObjectMapperNestedTransformReceivesSourceCanBeEnabled(): void
    {
        self::assertTrue((new Configuration(discriminatorTypeFromObject: false, unionTriesEachClass: false, objectMapperNestedTransformReceivesSource: true, ungroupedContextIncludesAllProperties: false))->objectMapperNestedTransformReceivesSource);
    }

    public function testUngroupedContextIncludesAllPropertiesCanBeEnabled(): void
    {
        self::assertTrue((new Configuration(discriminatorTypeFromObject: false, unionTriesEachClass: false, objectMapperNestedTransformReceivesSource: false, ungroupedContextIncludesAllProperties: true))->ungroupedContextIncludesAllProperties);
    }

    public function testPropertiesAreSortedByNameByDefault(): void
    {
        self::assertFalse((new Configuration(discriminatorTypeFromObject: false, unionTriesEachClass: false, objectMapperNestedTransformReceivesSource: false, ungroupedContextIncludesAllProperties: false))->propertiesInDeclarationOrder);
    }
}

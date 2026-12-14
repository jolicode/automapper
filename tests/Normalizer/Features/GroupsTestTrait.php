<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Normalizer\Features;

use AutoMapper\Tests\Fixtures\Normalizer\DefaultGroupsConferenceDummy;
use AutoMapper\Tests\Fixtures\Normalizer\DefaultGroupsDummy;
use AutoMapper\Tests\Fixtures\Normalizer\DefaultGroupsTalkDummy;
use AutoMapper\Tests\Fixtures\Normalizer\GroupDummy;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Serializer;

/**
 * Test AbstractNormalizer::GROUPS.
 */
trait GroupsTestTrait
{
    abstract protected function getNormalizerForGroups(): NormalizerInterface;

    abstract protected function getDenormalizerForGroups(): DenormalizerInterface;

    public function testGroupsNormalize(): void
    {
        $normalizer = $this->getNormalizerForGroups();

        $obj = new GroupDummy();
        $obj->setFoo('foo');
        $obj->setBar('bar');
        $obj->setQuux('quux');
        $obj->setFooBar('fooBar');
        $obj->setSymfony('symfony');
        $obj->setKevin('kevin');
        $obj->setCoopTilleuls('coopTilleuls');

        $this->assertEquals([
            'bar' => 'bar',
        ], $normalizer->normalize($obj, null, ['groups' => ['c']]));

        $this->assertEquals([
            'symfony' => 'symfony',
            'foo' => 'foo',
            'fooBar' => 'fooBar',
            'bar' => 'bar',
            'kevin' => 'kevin',
            'coopTilleuls' => 'coopTilleuls',
        ], $normalizer->normalize($obj, null, ['groups' => ['a', 'c']]));
    }

    public function testGroupsDenormalize(): void
    {
        $normalizer = $this->getDenormalizerForGroups();

        $obj = new GroupDummy();
        $obj->setFoo('foo');

        $data = ['foo' => 'foo', 'bar' => 'bar'];

        $denormalized = $normalizer->denormalize(
            $data,
            GroupDummy::class,
            null,
            ['groups' => ['a']]
        );
        $this->assertEquals($obj, $denormalized);

        $obj->setBar('bar');

        $denormalized = $normalizer->denormalize(
            $data,
            GroupDummy::class,
            null,
            ['groups' => ['a', 'b']]
        );
        $this->assertEquals($obj, $denormalized);
    }

    public function testNormalizeNoPropertyInGroup(): void
    {
        $normalizer = $this->getNormalizerForGroups();

        $obj = new GroupDummy();
        $obj->setFoo('foo');

        $this->assertEquals([], $normalizer->normalize($obj, null, ['groups' => ['notExist']]));
    }

    public function testNormalizeWithDefaultGroups(): void
    {
        self::markTestSkipped('Not supported yet: no or empty groups including grouped properties, \'*\' group');

        $normalizer = $this->getNormalizerForGroups();

        $assertNormalizedProperties = function (array $expectedProperties, array $normalized): void {
            $actualProperties = array_keys($normalized);

            sort($expectedProperties);
            sort($actualProperties);

            $this->assertSame($expectedProperties, $actualProperties);
        };

        $assertNormalizedProperties(
            ['foo', 'fooBar', 'symfony', 'kevin', 'coopTilleuls'],
            $normalizer->normalize(new GroupDummy(), context: ['groups' => ['a']]),
        );

        $assertNormalizedProperties(
            ['bar', 'foo', 'fooBar', 'symfony', 'quux', 'default', 'className', 'kevin', 'coopTilleuls'],
            $normalizer->normalize(new GroupDummy()),
        );

        $assertNormalizedProperties(
            ['bar', 'foo', 'fooBar', 'symfony', 'quux', 'default', 'className', 'kevin', 'coopTilleuls'],
            $normalizer->normalize(new GroupDummy(), context: ['groups' => []]),
        );

        $assertNormalizedProperties(
            ['foo', 'bar', 'quux', 'fooBar', 'symfony', 'default', 'className', 'kevin', 'coopTilleuls'],
            $normalizer->normalize(new GroupDummy(), context: ['groups' => ['*']]),
        );

        $assertNormalizedProperties(
            ['default'],
            $normalizer->normalize(new GroupDummy(), context: ['groups' => ['Default']]),
        );

        $assertNormalizedProperties(
            ['className'],
            $normalizer->normalize(new GroupDummy(), context: ['groups' => ['GroupDummy']]),
        );

        $assertNormalizedProperties(
            ['foo', 'fooBar', 'symfony', 'kevin', 'coopTilleuls'],
            $normalizer->normalize(new GroupDummy(), context: [
                'enable_default_groups' => true,
                'groups' => ['a'],
            ]),
        );

        $assertNormalizedProperties(
            ['bar', 'foo', 'fooBar', 'symfony', 'quux', 'default', 'className', 'kevin', 'coopTilleuls'],
            $normalizer->normalize(new GroupDummy(), context: [
                'enable_default_groups' => true,
                'groups' => [],
            ]),
        );

        $assertNormalizedProperties(
            ['foo', 'bar', 'quux', 'fooBar', 'symfony', 'default', 'className', 'kevin', 'coopTilleuls'],
            $normalizer->normalize(new GroupDummy(), context: [
                'enable_default_groups' => true,
                'groups' => ['*'],
            ]),
        );

        $assertNormalizedProperties(
            ['default', 'className'],
            $normalizer->normalize(new GroupDummy(), context: [
                'enable_default_groups' => true,
                'groups' => ['Default'],
            ]),
        );

        $assertNormalizedProperties(
            ['default', 'className'],
            $normalizer->normalize(new GroupDummy(), context: [
                'enable_default_groups' => true,
                'groups' => ['GroupDummy'],
            ]),
        );
    }

    public function testNormalizeWithDefaultGroupsAndUngroupedProperty(): void
    {
        self::markTestSkipped('Not supported yet: empty groups including grouped properties');

        $normalizer = $this->getNormalizerForGroups();

        $assertNormalizedProperties = function (array $expectedProperties, array $normalized): void {
            $actualProperties = array_keys($normalized);

            sort($expectedProperties);
            sort($actualProperties);

            $this->assertSame($expectedProperties, $actualProperties);
        };

        // Ungrouped properties match Default and class-short-name groups when the flag is on.
        $assertNormalizedProperties(
            ['noGroup', 'defaultGroup', 'classGroup'],
            $normalizer->normalize(new DefaultGroupsDummy(), context: [
                'enable_default_groups' => true,
                'groups' => ['Default'],
            ]),
        );

        $assertNormalizedProperties(
            ['noGroup', 'defaultGroup', 'classGroup'],
            $normalizer->normalize(new DefaultGroupsDummy(), context: [
                'enable_default_groups' => true,
                'groups' => ['DefaultGroupsDummy'],
            ]),
        );

        // Custom groups alone exclude ungrouped properties even when the flag is on.
        $assertNormalizedProperties(
            ['customGroup'],
            $normalizer->normalize(new DefaultGroupsDummy(), context: [
                'enable_default_groups' => true,
                'groups' => ['custom'],
            ]),
        );

        $assertNormalizedProperties(
            ['noGroup', 'customGroup', 'defaultGroup', 'classGroup'],
            $normalizer->normalize(new DefaultGroupsDummy(), context: [
                'enable_default_groups' => true,
                'groups' => [],
            ]),
        );
    }

    public function testNormalizeWithDefaultGroupsAndCustomGroups(): void
    {
        $normalizer = $this->getNormalizerForGroups();

        $context = ['enable_default_groups' => true];

        $this->assertEqualsCanonicalizing(['noGroup', 'customGroup', 'defaultGroup', 'classGroup'], array_keys($normalizer->normalize(new DefaultGroupsDummy(), null, $context + ['groups' => ['Default', 'custom']])));
        $this->assertEqualsCanonicalizing(['noGroup', 'customGroup', 'defaultGroup', 'classGroup'], array_keys($normalizer->normalize(new DefaultGroupsDummy(), null, $context + ['groups' => ['DefaultGroupsDummy', 'custom']])));
    }

    public function testNormalizeNestedObjectsWithDefaultGroupsAndCustomGroups(): void
    {
        self::markTestSkipped('Known difference, see docs: untyped properties holding objects are not normalized');

        $normalizer = $this->getNormalizerForGroups();
        new Serializer([$normalizer]);

        $conference = new DefaultGroupsConferenceDummy();
        $conference->talks = [new DefaultGroupsTalkDummy()];

        $context = ['enable_default_groups' => true];

        $this->assertSame(['name' => 'SymfonyCon'], $normalizer->normalize($conference, null, $context + ['groups' => ['Default']]));
        $this->assertSame(['name' => 'SymfonyCon', 'talks' => [['title' => 'Keynote']]], $normalizer->normalize($conference, null, $context + ['groups' => ['Default', 'detail']]));
    }
}

<?php

declare(strict_types=1);

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace AutoMapper\Tests\Normalizer\Features;

use AutoMapper\Tests\Fixtures\Normalizer\DefaultGroupsConferenceDummy;
use AutoMapper\Tests\Fixtures\Normalizer\DefaultGroupsDummy;
use AutoMapper\Tests\Fixtures\Normalizer\DefaultGroupsTalkDummy;
use AutoMapper\Tests\Fixtures\Normalizer\GroupDummy;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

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

        $normalized = $normalizer->denormalize(
            $data,
            GroupDummy::class,
            null,
            ['groups' => ['a']]
        );
        $this->assertEquals($obj, $normalized);

        $obj->setBar('bar');

        $normalized = $normalizer->denormalize(
            $data,
            GroupDummy::class,
            null,
            ['groups' => ['a', 'b']]
        );
        $this->assertEquals($obj, $normalized);
    }

    public function testGroupsAsString(): void
    {
        $obj = new GroupDummy();
        $obj->setFoo('foo');
        $obj->setBar('bar');

        $this->assertEquals(['bar' => 'bar'], $this->getNormalizerForGroups()->normalize($obj, null, ['groups' => 'c']));

        $expected = new GroupDummy();
        $expected->setFoo('foo');

        $this->assertEquals($expected, $this->getDenormalizerForGroups()->denormalize(['foo' => 'foo', 'bar' => 'bar'], GroupDummy::class, null, ['groups' => 'a']));
    }

    public function testNormalizeNoPropertyInGroup(): void
    {
        $normalizer = $this->getNormalizerForGroups();

        $obj = new GroupDummy();
        $obj->setFoo('foo');

        $this->assertEquals([], $normalizer->normalize($obj, null, ['groups' => ['notExist']]));
    }

    public function testNormalizeWithIgnoredGroups(): void
    {
        $normalizer = $this->getNormalizerForGroups();

        $obj = new GroupDummy();
        $obj->setFoo('foo');
        $obj->setBar('bar');
        $obj->setFooBar('fooBar');

        $this->assertEquals([
            'bar' => 'bar',
        ], $normalizer->normalize($obj, null, ['groups' => ['a', 'c'], 'ignored_groups' => ['a']]));

        $normalized = $normalizer->normalize($obj, null, ['groups' => ['a', 'c'], 'ignored_groups' => 'b']);
        $this->assertSame('foo', $normalized['foo']);
        $this->assertArrayNotHasKey('bar', $normalized);
        $this->assertArrayNotHasKey('fooBar', $normalized);
    }

    public function testDenormalizeWithIgnoredGroups(): void
    {
        $normalizer = $this->getDenormalizerForGroups();

        $obj = new GroupDummy();
        $obj->setFoo('foo');

        $this->assertEquals($obj, $normalizer->denormalize(
            ['foo' => 'foo', 'bar' => 'bar', 'fooBar' => 'fooBar'],
            GroupDummy::class,
            null,
            ['groups' => ['a', 'b'], 'ignored_groups' => ['b']]
        ));
    }

    public function testNormalizeWithDefaultGroups(): void
    {
        $normalizer = $this->getNormalizerForGroups();

        // Without the option, ungrouped properties are not in the Default and class short name groups.
        $this->assertEqualsCanonicalizing(['defaultGroup'], array_keys($normalizer->normalize(new DefaultGroupsDummy(), null, ['groups' => ['Default']])));
        $this->assertEqualsCanonicalizing(['classGroup'], array_keys($normalizer->normalize(new DefaultGroupsDummy(), null, ['groups' => ['DefaultGroupsDummy']])));

        $context = ['enable_default_groups' => true];

        // Ungrouped properties match Default and class short name groups when the option is on.
        $this->assertEqualsCanonicalizing(['noGroup', 'defaultGroup', 'classGroup'], array_keys($normalizer->normalize(new DefaultGroupsDummy(), null, $context + ['groups' => ['Default']])));
        $this->assertEqualsCanonicalizing(['noGroup', 'defaultGroup', 'classGroup'], array_keys($normalizer->normalize(new DefaultGroupsDummy(), null, $context + ['groups' => ['DefaultGroupsDummy']])));

        // Custom groups alone exclude ungrouped properties even when the option is on.
        $this->assertEqualsCanonicalizing(['customGroup'], array_keys($normalizer->normalize(new DefaultGroupsDummy(), null, $context + ['groups' => ['custom']])));

        $this->assertEqualsCanonicalizing(['noGroup', 'customGroup', 'defaultGroup', 'classGroup'], array_keys($normalizer->normalize(new DefaultGroupsDummy(), null, $context + ['groups' => ['Default', 'custom']])));
        $this->assertEqualsCanonicalizing(['noGroup', 'customGroup', 'defaultGroup', 'classGroup'], array_keys($normalizer->normalize(new DefaultGroupsDummy(), null, $context + ['groups' => ['DefaultGroupsDummy', 'custom']])));
    }

    public function testNormalizeNestedObjectsWithDefaultGroups(): void
    {
        $normalizer = $this->getNormalizerForGroups();

        $conference = new DefaultGroupsConferenceDummy();
        $conference->talks = [new DefaultGroupsTalkDummy()];

        $context = ['enable_default_groups' => true];

        $this->assertSame(['name' => 'SymfonyCon'], $normalizer->normalize($conference, null, $context + ['groups' => ['Default']]));
        $this->assertSame(['name' => 'SymfonyCon', 'talks' => [['title' => 'Keynote']]], $normalizer->normalize($conference, null, $context + ['groups' => ['Default', 'detail']]));
    }

    public function testDenormalizeWithDefaultGroups(): void
    {
        $normalizer = $this->getDenormalizerForGroups();

        $data = ['noGroup' => 'a', 'customGroup' => 'b', 'defaultGroup' => 'c', 'classGroup' => 'd'];

        $expected = new DefaultGroupsDummy();
        $expected->noGroup = 'a';
        $expected->defaultGroup = 'c';
        $expected->classGroup = 'd';

        $this->assertEquals($expected, $normalizer->denormalize($data, DefaultGroupsDummy::class, null, ['enable_default_groups' => true, 'groups' => ['Default']]));

        $expected = new DefaultGroupsDummy();
        $expected->defaultGroup = 'c';

        $this->assertEquals($expected, $normalizer->denormalize($data, DefaultGroupsDummy::class, null, ['groups' => ['Default']]));
    }
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Normalizer\Features;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Test AbstractNormalizer::IGNORED_ATTRIBUTES.
 */
trait IgnoredAttributesTestTrait
{
    abstract protected function getNormalizerForIgnoredAttributes(): NormalizerInterface;

    abstract protected function getDenormalizerForIgnoredAttributes(): DenormalizerInterface;

    public function testIgnoredAttributesNormalize(): void
    {
        self::markTestSkipped('Known difference, see docs: phpdoc types are trusted, null is mapped to [] for @var array');

        $normalizer = $this->getNormalizerForIgnoredAttributes();

        $objectInner = new ObjectInner();
        $objectInner->foo = 'innerFoo';
        $objectInner->bar = 'innerBar';

        $objectOuter = new ObjectOuter();
        $objectOuter->foo = 'foo';
        $objectOuter->bar = 'bar';
        $objectOuter->setInner($objectInner);

        $context = ['ignored_attributes' => ['bar']];
        $this->assertEquals(
            [
                'foo' => 'foo',
                'inner' => ['foo' => 'innerFoo'],
                'date' => null,
                'inners' => null,
            ],
            $normalizer->normalize($objectOuter, null, $context)
        );

        $context = ['ignored_attributes' => ['foo', 'inner']];
        $this->assertEquals(
            [
                'bar' => 'bar',
                'date' => null,
                'inners' => null,
            ],
            $normalizer->normalize($objectOuter, null, $context)
        );
    }

    public function testIgnoredAttributesContextDenormalize(): void
    {
        $normalizer = $this->getDenormalizerForIgnoredAttributes();

        $objectOuter = new ObjectOuter();
        $objectOuter->bar = 'bar';

        $context = ['ignored_attributes' => ['foo', 'inner']];
        $this->assertEquals($objectOuter, $normalizer->denormalize(
            [
                'foo' => 'foo',
                'bar' => 'bar',
                'inner' => ['foo' => 'innerFoo', 'bar' => 'innerBar'],
            ], ObjectOuter::class, null, $context));
    }

    public function testIgnoredAttributesContextDenormalizeCaseVariants(): void
    {
        $normalizer = $this->getDenormalizerForIgnoredAttributes();

        $objectOuter = new ObjectOuter();
        $objectOuter->bar = 'bar';

        $context = ['ignored_attributes' => ['foo']];
        $this->assertEquals($objectOuter, $normalizer->denormalize(['FOO' => 'foo', 'Foo' => 'foo', 'bar' => 'bar'], ObjectOuter::class, null, $context));
    }

    public function testIgnoredAttributesContextDenormalizeInherit(): void
    {
        $normalizer = $this->getDenormalizerForIgnoredAttributes();

        $objectInner = new ObjectInner();
        $objectInner->foo = 'innerFoo';

        $objectOuter = new ObjectOuter();
        $objectOuter->foo = 'foo';
        $objectOuter->setInner($objectInner);

        $context = ['ignored_attributes' => ['bar']];
        $this->assertEquals($objectOuter, $normalizer->denormalize(
            [
                'foo' => 'foo',
                'bar' => 'bar',
                'inner' => ['foo' => 'innerFoo', 'bar' => 'innerBar'],
            ], ObjectOuter::class, null, $context));
    }
}

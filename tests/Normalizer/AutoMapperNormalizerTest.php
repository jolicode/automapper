<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Normalizer;

use AutoMapper\AutoMapperInterface;
use AutoMapper\AutoMapperRegistryInterface;
use AutoMapper\MapperContext;
use AutoMapper\MapperInterface;
use AutoMapper\Normalizer\AutoMapperNormalizer;
use AutoMapper\Tests\AutoMapperBuilder;
use AutoMapper\Tests\AutoMapperTestCase;
use AutoMapper\Tests\Fixtures;
use AutoMapper\Tests\Fixtures\Normalizer\DefaultGroupsDummy;
use AutoMapper\Tests\Fixtures\Normalizer\GroupDummy;
use AutoMapper\Tests\Fixtures\Normalizer\PopulateEntityDummy;
use AutoMapper\Tests\Fixtures\Normalizer\PopulateInputDummy;
use AutoMapper\Tests\Fixtures\ObjectWithDateTime;
use AutoMapper\Tests\Normalizer\Features\AttributesTestTrait;
use AutoMapper\Tests\Normalizer\Features\CacheableObjectAttributesTestTrait;
use AutoMapper\Tests\Normalizer\Features\CallbacksTestTrait;
use AutoMapper\Tests\Normalizer\Features\CircularReferenceDummy;
use AutoMapper\Tests\Normalizer\Features\CircularReferenceTestTrait;
use AutoMapper\Tests\Normalizer\Features\ConstructorArgumentsTestTrait;
use AutoMapper\Tests\Normalizer\Features\ContextMetadataTestTrait;
use AutoMapper\Tests\Normalizer\Features\FilterBoolTestTrait;
use AutoMapper\Tests\Normalizer\Features\GroupsTestTrait;
use AutoMapper\Tests\Normalizer\Features\IgnoredAttributesTestTrait;
use AutoMapper\Tests\Normalizer\Features\MaxDepthTestTrait;
use AutoMapper\Tests\Normalizer\Features\ObjectToPopulateTestTrait;
use AutoMapper\Tests\Normalizer\Features\SkipNullValuesTestTrait;
use AutoMapper\Tests\Normalizer\Features\SkipUninitializedValuesTestTrait;
use AutoMapper\Tests\Normalizer\Features\TypedPropertiesObject;
use AutoMapper\Tests\Normalizer\Features\TypedPropertiesObjectWithGetters;
use AutoMapper\Tests\Normalizer\Features\TypeEnforcementTestTrait;
use Symfony\Component\Serializer\NameConverter\NameConverterInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * @author Baptiste Leduc <baptiste.leduc@gmail.com>
 */
class AutoMapperNormalizerTest extends AutoMapperTestCase
{
    use AttributesTestTrait;
    use CacheableObjectAttributesTestTrait;
    use CallbacksTestTrait;
    use CircularReferenceTestTrait;
    use ConstructorArgumentsTestTrait;
    use ContextMetadataTestTrait;
    use FilterBoolTestTrait;
    use GroupsTestTrait;
    use IgnoredAttributesTestTrait;
    use MaxDepthTestTrait;
    use ObjectToPopulateTestTrait;
    use SkipNullValuesTestTrait;
    use SkipUninitializedValuesTestTrait;
    use TypeEnforcementTestTrait;

    protected AutoMapperNormalizer $normalizer;

    protected function setUp(): void
    {
        if (!interface_exists(NormalizerInterface::class)) {
            self::markTestSkipped('Symfony Serializer is required to run this test.');
        }

        parent::setUp();
        $this->autoMapper = AutoMapperBuilder::buildAutoMapper(mapPrivatePropertiesAndMethod: true);
        $this->normalizer = new AutoMapperNormalizer($this->autoMapper);
    }

    public function testNormalize(): void
    {
        $object = new Fixtures\User(1, 'Jack', 37);
        $expected = ['id' => 1, 'name' => 'Jack', 'age' => 37];

        $normalized = $this->normalizer->normalize($object);
        self::assertIsArray($normalized);
        self::assertEquals($expected['id'], $normalized['id']);
        self::assertEquals($expected['id'], $normalized['_id']);
        self::assertEquals($expected['name'], $normalized['name']);
        self::assertEquals($expected['age'], $normalized['age']);
    }

    public function testNormalizeNoDefaultProperties(): void
    {
        $object = new Fixtures\User(1, 'Jack', 37);
        $expected = ['id' => 1, 'name' => 'Jack', 'age' => 37];

        $normalizer = new AutoMapperNormalizer(AutoMapperBuilder::buildAutoMapper(
            mapPrivatePropertiesAndMethod: true,
            classPrefix: 'AutoMapperNoDefaultProperties_',
        ));
        $normalized = $normalizer->normalize($object);

        self::assertIsArray($normalized);
        self::assertEquals($expected['id'], $normalized['_id']);
        self::assertEquals($expected['name'], $normalized['name']);
        self::assertEquals($expected['age'], $normalized['age']);
    }

    public function testDenormalize(): void
    {
        $source = ['id' => 1, 'name' => 'Jack', 'age' => 37];

        /** @var Fixtures\User $denormalized */
        $denormalized = $this->normalizer->denormalize($source, Fixtures\User::class);
        self::assertInstanceOf(Fixtures\User::class, $denormalized);
        self::assertEquals($source['id'], $denormalized->getId());
        self::assertEquals($source['name'], $denormalized->name);
        self::assertEquals($source['age'], $denormalized->age);
    }

    public function testSupportsNormalization(): void
    {
        self::assertFalse($this->normalizer->supportsNormalization(['foo']));
        self::assertFalse($this->normalizer->supportsNormalization('{"foo":1}'));

        $iterator = new class implements \IteratorAggregate {
            public function getIterator(): \Traversable
            {
                yield 'id' => 1;
                yield 'name' => 'Jack';
                yield 'age' => 37;
            }
        };

        self::assertFalse($this->normalizer->supportsNormalization($iterator));

        $object = new Fixtures\User(1, 'Jack', 37);
        self::assertTrue($this->normalizer->supportsNormalization($object));

        $stdClass = new \stdClass();
        $stdClass->id = 1;
        $stdClass->name = 'Jack';
        $stdClass->age = 37;
        self::assertFalse($this->normalizer->supportsNormalization($stdClass));

        // value objects handled by dedicated symfony normalizers must not be claimed by AutoMapper
        self::assertFalse($this->normalizer->supportsNormalization(new \DateTimeImmutable()));
        self::assertFalse($this->normalizer->supportsNormalization(new \DateTime()));
        self::assertFalse($this->normalizer->supportsNormalization(new \DateInterval('P1D')));
        self::assertFalse($this->normalizer->supportsNormalization(new \DateTimeZone('UTC')));
        self::assertFalse($this->normalizer->supportsNormalization(Fixtures\AddressType::FLAT));
        self::assertFalse($this->normalizer->supportsNormalization(\Symfony\Component\Uid\Uuid::v4()));
    }

    public function testSupportsDenormalization(): void
    {
        self::assertFalse($this->normalizer->supportsDenormalization(['foo' => 1], 'array'));
        self::assertFalse($this->normalizer->supportsDenormalization(['foo' => 1], 'json'));

        $user = ['id' => 1, 'name' => 'Jack', 'age' => 37];
        self::assertTrue($this->normalizer->supportsDenormalization($user, Fixtures\User::class));
        self::assertTrue($this->normalizer->supportsDenormalization($user, \stdClass::class));

        // value objects handled by dedicated symfony normalizers must not be claimed by AutoMapper
        self::assertFalse($this->normalizer->supportsDenormalization('now', \DateTimeImmutable::class));
        self::assertFalse($this->normalizer->supportsDenormalization('now', \DateTimeInterface::class));
        self::assertFalse($this->normalizer->supportsDenormalization('flat', Fixtures\AddressType::class));
    }

    public function testDoesNotPreemptDedicatedNormalizers(): void
    {
        // a serializer stack where AutoMapper has a higher priority than the core normalizers
        $serializer = new \Symfony\Component\Serializer\Serializer([
            $this->normalizer,
            new DateTimeNormalizer(),
            new \Symfony\Component\Serializer\Normalizer\BackedEnumNormalizer(),
        ]);

        // the dedicated normalizers must win, AutoMapper must not produce a structure dump
        self::assertSame(
            '2021-01-01T00:00:00+00:00',
            $serializer->normalize(new \DateTimeImmutable('2021-01-01T00:00:00+00:00'))
        );
        self::assertSame('flat', $serializer->normalize(Fixtures\AddressType::FLAT));
    }

    public function testNormalizeWithNoReturnType(): void
    {
        $object = new Fixtures\UserWithYearOfBirth(1, 'Foo', 37);
        $expected = ['id' => 1, 'name' => 'Foo', 'age' => 37, 'yearOfBirth' => (((int) date('Y')) - 37)];

        $normalized = $this->normalizer->normalize($object, null, ['groups' => ['read']]);
        self::assertIsArray($normalized);
        self::assertEquals($expected['id'], $normalized['id']);
        self::assertEquals($expected['name'], $normalized['name']);
        self::assertEquals($expected['age'], $normalized['age']);
        self::assertEquals($expected['yearOfBirth'], $normalized['yearOfBirth']);
    }

    public function testItUsesSerializerContext(): void
    {
        $normalizer = new AutoMapperNormalizer(
            new class implements AutoMapperInterface, AutoMapperRegistryInterface {
                public function map(array|object|null $source, string|array|object $target, array $context = []): array|object|null
                {
                    return $context;
                }

                public function mapCollection(iterable $collection, string $target, array $context = []): array
                {
                    return $context;
                }

                public function getMapper(string $source, string $target): MapperInterface
                {
                    return new class implements MapperInterface {
                        public function &map($value, array $context = []): mixed
                        {
                            return $value;
                        }
                    };
                }

                public function hasMapper(string $source, string $target): bool
                {
                    return true;
                }
            }
        );

        $context = $normalizer->normalize(new Fixtures\User(1, 'Jack', 37), 'json', [
            AbstractNormalizer::GROUPS => ['foo'],
            AbstractNormalizer::ATTRIBUTES => ['foo'],
            AbstractNormalizer::IGNORED_ATTRIBUTES => ['foo'],
            AbstractNormalizer::OBJECT_TO_POPULATE => [],
            AbstractNormalizer::CIRCULAR_REFERENCE_LIMIT => 1,
            AbstractNormalizer::CIRCULAR_REFERENCE_HANDLER => 'circular-reference-handler',
            DateTimeNormalizer::FORMAT_KEY => 'Y-m-d',
            'custom-context' => 'some custom context',
            MapperContext::ALLOWED_ATTRIBUTES => 'some ignored context',
        ]);

        self::assertSame(['foo'], $context[MapperContext::GROUPS]);
        self::assertSame(['foo'], $context[MapperContext::ALLOWED_ATTRIBUTES]);
        self::assertSame(['foo'], $context[MapperContext::IGNORED_ATTRIBUTES]);
        self::assertSame([], $context[MapperContext::TARGET_TO_POPULATE]);
        self::assertSame(1, $context[MapperContext::CIRCULAR_REFERENCE_LIMIT]);
        self::assertIsCallable($context[MapperContext::CIRCULAR_REFERENCE_HANDLER]);
        self::assertSame('Y-m-d', $context[MapperContext::DATETIME_FORMAT]);
        self::assertSame('json', $context[MapperContext::NORMALIZER_FORMAT]);
        self::assertSame('some custom context', $context['custom-context']);

        $context = $normalizer->normalize(new Fixtures\User(1, 'Jack', 37), 'json', [
            AbstractNormalizer::OBJECT_TO_POPULATE => 'bad-object',
        ]);

        self::assertSame([
            MapperContext::NORMALIZER_FORMAT => 'json',
            MapperContext::CIRCULAR_REFERENCE_LIMIT => 1,
        ], $context);
    }

    public function testItUsesSerializerDateFormatBasedOnSerializerContext(): void
    {
        self::assertSame(
            ['dateTime' => '2021-01-01'],
            $this->normalizer->normalize(
                new ObjectWithDateTime(new \DateTimeImmutable('2021-01-01 12:00:00')),
                'json',
                [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d']
            )
        );

        self::assertEquals(
            new ObjectWithDateTime(new \DateTimeImmutable('2023-01-24 00:00:00')),
            $this->normalizer->denormalize(
                ['dateTime' => '24-01-2023'],
                ObjectWithDateTime::class,
                null,
                [MapperContext::DATETIME_FORMAT => '!d-m-Y']
            )
        );
    }

    public function testItUsesSerializerTimezoneBasedOnSerializerContext(): void
    {
        self::assertSame(
            ['dateTime' => '2021-01-01T13:00:00+01:00'],
            $this->normalizer->normalize(
                new ObjectWithDateTime(new \DateTimeImmutable('2021-01-01 12:00:00', new \DateTimeZone('UTC'))),
                'json',
                [DateTimeNormalizer::TIMEZONE_KEY => 'Europe/Paris']
            )
        );

        $object = $this->normalizer->denormalize(
            ['dateTime' => '2021-01-01 12:00:00'],
            ObjectWithDateTime::class,
            null,
            [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d H:i:s', DateTimeNormalizer::TIMEZONE_KEY => new \DateTimeZone('Europe/Paris')]
        );

        self::assertSame('2021-01-01 12:00:00 Europe/Paris', $object->dateTime->format('Y-m-d H:i:s e'));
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

    public function testNormalizeUngroupedPropertiesWithDefaultGroups(): void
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

    public function testObjectToPopulateOfAnotherClassIsIgnored(): void
    {
        $entity = new PopulateEntityDummy();

        $input = $this->getDenormalizerForObjectToPopulate()->denormalize(
            ['title' => 'updated'],
            PopulateInputDummy::class,
            null,
            ['object_to_populate' => $entity, 'deep_object_to_populate' => true]
        );

        $this->assertInstanceOf(PopulateInputDummy::class, $input);
        $this->assertSame('updated', $input->title);
        $this->assertSame('original', $entity->title);
    }

    protected function getNormalizerForAttributes(): NormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getDenormalizerForAttributes(): DenormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getObjectCollectionWithExpectedArray(): array
    {
        $typedPropsObject = new TypedPropertiesObject();
        $typedPropsObject->unInitialized = 'value2';

        $collection = [
            new TypedPropertiesObject(),
            $typedPropsObject,
            new TypedPropertiesObjectWithGetters(),
            (new TypedPropertiesObjectWithGetters())->setUninitialized('value2'),
        ];

        $expectedArrays = [
            ['initialized' => 'value', 'initialized2' => 'value'],
            ['unInitialized' => 'value2', 'initialized' => 'value', 'initialized2' => 'value'],
            ['initialized' => 'value', 'initialized2' => 'value'],
            ['unInitialized' => 'value2', 'initialized' => 'value', 'initialized2' => 'value'],
        ];

        return [$collection, $expectedArrays];
    }

    protected function getNormalizerForCacheableObjectAttributesTest(): NormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getNormalizerForCallbacks(): NormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getNormalizerForCallbacksWithPropertyTypeExtractor(): NormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getNormalizerForCircularReference(array $defaultContext): NormalizerInterface
    {
        if (!$defaultContext) {
            return $this->normalizer;
        }

        // the AutoMapper normalizer has no default context, merge it in the context like the ObjectNormalizer does
        return new readonly class($this->normalizer, $defaultContext) implements NormalizerInterface {
            public function __construct(
                private NormalizerInterface $normalizer,
                private array $defaultContext,
            ) {
            }

            public function normalize(mixed $data, ?string $format = null, array $context = []): array|string|int|float|bool|\ArrayObject|null
            {
                return $this->normalizer->normalize($data, $format, $context + $this->defaultContext);
            }

            public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
            {
                return $this->normalizer->supportsNormalization($data, $format, $context + $this->defaultContext);
            }

            public function getSupportedTypes(?string $format): array
            {
                return $this->normalizer->getSupportedTypes($format);
            }
        };
    }

    protected function getSelfReferencingModel()
    {
        return new CircularReferenceDummy();
    }

    protected function getDenormalizerForConstructArguments(): DenormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getNormalizerForContextMetadata(?NameConverterInterface $nameConverter = null): NormalizerInterface&DenormalizerInterface
    {
        if (null === $nameConverter) {
            return $this->normalizer;
        }

        return new AutoMapperNormalizer(AutoMapperBuilder::buildAutoMapper(
            mapPrivatePropertiesAndMethod: true,
            classPrefix: 'AutoMapperContextMetadata_',
            nameConverter: $nameConverter,
        ));
    }

    protected function getNormalizerForFilterBool(): DenormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getNormalizerForGroups(): NormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getDenormalizerForGroups(): DenormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getNormalizerForIgnoredAttributes(): NormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getDenormalizerForIgnoredAttributes(): DenormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getNormalizerForMaxDepth(): NormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getDenormalizerForObjectToPopulate(): DenormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getNormalizerForSkipNullValues(): NormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getNormalizerForSkipUninitializedValues(): NormalizerInterface
    {
        return $this->normalizer;
    }

    protected function getDenormalizerForTypeEnforcement(): DenormalizerInterface
    {
        return $this->normalizer;
    }
}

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

namespace AutoMapper\Tests\ObjectMapper;

use AutoMapper\AutoMapper;
use AutoMapper\Configuration;
use AutoMapper\ObjectMapper\ObjectMapper;
use AutoMapper\Tests\AutoMapperBuilder;
use AutoMapper\Tests\AutoMapperTestCase;
use AutoMapper\Tests\ObjectMapper\Fixtures\A;
use AutoMapper\Tests\ObjectMapper\Fixtures\B;
use AutoMapper\Tests\ObjectMapper\Fixtures\C;
use AutoMapper\Tests\ObjectMapper\Fixtures\ClassTransformValue\ChildSource as ClassTransformValueChildSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\ClassTransformValue\ChildTarget as ClassTransformValueChildTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ClassTransformValue\CollectionSource as ClassTransformValueCollectionSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\ClassTransformValue\CollectionTarget as ClassTransformValueCollectionTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ClassTransformValue\ParentSource as ClassTransformValueParentSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\ClassTransformValue\ParentTarget as ClassTransformValueParentTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ClassTransformValue\ValueTypeTransform;
use AutoMapper\Tests\ObjectMapper\Fixtures\ClassWithoutTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\D;
use AutoMapper\Tests\ObjectMapper\Fixtures\DeeperRecursion\Recursive;
use AutoMapper\Tests\ObjectMapper\Fixtures\DeeperRecursion\RecursiveDto;
use AutoMapper\Tests\ObjectMapper\Fixtures\DeeperRecursion\Relation;
use AutoMapper\Tests\ObjectMapper\Fixtures\DeeperRecursion\RelationDto;
use AutoMapper\Tests\ObjectMapper\Fixtures\DefaultLazy\OrderSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\DefaultLazy\OrderTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\DefaultLazy\UserSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\DefaultLazy\UserTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\DefaultValueStdClass\TargetDto;
use AutoMapper\Tests\ObjectMapper\Fixtures\EmbeddedMapping\Address;
use AutoMapper\Tests\ObjectMapper\Fixtures\EmbeddedMapping\User as UserEmbeddedMapping;
use AutoMapper\Tests\ObjectMapper\Fixtures\EmbeddedMapping\UserDto;
use AutoMapper\Tests\ObjectMapper\Fixtures\Flatten\TargetUser;
use AutoMapper\Tests\ObjectMapper\Fixtures\Flatten\User;
use AutoMapper\Tests\ObjectMapper\Fixtures\Flatten\UserProfile;
use AutoMapper\Tests\ObjectMapper\Fixtures\HydrateObject\SourceOnly;
use AutoMapper\Tests\ObjectMapper\Fixtures\InitializedConstructor\A as InitializedConstructorA;
use AutoMapper\Tests\ObjectMapper\Fixtures\InitializedConstructor\B as InitializedConstructorB;
use AutoMapper\Tests\ObjectMapper\Fixtures\InitializedConstructor\C as InitializedConstructorC;
use AutoMapper\Tests\ObjectMapper\Fixtures\InitializedConstructor\D as InitializedConstructorD;
use AutoMapper\Tests\ObjectMapper\Fixtures\InstanceCallback\A as InstanceCallbackA;
use AutoMapper\Tests\ObjectMapper\Fixtures\InstanceCallback\B as InstanceCallbackB;
use AutoMapper\Tests\ObjectMapper\Fixtures\InstanceCallbackWithArguments\A as InstanceCallbackWithArgumentsA;
use AutoMapper\Tests\ObjectMapper\Fixtures\InstanceCallbackWithArguments\B as InstanceCallbackWithArgumentsB;
use AutoMapper\Tests\ObjectMapper\Fixtures\LazyFoo;
use AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform\MappingAwareClassTransform;
use AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform\MappingAwareTransform;
use AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform\ProvidedSource as MappingAwareProvidedSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform\ProvidedTarget as MappingAwareProvidedTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform\Source as MappingAwareSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform\Target as MappingAwareTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform\TargetSideSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform\TargetSideTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\MapTargetToSource\A as MapTargetToSourceA;
use AutoMapper\Tests\ObjectMapper\Fixtures\MapTargetToSource\B as MapTargetToSourceB;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested\AddressSource as MergeNestedAddressSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested\ClashAddress as MergeNestedClashAddress;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested\ClashSource as MergeNestedClashSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested\ClashTarget as MergeNestedClashTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested\CtorAddress as MergeNestedCtorAddress;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested\CtorSource as MergeNestedCtorSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested\CtorTarget as MergeNestedCtorTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested\UserSource as MergeNestedUserSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeNested\UserTarget as MergeNestedUserTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeRepeatedMap\Contact as MergeRepeatedMapContact;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeRepeatedMap\Identity as MergeRepeatedMapIdentity;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeRepeatedMap\PromotedSource as MergeRepeatedMapPromotedSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeRepeatedMap\PromotedTarget as MergeRepeatedMapPromotedTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeRepeatedMap\Source as MergeRepeatedMapSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\MergeRepeatedMap\Target as MergeRepeatedMapTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\MultipleTargetProperty\A as MultipleTargetPropertyA;
use AutoMapper\Tests\ObjectMapper\Fixtures\MultipleTargetProperty\B as MultipleTargetPropertyB;
use AutoMapper\Tests\ObjectMapper\Fixtures\MultipleTargetProperty\C as MultipleTargetPropertyC;
use AutoMapper\Tests\ObjectMapper\Fixtures\MultipleTargets\A as MultipleTargetsA;
use AutoMapper\Tests\ObjectMapper\Fixtures\MultipleTargets\C as MultipleTargetsC;
use AutoMapper\Tests\ObjectMapper\Fixtures\MyProxy;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\AwareClassTransform;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\AwareTransform;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\CollectionTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\CollectionWithTargetClass;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\Cycle\Item as CycleItem;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\Cycle\Root as CycleRoot;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\Cycle\RootTarget as CycleRootTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\Item as ObjectMapperAwareItem;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\ItemTarget as ObjectMapperAwareItemTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\NestedProvidedSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\NestedProvidedTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\PlainItem;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\PlainItemTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\ProvidedSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\ProvidedTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\Source as ObjectMapperAwareSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\Target as ObjectMapperAwareTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\PartialInput\FinalInput;
use AutoMapper\Tests\ObjectMapper\Fixtures\PartialInput\PartialInput;
use AutoMapper\Tests\ObjectMapper\Fixtures\PromotedConstructor\Source as PromotedConstructorSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\PromotedConstructor\Target as PromotedConstructorTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\PromotedConstructorWithMetadata\Source as PromotedConstructorWithMetadataSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\PromotedConstructorWithMetadata\Target as PromotedConstructorWithMetadataTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ReadOnlyPromotedProperty\ReadOnlyPromotedPropertyA;
use AutoMapper\Tests\ObjectMapper\Fixtures\ReadOnlyPromotedProperty\ReadOnlyPromotedPropertyAMapped;
use AutoMapper\Tests\ObjectMapper\Fixtures\ReadOnlyPromotedProperty\ReadOnlyPromotedPropertyB;
use AutoMapper\Tests\ObjectMapper\Fixtures\ReadOnlyPromotedProperty\ReadOnlyPromotedPropertyBMapped;
use AutoMapper\Tests\ObjectMapper\Fixtures\Recursion\AB;
use AutoMapper\Tests\ObjectMapper\Fixtures\Recursion\Dto;
use AutoMapper\Tests\ObjectMapper\Fixtures\ReverseMap\OtherTarget as ReverseMapOtherTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ReverseMap\Source as ReverseMapSource;
use AutoMapper\Tests\ObjectMapper\Fixtures\ReverseMap\Target as ReverseMapTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ReverseMap\TransformedTarget as ReverseMapTransformedTarget;
use AutoMapper\Tests\ObjectMapper\Fixtures\ReverseMap\TransformedTargetTransform as ReverseMapTransformedTargetTransform;
use AutoMapper\Tests\ObjectMapper\Fixtures\ServiceLoadedValue\LoadedValueService;
use AutoMapper\Tests\ObjectMapper\Fixtures\ServiceLoadedValue\ServiceLoadedValueTransformer;
use AutoMapper\Tests\ObjectMapper\Fixtures\ServiceLoadedValue\ValueToMap;
use AutoMapper\Tests\ObjectMapper\Fixtures\ServiceLoadedValue\ValueToMapRelation;
use AutoMapper\Tests\ObjectMapper\Fixtures\ServiceLocator\A as ServiceLocatorA;
use AutoMapper\Tests\ObjectMapper\Fixtures\ServiceLocator\B as ServiceLocatorB;
use AutoMapper\Tests\ObjectMapper\Fixtures\ServiceLocator\ConditionCallable;
use AutoMapper\Tests\ObjectMapper\Fixtures\ServiceLocator\TransformCallable;
use AutoMapper\Tests\ObjectMapper\Fixtures\TargetTransform\SourceEntity;
use AutoMapper\Tests\ObjectMapper\Fixtures\TargetTransform\TargetDto as TargetTransformTargetDto;
use AutoMapper\Tests\ObjectMapper\Fixtures\TransformCollection\TransformCollectionA;
use AutoMapper\Tests\ObjectMapper\Fixtures\TransformCollection\TransformCollectionB;
use AutoMapper\Tests\ObjectMapper\Fixtures\TransformCollection\TransformCollectionC;
use AutoMapper\Tests\ObjectMapper\Fixtures\TransformCollection\TransformCollectionD;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\ObjectMapper\Exception\MappingException;
use Symfony\Component\ObjectMapper\Exception\MappingTransformException;
use Symfony\Component\ObjectMapper\Exception\NoSuchPropertyException;
use Symfony\Component\ObjectMapper\MappingAwareTransformCallableInterface;
use Symfony\Component\ObjectMapper\Metadata\Mapping;
use Symfony\Component\ObjectMapper\Metadata\ObjectMapperMetadataFactoryInterface;
use Symfony\Component\ObjectMapper\Metadata\ReflectionObjectMapperMetadataFactory;
use Symfony\Component\ObjectMapper\Metadata\ReverseClassObjectMapperMetadataFactory;
use Symfony\Component\ObjectMapper\ObjectMapperAwareInterface;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\ObjectMapper\Transform\MapCollection;
use Symfony\Component\PropertyAccess\PropertyAccess;

final class ObjectMapperTest extends AutoMapperTestCase
{
    protected LoadedValueService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new LoadedValueService();
    }

    #[DataProvider('mapProvider')]
    public function testMap($expect, $args, array $deps = []): void
    {
        $mapper = $this->createObjectMapper();
        $mapped = $mapper->map(...$args);

        $this->assertEquals($expect, $mapped);
    }

    /**
     * @return iterable<array{0: object, 1: array, 2: array}>
     */
    public static function mapProvider(): iterable
    {
        $d = new D(baz: 'foo', bat: 'bar');
        $c = new C(foo: 'foo', bar: 'bar');
        $a = new A();
        $a->foo = 'test';
        $a->transform = 'test';
        $a->baz = 'me';
        $a->notinb = 'test';
        $a->relation = $c;
        $a->relationNotMapped = $d;

        $b = new B('test');
        $b->transform = 'TEST';
        $b->baz = 'me';
        // A::$nomap is false so its `if: 'boolval'` condition skips the mapping, B keeps its default value
        $b->nomap = true;
        $b->concat = 'shouldtestme';
        $b->relation = $d;
        $b->relationNotMapped = $d;
        yield [$b, [$a]];

        $c = clone $b;
        $c->id = 1;
        yield [$c, [$a, $c]];

        $d = clone $b;
        // with propertyAccessor we call the getter
        $d->concat = 'shouldtestme';

        yield [$d, [$a], [new ReflectionObjectMapperMetadataFactory(), PropertyAccess::createPropertyAccessor()]];

        yield [new MultipleTargetsC(foo: 'bar'), [new MultipleTargetsA()]];
    }

    public function testHasNothingToMapTo(): void
    {
        $this->expectException(MappingException::class);
        $this->expectExceptionMessage('Mapping target not found for source "class@anonymous".');
        $this->createObjectMapper()->map(new class {});
    }

    public function testHasNothingToMapToWithNamedClass(): void
    {
        $this->expectException(MappingException::class);
        $this->expectExceptionMessage(\sprintf('Mapping target not found for source "%s".', ClassWithoutTarget::class));
        $this->createObjectMapper()->map(new ClassWithoutTarget());
    }

    public function testTargetNotFound(): void
    {
        $this->expectException(MappingException::class);
        $this->expectExceptionMessage(\sprintf('Mapping target class "InexistantClass" does not exist for source "%s".', ClassWithoutTarget::class));
        $this->createObjectMapper()->map(new ClassWithoutTarget(), 'InexistantClass');
    }

    public function testRecursion(): void
    {
        $ab = new AB();
        $ab->ab = $ab;
        $mapper = $this->createObjectMapper();
        $mapped = $mapper->map($ab);
        $this->assertInstanceOf(Dto::class, $mapped);
        $this->assertSame($mapped, $mapped->dto);
    }

    public function testDeeperRecursion(): void
    {
        $recursive = new Recursive();
        $recursive->name = 'hi';
        $recursive->relation = new Relation();
        $recursive->relation->recursion = $recursive;
        $mapper = $this->createObjectMapper();
        $mapped = $mapper->map($recursive);
        $this->assertSame($mapped->relation->recursion, $mapped);
        $this->assertInstanceOf(RecursiveDto::class, $mapped);
        $this->assertInstanceOf(RelationDto::class, $mapped->relation);
    }

    public function testMapWithInitializedConstructor(): void
    {
        $a = new InitializedConstructorA();
        $mapper = $this->createObjectMapper();
        $b = $mapper->map($a, InitializedConstructorB::class);
        $this->assertInstanceOf(InitializedConstructorB::class, $b);
        $this->assertEquals($b->tags, ['foo', 'bar']);
    }

    public function testMapReliesOnConstructorsOwnInitialization(): void
    {
        $expected = 'bar';

        $mapper = $this->createObjectMapper();

        $source = new \stdClass();
        $source->bar = $expected;

        $c = $mapper->map($source, InitializedConstructorC::class);

        $this->assertInstanceOf(InitializedConstructorC::class, $c);
        $this->assertEquals($expected, $c->bar);
    }

    public function testMapConstructorArgumentsDifferFromClassFields(): void
    {
        $expected = 'bar';

        $mapper = $this->createObjectMapper();

        $source = new \stdClass();
        $source->bar = $expected;

        $actual = $mapper->map($source, InitializedConstructorD::class);

        $this->assertInstanceOf(InitializedConstructorD::class, $actual);
        $this->assertStringContainsStringIgnoringCase($expected, $actual->barUpperCase);
    }

    public function testMapToWithInstanceHook(): void
    {
        $a = new InstanceCallbackA();
        $mapper = $this->createObjectMapper();
        $b = $mapper->map($a, InstanceCallbackB::class);
        $this->assertInstanceOf(InstanceCallbackB::class, $b);
        $this->assertSame($b->getId(), 1);
        $this->assertSame($b->name, 'test');
    }

    public function testMapToWithInstanceHookWithArguments(): void
    {
        $a = new InstanceCallbackWithArgumentsA();
        $mapper = $this->createObjectMapper();
        $b = $mapper->map($a);
        $this->assertInstanceOf(InstanceCallbackWithArgumentsB::class, $b);
        $this->assertSame($a, $b->transformSource);
    }

    public function testMultipleMapProperty(): void
    {
        $u = new User(email: 'hello@example.com', profile: new UserProfile(firstName: 'soyuka', lastName: 'arakusa'));
        $mapper = $this->createObjectMapper();
        $b = $mapper->map($u);
        $this->assertInstanceOf(TargetUser::class, $b);
        $this->assertSame($b->firstName, 'soyuka');
        $this->assertSame($b->lastName, 'arakusa');
    }

    public function testServiceLocator(): void
    {
        $a = new ServiceLocatorA();
        $a->foo = 'nok';

        $mapper = $this->createObjectMapper();

        $b = $mapper->map($a);
        $this->assertSame($b->bar, 'notmapped');
        $this->assertInstanceOf(ServiceLocatorB::class, $b);

        $a->foo = 'ok';
        $b = $mapper->map($a);
        $this->assertInstanceOf(ServiceLocatorB::class, $b);
        $this->assertSame($b->bar, 'transformedok');
    }

    public function testSourceOnly(): void
    {
        $a = new \stdClass();
        $a->name = 'test';
        $mapper = $this->createObjectMapper();
        $mapped = $mapper->map($a, SourceOnly::class);
        $this->assertInstanceOf(SourceOnly::class, $mapped);
        $this->assertSame('test', $mapped->mappedName);
    }

    public function testSourceOnlyWithMagicMethods(): void
    {
        $mapper = $this->createObjectMapper();
        $a = new class {
            public function __isset($key): bool
            {
                return 'name' === $key;
            }

            public function __get(string $key): string
            {
                return match ($key) {
                    'name' => 'test',
                    default => throw new \LogicException($key),
                };
            }
        };

        $mapped = $mapper->map($a, SourceOnly::class);
        $this->assertInstanceOf(SourceOnly::class, $mapped);
        $this->assertSame('test', $mapped->mappedName);
    }

    public function testTransformToWrongValueType(): void
    {
        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('Cannot map "stdClass" to a non-object target of type "string".');

        $u = new \stdClass();
        $u->foo = 'bar';

        $metadata = $this->createMock(ObjectMapperMetadataFactoryInterface::class);
        $metadata->expects($this->once())->method('create')->with($u)->willReturn([new Mapping(target: \stdClass::class, transform: static fn () => 'str')]);
        $mapper = new ObjectMapper(metadataFactory: $metadata, autoMapper: AutoMapper::create(new Configuration(discriminatorTypeFromObject: false, unionTriesEachClass: false, objectMapperNestedTransformReceivesSource: false, ungroupedContextIncludesAllProperties: false)));
        $mapper->map($u);
    }

    public function testTransformToWrongObject(): void
    {
        $this->expectException(MappingException::class);
        $this->expectExceptionMessage(\sprintf('Expected the mapped object to be an instance of "%s" but got "stdClass".', ClassWithoutTarget::class));

        $u = new \stdClass();
        $u->foo = 'bar';

        $metadata = $this->createMock(ObjectMapperMetadataFactoryInterface::class);
        $metadata->expects($this->once())->method('create')->with($u)->willReturn([new Mapping(target: ClassWithoutTarget::class, transform: static fn () => new \stdClass())]);
        $mapper = new ObjectMapper(metadataFactory: $metadata, autoMapper: AutoMapper::create(new Configuration(discriminatorTypeFromObject: false, unionTriesEachClass: false, objectMapperNestedTransformReceivesSource: false, ungroupedContextIncludesAllProperties: false)));
        $mapper->map($u);
    }

    public function testMapTargetToSource(): void
    {
        $a = new MapTargetToSourceA('str');
        $mapper = $this->createObjectMapper();
        $b = $mapper->map($a, MapTargetToSourceB::class);
        $this->assertInstanceOf(MapTargetToSourceB::class, $b);
        $this->assertSame('str', $b->target);
    }

    public function testMultipleTargetMapProperty(): void
    {
        $u = new MultipleTargetPropertyA();

        $mapper = $this->createObjectMapper();
        $b = $mapper->map($u, MultipleTargetPropertyB::class);
        $this->assertInstanceOf(MultipleTargetPropertyB::class, $b);
        $this->assertEquals('TEST', $b->foo);
        $c = $mapper->map($u, MultipleTargetPropertyC::class);
        $this->assertInstanceOf(MultipleTargetPropertyC::class, $c);
        $this->assertEquals('test', $c->bar);
        $this->assertEquals('donotmap', $c->foo);
        $this->assertEquals('foo', $c->doesNotExistInTargetB);
    }

    public function testDefaultValueStdClass(): void
    {
        $this->markTestSkipped('This use case is supported by AutoMapper, as we skip non existing properties by default.');

        $this->expectException(NoSuchPropertyException::class);
        $u = new \stdClass();
        $u->id = 'abc';
        $mapper = $this->createObjectMapper();
        $b = $mapper->map($u, TargetDto::class);
    }

    public function testDefaultValueStdClassWithPropertyInfo(): void
    {
        $u = new \stdClass();
        $u->id = 'abc';
        $mapper = $this->createObjectMapper();
        $b = $mapper->map($u, TargetDto::class);
        $this->assertInstanceOf(TargetDto::class, $b);
        $this->assertSame('abc', $b->id);
        $this->assertNull($b->optional);
    }

    #[DataProvider('objectMapperProvider')]
    public function testUpdateObjectWithConstructorPromotedProperties(ObjectMapperInterface $mapper): void
    {
        $a = new PromotedConstructorSource(1, 'foo');
        $b = new PromotedConstructorTarget(1, 'bar');
        $v = $mapper->map($a, $b);
        $this->assertSame($v->name, 'foo');
    }

    #[DataProvider('objectMapperProvider')]
    public function testUpdateMappedObjectWithAdditionalConstructorPromotedProperties(ObjectMapperInterface $mapper): void
    {
        $a = new PromotedConstructorWithMetadataSource(3, 'foo-will-get-updated');
        $b = new PromotedConstructorWithMetadataTarget('notOnSourceButRequired', 1, 'bar');

        $v = $mapper->map($a, $b);

        $this->assertSame($v->name, $a->name);
        $this->assertSame($v->number, $a->number);
    }

    /**
     * @return iterable<array{0: ObjectMapperInterface}>
     */
    public static function objectMapperProvider(): iterable
    {
        yield [new ObjectMapper(autoMapper: AutoMapper::create(new Configuration(discriminatorTypeFromObject: false, unionTriesEachClass: false, objectMapperNestedTransformReceivesSource: false, ungroupedContextIncludesAllProperties: false)))];
    }

    public function testMapInitializesLazyObject(): void
    {
        $lazy = new LazyFoo();
        $mapper = $this->createObjectMapper();
        $mapper->map($lazy, \stdClass::class);
        $this->assertTrue($lazy->isLazyObjectInitialized());
    }

    #[RequiresPhp('>=8.4.0')]
    public function testMapInitializesNativePhp84LazyObject(): void
    {
        $initialized = false;
        $initializer = static function () use (&$initialized) {
            $initialized = true;

            $p = new MyProxy();
            $p->name = 'test';

            return $p;
        };

        $r = new \ReflectionClass(MyProxy::class);
        $lazyObj = $r->newLazyProxy($initializer);
        $this->assertFalse($initialized);
        $mapper = $this->createObjectMapper();
        $d = $mapper->map($lazyObj, MyProxy::class);
        $this->assertSame('test', $d->name);
        $this->assertTrue($initialized);
    }

    public function testDecorateObjectMapper(): void
    {
        $this->markTestSkipped('This use case is not supported by AutoMapper.');

        $mapper = $this->createObjectMapper();
        $myMapper = new class($mapper) implements ObjectMapperInterface {
            public function __construct(
                private ObjectMapperInterface $mapper,
            ) {
                $this->mapper = $mapper->withObjectMapper($this);
            }

            public function map(object $source, object|string|null $target = null): object
            {
                $mapped = $this->mapper->map($source, $target);

                if ($source instanceof C) {
                    $mapped->baz = 'got decorated';
                }

                return $mapped;
            }
        };

        $d = new D(baz: 'foo', bat: 'bar');
        $c = new C(foo: 'foo', bar: 'bar');
        $myNewD = $myMapper->map($c);
        $this->assertSame('got decorated', $myNewD->baz);

        $a = new A();
        $a->foo = 'test';
        $a->transform = 'test';
        $a->baz = 'me';
        $a->notinb = 'test';
        $a->relation = $c;
        $a->relationNotMapped = $d;

        $b = $myMapper->map($a);
        $this->assertSame('got decorated', $b->relation->baz);
    }

    #[DataProvider('validPartialInputProvider')]
    public function testMapPartially(PartialInput $actual, FinalInput $expected): void
    {
        $mapper = $this->createObjectMapper();
        $this->assertEquals($expected, $mapper->map($actual));
    }

    public static function validPartialInputProvider(): iterable
    {
        $p = new PartialInput();
        $p->uuid = '6a9eb6dd-c4dc-4746-bb99-f6bad716acb2';
        $p->website = 'https://updated.website.com';

        $f = new FinalInput();
        $f->uuid = $p->uuid;
        $f->website = $p->website;

        yield [$p, $f];

        $p = new PartialInput();
        $p->uuid = '6a9eb6dd-c4dc-4746-bb99-f6bad716acb2';
        $p->website = null;

        $f = new FinalInput();
        $f->uuid = $p->uuid;

        yield [$p, $f];

        $p = new PartialInput();
        $p->uuid = '6a9eb6dd-c4dc-4746-bb99-f6bad716acb2';
        $p->website = 'https://updated.website.com';
        $p->email = 'updated@email.com';

        $f = new FinalInput();
        $f->uuid = $p->uuid;
        $f->website = $p->website;
        $f->email = $p->email;

        yield [$p, $f];
    }

    public function testMapWithSourceTransform(): void
    {
        $source = new SourceEntity();
        $source->name = 'test';

        $mapper = $this->createObjectMapper();
        $target = $mapper->map($source, TargetTransformTargetDto::class);

        $this->assertInstanceOf(TargetTransformTargetDto::class, $target);
        $this->assertTrue($target->transformed);
        $this->assertSame('test', $target->name);
    }

    public function testTransformCollection(): void
    {
        $u = new TransformCollectionA();
        $u->foo = [new TransformCollectionC('a'), new TransformCollectionC('b')];
        $mapper = $this->createObjectMapper();

        $transformed = $mapper->map($u, TransformCollectionB::class);

        $this->assertEquals([new TransformCollectionD('a'), new TransformCollectionD('b')], $transformed->foo);
    }

    public function testMapWithoutTargetUsesTheReverseClassMap(): void
    {
        if (!class_exists(ReverseClassObjectMapperMetadataFactory::class)) {
            $this->markTestSkipped('The reverse class map requires symfony/object-mapper 8.1 or higher.');
        }

        $mapper = new ObjectMapper(
            autoMapper: AutoMapperBuilder::buildAutoMapper(),
            metadataFactory: new ReverseClassObjectMapperMetadataFactory(new ReflectionObjectMapperMetadataFactory(), [
                ReverseMapSource::class => ReverseMapTarget::class,
            ]),
        );

        $target = $mapper->map(new ReverseMapSource('foo', 'bar'));

        $this->assertInstanceOf(ReverseMapTarget::class, $target);
        $this->assertSame('foo', $target->name);
        $this->assertSame('bar', $target->summary);
    }

    public function testReverseClassMapDoesNotApplyToAnotherTarget(): void
    {
        if (!class_exists(ReverseClassObjectMapperMetadataFactory::class)) {
            $this->markTestSkipped('The reverse class map requires symfony/object-mapper 8.1 or higher.');
        }

        $transform = new ReverseMapTransformedTargetTransform();
        $mapper = new ObjectMapper(
            autoMapper: AutoMapperBuilder::buildAutoMapper(extraServices: [$transform]),
            serviceLocator: new ServiceLocator([ReverseMapTransformedTargetTransform::class => static fn () => $transform]),
            metadataFactory: new ReverseClassObjectMapperMetadataFactory(new ReflectionObjectMapperMetadataFactory(), [
                ReverseMapSource::class => ReverseMapTransformedTarget::class,
            ]),
        );

        // the transform of the reverse class map still applies to its own target
        $this->assertInstanceOf(ReverseMapTransformedTarget::class, $mapper->map(new ReverseMapSource('foo', 'bar')));

        $target = $mapper->map(new ReverseMapSource('foo', 'bar'), ReverseMapOtherTarget::class);

        $this->assertInstanceOf(ReverseMapOtherTarget::class, $target);
        $this->assertSame('foo', $target->name);
    }

    public function testObjectMapperAwareTransformsReceiveTheObjectMapper(): void
    {
        $source = new ObjectMapperAwareSource();
        $source->items = [new ObjectMapperAwareItem()];
        $mapper = $this->createObjectMapper();

        $target = $mapper->map($source);

        $this->assertInstanceOf(ObjectMapperAwareTarget::class, $target);
        $this->assertSame(ObjectMapper::class, $target->inline);
        $this->assertSame(ObjectMapper::class, $target->service);
        $this->assertCount(1, $target->items);
        $this->assertInstanceOf(ObjectMapperAwareItemTarget::class, $target->items[0]);

        // MapCollection is object mapper aware since Symfony 8.1
        if (is_a(MapCollection::class, ObjectMapperAwareInterface::class, true)) {
            $this->assertSame(ObjectMapper::class, $target->items[0]->mapper);
        }
    }

    public function testObjectMapperAwareClassTransformReceivesTheObjectMapper(): void
    {
        $mapper = $this->createObjectMapper();

        $target = $mapper->map(new ProvidedSource());

        $this->assertInstanceOf(ProvidedTarget::class, $target);
        $this->assertSame(ObjectMapper::class, $target->mapper);
        $this->assertSame('foo', $target->name);

        $source = new NestedProvidedSource();
        $source->provided = new ProvidedSource();
        $target = $mapper->map($source);

        $this->assertInstanceOf(NestedProvidedTarget::class, $target);
        $this->assertSame(ObjectMapper::class, $target->provided->mapper);
        $this->assertSame('foo', $target->provided->name);
    }

    public function testObjectMapperAwareTransformKeepsTheAlreadyMappedObjects(): void
    {
        if (!is_a(MapCollection::class, ObjectMapperAwareInterface::class, true)) {
            $this->markTestSkipped('MapCollection is object mapper aware since symfony/object-mapper 8.1.');
        }

        $root = new CycleRoot();
        $root->items = [new CycleItem($root, 'a'), new CycleItem($root, 'b')];

        $target = $this->createObjectMapper()->map($root);

        $this->assertInstanceOf(CycleRootTarget::class, $target);
        $this->assertCount(2, $target->items);
        $this->assertSame('a', $target->items[0]->name);
        $this->assertSame($target, $target->items[0]->parent);
        $this->assertSame($target, $target->items[1]->parent);
    }

    public function testTransformCollectionWithTargetClass(): void
    {
        if (!property_exists(MapCollection::class, 'targetClass')) {
            $this->markTestSkipped('The "targetClass" option of MapCollection requires symfony/object-mapper 8.1 or higher.');
        }

        $source = new CollectionWithTargetClass();
        $source->items = [new PlainItem('a'), new PlainItem('b')];
        $mapper = $this->createObjectMapper();

        $target = $mapper->map($source, CollectionTarget::class);

        $this->assertCount(2, $target->items);
        $this->assertInstanceOf(PlainItemTarget::class, $target->items[0]);
        $this->assertSame('a', $target->items[0]->name);
        $this->assertSame('b', $target->items[1]->name);
    }

    public function testMappingAwareTransformsReceiveTheMappingAndTheTarget(): void
    {
        if (!interface_exists(MappingAwareTransformCallableInterface::class)) {
            $this->markTestSkipped('MappingAwareTransformCallableInterface requires symfony/object-mapper 8.2 or higher.');
        }

        $mapper = new ObjectMapper(autoMapper: AutoMapperBuilder::buildAutoMapper(extraServices: [
            new MappingAwareTransform(),
            new MappingAwareClassTransform(),
        ]));
        $source = new MappingAwareSource();
        $source->provided = new MappingAwareProvidedSource();

        $target = $mapper->map($source);

        $this->assertInstanceOf(MappingAwareTarget::class, $target);
        $this->assertSame('foo inline->inline on ' . MappingAwareTarget::class, $target->inline);
        $this->assertSame('bar service->renamed on ' . MappingAwareTarget::class, $target->renamed);
        $this->assertSame(MappingAwareProvidedTarget::class, $target->provided->mappingTarget);

        $target = $mapper->map(new MappingAwareProvidedSource());

        $this->assertInstanceOf(MappingAwareProvidedTarget::class, $target);
        $this->assertSame(MappingAwareProvidedTarget::class, $target->mappingTarget);

        $target = $mapper->map(new TargetSideSource(), TargetSideTarget::class);

        $this->assertSame('baz fromTarget->declaredOnTarget on ' . TargetSideTarget::class, $target->declaredOnTarget);
    }

    public function testMergeNestedPropertiesTargetingTheSameClass(): void
    {
        $source = new MergeNestedUserSource();
        $source->name = 'John';
        $source->address = new MergeNestedAddressSource();
        $source->address->city = 'Lille';

        $target = $this->createObjectMapper()->map($source);

        $this->assertInstanceOf(MergeNestedUserTarget::class, $target);
        $this->assertSame('John', $target->name);
        $this->assertSame('Lille', $target->city);
    }

    public function testRootValuesWinOverMergedNestedValues(): void
    {
        $source = new MergeNestedClashSource();
        $source->city = 'Lille';
        $source->location = new MergeNestedClashAddress();
        $source->location->city = 'Paris';
        $source->location->zipCode = '59000';

        $target = $this->createObjectMapper()->map($source);

        $this->assertInstanceOf(MergeNestedClashTarget::class, $target);
        $this->assertSame('Lille', $target->city);
        $this->assertSame('59000', $target->zipCode);
    }

    public function testConstructorValuesWinOverMergedNestedValues(): void
    {
        $source = new MergeNestedCtorSource();
        $source->name = 'John';
        $source->address = new MergeNestedCtorAddress();
        $source->address->city = 'Lille';
        $source->address->zipCode = '59000';

        $target = $this->createObjectMapper()->map($source);

        $this->assertInstanceOf(MergeNestedCtorTarget::class, $target);
        $this->assertSame('John', $target->name);
        // like Symfony, the constructor runs after the merge, with its default value
        $this->assertSame('default', $target->city);
        $this->assertSame('59000', $target->zipCode);
    }

    public function testMergeObjectsMappedToTheSameConstructorArgument(): void
    {
        $source = new MergeRepeatedMapPromotedSource();
        $source->identity = new MergeRepeatedMapIdentity();
        $source->identity->name = 'John';
        $source->contact = new MergeRepeatedMapContact();
        $source->contact->email = 'john@example.com';

        $target = $this->createObjectMapper()->map($source);

        $this->assertInstanceOf(MergeRepeatedMapPromotedTarget::class, $target);
        $this->assertSame('John', $target->profile->name);
        $this->assertSame('john@example.com', $target->profile->email);
    }

    public function testMergeObjectsMappedToTheSameProperty(): void
    {
        $source = new MergeRepeatedMapSource();
        $source->identity = new MergeRepeatedMapIdentity();
        $source->identity->name = 'John';
        $source->contact = new MergeRepeatedMapContact();
        $source->contact->email = 'john@example.com';

        $target = $this->createObjectMapper()->map($source);

        $this->assertInstanceOf(MergeRepeatedMapTarget::class, $target);
        $this->assertSame('John', $target->profile->name);
        $this->assertSame('john@example.com', $target->profile->email);
    }

    #[RequiresPhp('>=8.4.0')]
    public function testEmbedsAreLazyLoadedByDefault(): void
    {
        $this->markTestSkipped('Lazy Loading is not enable by default and works differently.');

        $mapper = $this->createObjectMapper();
        $source = new OrderSource();
        $source->id = 123;
        $source->user = new UserSource();
        $source->user->name = 'Test User';
        $target = $mapper->map($source, OrderTarget::class);
        $this->assertInstanceOf(OrderTarget::class, $target);
        $this->assertSame(123, $target->id);
        $this->assertInstanceOf(UserTarget::class, $target->user);
        $refl = new \ReflectionClass(UserTarget::class);
        $this->assertTrue($refl->isUninitializedLazyObject($target->user));
        $this->assertSame('Test User', $target->user->name);
        $this->assertFalse($refl->isUninitializedLazyObject($target->user));
    }

    public function testSkipLazyGhostWithClassTransform(): void
    {
        $mapper = $this->createObjectMapper();

        $value = new ValueToMap();
        $value->relation = new ValueToMapRelation('test');

        $result = $mapper->map($value);
        $refl = new \ReflectionClass($result->relation);
        $this->assertFalse($refl->isUninitializedLazyObject($result->relation));

        $this->assertSame($result->relation, $this->service->get());
        $this->assertSame('test', $result->relation->name);
    }

    public function testNestedClassTransformReceivesANewTarget(): void
    {
        $mapper = $this->createObjectMapper();
        $source = new ClassTransformValueParentSource();
        $source->child = new ClassTransformValueChildSource();

        $target = $mapper->map($source);

        $this->assertInstanceOf(ClassTransformValueParentTarget::class, $target);
        $this->assertSame(ClassTransformValueChildTarget::class, $target->child->valueType);
        $this->assertSame(ClassTransformValueChildSource::class, $target->child->sourceType);
        $this->assertSame('null', $target->child->targetType);
    }

    public function testNestedClassTransformReceivesTheNestedSourceAndItsParents(): void
    {
        $mapper = $this->createObjectMapper(objectMapperNestedTransformReceivesSource: true);
        $source = new ClassTransformValueParentSource();
        $source->child = new ClassTransformValueChildSource();

        $target = $mapper->map($source);

        $this->assertInstanceOf(ClassTransformValueParentTarget::class, $target);
        $this->assertSame(ClassTransformValueChildSource::class, $target->child->valueType);
        $this->assertSame(ClassTransformValueParentSource::class, $target->child->sourceType);
        $this->assertSame(ClassTransformValueParentTarget::class, $target->child->targetType);
    }

    public function testCollectionItemClassTransformReceivesANewTarget(): void
    {
        if (!is_a(MapCollection::class, ObjectMapperAwareInterface::class, true)) {
            $this->markTestSkipped('MapCollection is object mapper aware since symfony/object-mapper 8.1.');
        }

        $mapper = $this->createObjectMapper(objectMapperNestedTransformReceivesSource: true);
        $source = new ClassTransformValueCollectionSource();
        $source->child = new ClassTransformValueChildSource();
        $source->children = [new ClassTransformValueChildSource()];

        $target = $mapper->map($source);

        $this->assertInstanceOf(ClassTransformValueCollectionTarget::class, $target);
        $this->assertSame(ClassTransformValueCollectionSource::class, $target->child->sourceType);
        // MapCollection maps each item as a root object, like Symfony
        $this->assertSame(ClassTransformValueChildTarget::class, $target->children[0]->valueType);
        $this->assertSame(ClassTransformValueChildSource::class, $target->children[0]->sourceType);
        $this->assertSame('null', $target->children[0]->targetType);
    }

    public function testRootClassTransformReceivesANewTarget(): void
    {
        $mapper = $this->createObjectMapper(objectMapperNestedTransformReceivesSource: true);

        $target = $mapper->map(new ClassTransformValueChildSource());

        $this->assertInstanceOf(ClassTransformValueChildTarget::class, $target);
        $this->assertSame(ClassTransformValueChildTarget::class, $target->valueType);
        $this->assertSame(ClassTransformValueChildSource::class, $target->sourceType);
        $this->assertSame('null', $target->targetType);
    }

    public function testMapEmbeddedProperties(): void
    {
        $dto = new UserDto(
            userAddressZipcode: '12345',
            userAddressCity: 'Test City',
            name: 'John Doe'
        );

        $mapper = $this->createObjectMapper();
        $user = $mapper->map($dto, UserEmbeddedMapping::class);

        $this->assertInstanceOf(UserEmbeddedMapping::class, $user);
        $this->assertSame('John Doe', $user->name);
        $this->assertInstanceOf(Address::class, $user->address);
        $this->assertSame('12345', $user->address->zipcode);
        $this->assertSame('Test City', $user->address->city);
    }

    public function testBugReportLazyLoadingPromotedReadonlyProperty(): void
    {
        $source = new ReadOnlyPromotedPropertyA(
            b: new ReadOnlyPromotedPropertyB(
                var2: 'bar',
            ),
            var1: 'foo',
        );

        $mapper = $this->createObjectMapper();
        $out = $mapper->map($source);

        $this->assertInstanceOf(ReadOnlyPromotedPropertyAMapped::class, $out);
        $this->assertInstanceOf(ReadOnlyPromotedPropertyBMapped::class, $out->b);
        $this->assertSame('foo', $out->var1);
        $this->assertSame('bar', $out->b->var2);
    }

    public function createObjectMapper(bool $objectMapperNestedTransformReceivesSource = false): ObjectMapperInterface
    {
        $metadataFactory = new ReflectionObjectMapperMetadataFactory();
        $this->service->load();

        return new ObjectMapper(autoMapper: AutoMapperBuilder::buildAutoMapper(extraServices: [
            new TransformCallable(),
            new ConditionCallable(),
            new ServiceLoadedValueTransformer($this->service, $metadataFactory),
            new AwareTransform(),
            new AwareClassTransform(),
            new ValueTypeTransform(),
        ], objectMapperNestedTransformReceivesSource: $objectMapperNestedTransformReceivesSource, classPrefix: $objectMapperNestedTransformReceivesSource ? 'NestedSourceMapper_' : 'Mapper_'));
    }
}

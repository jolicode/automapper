<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle;

use AutoMapper\AutoMapper;
use AutoMapper\AutoMapperInterface;
use AutoMapper\Generator\MapperGenerator;
use AutoMapper\JsonStreamer\JsonStreamReader as AutoMapperJsonStreamReader;
use AutoMapper\JsonStreamer\JsonStreamWriter as AutoMapperJsonStreamWriter;
use AutoMapper\Loader\FileLoader;
use AutoMapper\MapperContext;
use AutoMapper\Metadata\MetadataFactory;
use AutoMapper\Metadata\SourcePropertyMetadata;
use AutoMapper\Metadata\TargetPropertyMetadata;
use AutoMapper\Symfony\Bundle\CacheWarmup\CacheWarmer;
use AutoMapper\Symfony\Bundle\DataCollector\MetadataCollector;
use AutoMapper\Tests\Bundle\Resources\App\AppKernel;
use AutoMapper\Tests\Bundle\Resources\App\DiscriminatorMapType\Bike;
use AutoMapper\Tests\Bundle\Resources\App\DiscriminatorMapType\Car;
use AutoMapper\Tests\Bundle\Resources\App\DiscriminatorMapType\Vehicle;
use AutoMapper\Tests\Bundle\Resources\App\Entity\Address;
use AutoMapper\Tests\Bundle\Resources\App\Entity\AddressDTO;
use AutoMapper\Tests\Bundle\Resources\App\Entity\Article;
use AutoMapper\Tests\Bundle\Resources\App\Entity\ArticleWithGroupNames;
use AutoMapper\Tests\Bundle\Resources\App\Entity\ClassWithMapToContextAttribute;
use AutoMapper\Tests\Bundle\Resources\App\Entity\ClassWithPrivateProperty;
use AutoMapper\Tests\Bundle\Resources\App\Entity\DTOWithEnum;
use AutoMapper\Tests\Bundle\Resources\App\Entity\FooMapTo;
use AutoMapper\Tests\Bundle\Resources\App\Entity\SomeEnum;
use AutoMapper\Tests\Bundle\Resources\App\Entity\User;
use AutoMapper\Tests\Bundle\Resources\App\Entity\UserDTO;
use AutoMapper\Tests\Bundle\Resources\App\ObjectMapper\ReverseMapSource;
use AutoMapper\Tests\Bundle\Resources\App\ObjectMapper\ReverseMapTarget;
use AutoMapper\Tests\Fixtures\JsonStreamer\Invoice;
use AutoMapper\Tests\Fixtures\JsonStreamer\Money;
use AutoMapper\Tests\ObjectMapper\Fixtures\A;
use AutoMapper\Tests\ObjectMapper\Fixtures\B;
use AutoMapper\Tests\ObjectMapper\Fixtures\C;
use AutoMapper\Tests\ObjectMapper\Fixtures\D;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\JsonStreamer\JsonStreamWriter as SymfonyJsonStreamWriter;
use Symfony\Component\JsonStreamer\StreamReaderInterface;
use Symfony\Component\JsonStreamer\StreamWriterInterface;
use Symfony\Component\JsonStreamer\Transformer\ValueObjectTransformerInterface;
use Symfony\Component\ObjectMapper\Metadata\ReverseClassObjectMapperMetadataFactory;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Serializer\Attribute\DiscriminatorMapType;
use Symfony\Component\Serializer\Mapping\AttributeMetadata;
use Symfony\Component\TypeInfo\Type;

class ServiceInstantiationTest extends WebTestCase
{
    public static function setUpBeforeClass(): void
    {
        static::$class = null;
        $_SERVER['KERNEL_DIR'] = __DIR__ . '/Resources/App';

        (new Filesystem())->remove(__DIR__ . '/Resources/var/cache/test');
    }

    /**
     * This method needs to be the first in this test class, more details about why here: https://github.com/janephp/janephp/pull/734#discussion_r1247921885.
     *
     * @see Resources/App/config.yml
     */
    public function testWarmup(): void
    {
        static::bootKernel();
        $service = static::$kernel->getContainer()->get(CacheWarmer::class);
        $service->warmUp(__DIR__ . '/Resources/var/cache/test');

        $cacheDir = static::$kernel->getCacheDir();
        self::assertFileExists("{$cacheDir}/automapper/Symfony_Mapper_AutoMapper_Tests_Bundle_Resources_App_Entity_NestedObject_array.php");
        self::assertFileExists("{$cacheDir}/automapper/Symfony_Mapper_AutoMapper_Tests_Bundle_Resources_App_Entity_User_array.php");
        self::assertFileExists("{$cacheDir}/automapper/Symfony_Mapper_AutoMapper_Tests_Bundle_Resources_App_Entity_AddressDTO_array.php");
        self::assertFileExists("{$cacheDir}/automapper/Symfony_Mapper_AutoMapper_Tests_Bundle_Resources_App_Entity_Pet_array.php");
        self::assertFileExists("{$cacheDir}/automapper/Symfony_Mapper_AutoMapper_Tests_Bundle_Resources_App_Entity_Dog_array.php");
        self::assertFileExists("{$cacheDir}/automapper/Symfony_Mapper_AutoMapper_Tests_Bundle_Resources_App_Entity_Cat_array.php");
        self::assertFileExists("{$cacheDir}/automapper/Symfony_Mapper_AutoMapper_Tests_Bundle_Resources_App_Api_Entity_Book_array.php");
    }

    public function testAutoMapper(): void
    {
        static::bootKernel();
        $container = static::$kernel->getContainer();
        $this->assertTrue($container->has(AutoMapperInterface::class));
        $autoMapper = $container->get(AutoMapperInterface::class);

        $this->assertInstanceOf(AutoMapperInterface::class, $autoMapper);

        $address = new AddressDTO();
        $address->city = 'Toulon';
        $user = new User(1, 'yolo', '13');
        $user->address = $address;
        $user->addresses[] = $address;

        /** @var UserDTO $userDto */
        $userDto = $autoMapper->map($user, UserDTO::class);

        self::assertInstanceOf(UserDTO::class, $userDto);
        self::assertSame(1, $userDto->id);
        self::assertSame('yolo', $userDto->getName());
        self::assertSame(13, $userDto->age);
        self::assertNull($userDto->email);
        self::assertInstanceOf(AddressDTO::class, $userDto->address);
        self::assertCount(1, $userDto->addresses);
        self::assertInstanceOf(AddressDTO::class, $userDto->addresses[0]);
        self::assertSame('Toulon', $userDto->address->city);
        self::assertSame('Toulon', $userDto->addresses[0]->city);

        $userArray = $autoMapper->map($user, 'array');
        self::assertIsArray($userArray);
        self::assertArrayHasKey('@id', $userArray);
        self::assertSame(1, $userArray['@id']);
    }

    public function testAutoMapperDoesNotBuildTheGenerator(): void
    {
        static::bootKernel();
        $autoMapper = static::$kernel->getContainer()->get(AutoMapperInterface::class);

        // the loader builds them only to write a mapper
        $loader = (new \ReflectionProperty(AutoMapper::class, 'classLoader'))->getValue($autoMapper);
        self::assertInstanceOf(FileLoader::class, $loader);
        self::assertTrue(new \ReflectionClass(MapperGenerator::class)->isUninitializedLazyObject((new \ReflectionProperty(FileLoader::class, 'generator'))->getValue($loader)));
        self::assertTrue(new \ReflectionClass(MetadataFactory::class)->isUninitializedLazyObject((new \ReflectionProperty(FileLoader::class, 'metadataFactory'))->getValue($loader)));
    }

    public function testDiscriminator(): void
    {
        static::bootKernel();
        $container = static::$kernel->getContainer();
        $this->assertTrue($container->has(AutoMapperInterface::class));
        $autoMapper = $container->get(AutoMapperInterface::class);
        $this->assertInstanceOf(AutoMapperInterface::class, $autoMapper);

        $data = [
            'type' => 'cat',
        ];

        $pet = $autoMapper->map($data, Resources\App\Entity\Pet::class);
        self::assertInstanceOf(Resources\App\Entity\Cat::class, $pet);
    }

    public function testDiscriminatorMapType(): void
    {
        if (!class_exists(DiscriminatorMapType::class)) {
            self::markTestSkipped('The #[DiscriminatorMapType] attribute requires Symfony 8.2.');
        }

        static::bootKernel();
        $autoMapper = static::$kernel->getContainer()->get(AutoMapperInterface::class);

        $vehicle = $autoMapper->map(['kind' => 'bike', 'wheels' => 3], Vehicle::class);
        self::assertInstanceOf(Bike::class, $vehicle);
        self::assertSame(3, $vehicle->wheels);

        self::assertInstanceOf(Car::class, $autoMapper->map(['kind' => 'car'], Vehicle::class));
        self::assertSame(['kind' => 'car', 'wheels' => 4], $autoMapper->map(new Car(), 'array'));
    }

    public function testSerializedNamesAndPaths(): void
    {
        static::bootKernel();
        $autoMapper = static::$kernel->getContainer()->get(AutoMapperInterface::class);

        $article = new Article();
        $article->title = 'Hello';
        $article->slug = 'hello';

        self::assertSame(['meta' => ['title' => 'Hello'], 'slug' => 'hello'], $autoMapper->map($article, 'array', [MapperContext::GROUPS => ['public']]));

        $article = $autoMapper->map(['meta' => ['title' => 'Hello'], 'slug' => 'hello'], Article::class, [MapperContext::GROUPS => ['public']]);
        self::assertInstanceOf(Article::class, $article);
        self::assertSame('Hello', $article->title);
        self::assertSame('hello', $article->slug);

        // serialized names bound to groups require symfony/serializer 8.2
        if (method_exists(AttributeMetadata::class, 'getSerializedNames')) {
            $article = new ArticleWithGroupNames();
            $article->title = 'Hello';
            $article->slug = 'hello';

            self::assertSame(['meta' => ['title' => 'Hello'], 'slug' => 'hello'], $autoMapper->map($article, 'array', [MapperContext::GROUPS => ['public']]));
            self::assertSame(['meta' => ['title' => 'Hello'], 'admin_slug' => 'hello'], $autoMapper->map($article, 'array', [MapperContext::GROUPS => ['admin']]));
        }
    }

    public function testItCanMapEnums(): void
    {
        static::bootKernel();
        $container = static::$kernel->getContainer();
        $autoMapper = $container->get(AutoMapperInterface::class);

        $dto = new DTOWithEnum();
        $dto->enum = SomeEnum::FOO;
        self::assertSame(['enum' => 'foo'], $autoMapper->map($dto, 'array'));
    }

    /**
     * This test validates that PropertyInfoPass is correctly applied.
     */
    public function testMapToClassWithPrivateProperty(): void
    {
        static::bootKernel();

        $container = static::$kernel->getContainer();
        $autoMapper = $container->get(AutoMapperInterface::class);

        self::assertEquals(
            new ClassWithPrivateProperty('bar'),
            $autoMapper->map(['foo' => 'bar'], ClassWithPrivateProperty::class)
        );
    }

    #[DataProvider('mapFromClassWithPrivatePropertyProvider')]
    public function testMapFromClassWithPrivateProperty(array $kernelOptions, array $expected): void
    {
        static::bootKernel($kernelOptions);
        $autoMapper = self::getContainer()->get(AutoMapperInterface::class);

        self::assertEquals(
            $expected,
            $autoMapper->map(new ClassWithPrivateProperty('foo'), 'array')
        );
    }

    public static function mapFromClassWithPrivatePropertyProvider(): iterable
    {
        yield 'disallow private properties' => [[], []];
        yield 'allow private properties' => [['additionalConfigFile' => __DIR__ . '/Resources/config/with-private-properties.yml'], ['foo' => 'foo', 'bar' => 'bar', 'addresses' => []]];
    }

    /**
     * We need to test that the mapToContext attribute is correctly used,
     * because this behavior is dependent of the dependency injection.
     */
    public function testMapToContextAttribute(): void
    {
        static::bootKernel();
        $container = static::$kernel->getContainer();
        $autoMapper = $container->get(AutoMapperInterface::class);

        self::assertSame(
            [
                'propertyWithDefaultValue' => 'foo',
                'value' => 'foo_bar_baz',
                'virtualProperty' => 'foo_bar_baz',
            ],
            $autoMapper->map(
                new ClassWithMapToContextAttribute('bar'),
                'array',
                [MapperContext::MAP_TO_ACCESSOR_PARAMETER => ['suffix' => 'baz', 'prefix' => 'foo']]
            )
        );
    }

    public function testMapTo(): void
    {
        static::bootKernel();
        $container = static::$kernel->getContainer();
        $autoMapper = $container->get(AutoMapperInterface::class);

        $foo = new FooMapTo('foo');
        $bar = $autoMapper->map($foo, 'array');

        $this->assertIsArray($bar);
        $this->assertArrayNotHasKey('bar', $bar);
        $this->assertArrayNotHasKey('a', $bar);
        $this->assertSame('foo', $bar['baz']);
        $this->assertSame('transformFromIsCallable_foo', $bar['transformFromIsCallable']);
        $this->assertSame('transformFromStringInstance_foo', $bar['transformFromStringInstance']);
        $this->assertSame('transformFromStringStatic_foo', $bar['transformFromStringStatic']);
        $this->assertSame('if', $bar['if']);
        $this->assertSame('if', $bar['ifCallableStatic']);
        $this->assertSame('if', $bar['ifCallable']);
        $this->assertSame('if', $bar['ifCallableOther']);
        $this->assertSame('transformed', $bar['transformFromExpressionLanguage']);
        $this->assertSame('foo', $bar['transformWithExpressionFunction']);
    }

    /**
     * All the tests in this test are made to validate that
     * src/Symfony/Bundle/Resources/views/DataCollector/metadata.html.twig will work.
     */
    public function testCollector(): void
    {
        static::bootKernel();
        /** @var MetadataFactory $factory */
        $factory = static::getContainer()->get(MetadataFactory::class);
        /** @var AutoMapperInterface $factory */
        $autoMapper = static::getContainer()->get(AutoMapperInterface::class);

        // update collector so we can recover data from it
        $collector = new class($factory) extends MetadataCollector {
            public function getData(): array
            {
                return $this->data;
            }
        };

        // generate metadata for at least a mapper
        $factory->getGeneratorMetadata(FooMapTo::class, 'array');

        // compute profiler data
        $collector->collect(new Request(), new Response());

        // check output matches what is required within metadata.html.twig
        $this->assertCount(1, $data = $collector->getData());
        foreach ($data as $metadata) {
            $this->assertArrayHasKey('source', $metadata);
            $this->assertIsString($metadata['source']);
            $this->assertArrayHasKey('target', $metadata);
            $this->assertIsString($metadata['target']);
            $this->assertArrayHasKey('usedProperties', $metadata);
            $this->assertIsArray($metadata['usedProperties']);
            $this->assertArrayHasKey('notUsedProperties', $metadata);
            $this->assertIsArray($metadata['notUsedProperties']);
            $this->assertArrayHasKey('registered', $metadata);
            $this->assertIsBool($metadata['registered']);
            $this->assertArrayHasKey('checkAttributes', $metadata);
            $this->assertIsBool($metadata['checkAttributes']);
            $this->assertArrayHasKey('useConstructor', $metadata);
            $this->assertIsBool($metadata['useConstructor']);
            $this->assertArrayHasKey('provider', $metadata);
            $this->assertArrayHasKey('fileCode', $metadata);
            $this->assertArrayHasKey('className', $metadata);

            foreach ($metadata['usedProperties'] as $property) {
                $this->assertArrayHasKey('source', $property);
                $this->assertInstanceOf(SourcePropertyMetadata::class, $property['source']);
                $this->assertArrayHasKey('target', $property);
                $this->assertInstanceOf(TargetPropertyMetadata::class, $property['target']);

                $this->assertArrayHasKey('if', $property);
                $this->assertArrayHasKey('transformer', $property);
                $this->assertArrayHasKey('disableGroupsCheck', $property);
                $this->assertArrayHasKey('groups', $property);
                $this->assertArrayHasKey('maxDepth', $property);
                $this->assertArrayHasKey('code', $property);
                $this->assertIsString($property['code']);
            }

            foreach ($metadata['notUsedProperties'] as $property) {
                $this->assertArrayHasKey('source', $property);
                $this->assertInstanceOf(SourcePropertyMetadata::class, $property['source']);
                $this->assertArrayHasKey('target', $property);
                $this->assertInstanceOf(TargetPropertyMetadata::class, $property['target']);
                $this->assertArrayHasKey('reason', $property);
            }
        }
    }

    protected static function createKernel(array $options = []): KernelInterface
    {
        return new AppKernel('test', false, $options['additionalConfigFile'] ?? null);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        restore_exception_handler();
    }

    #[DataProvider('mapProvider')]
    public function testObjectMapper($expect, $args, array $deps = []): void
    {
        static::bootKernel();
        $mapper = static::$kernel->getContainer()->get(ObjectMapperInterface::class);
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
    }

    public function testObjectMapperFindsTheTargetFromTheReverseClassMap(): void
    {
        if (!class_exists(ReverseClassObjectMapperMetadataFactory::class)) {
            $this->markTestSkipped('The reverse class map requires symfony/object-mapper 8.1 or higher.');
        }

        static::bootKernel();
        $mapper = static::$kernel->getContainer()->get(ObjectMapperInterface::class);

        $target = $mapper->map(new ReverseMapSource('foo', 'bar'));

        $this->assertInstanceOf(ReverseMapTarget::class, $target);
        $this->assertSame('foo', $target->name);
        $this->assertSame('bar', $target->summary);
    }

    public function testJsonStreamerUsesTheAutoMapperImplementation(): void
    {
        static::bootKernel();
        $container = self::getContainer();

        $reader = $container->get(StreamReaderInterface::class);
        $writer = $container->get(StreamWriterInterface::class);

        // the Symfony services are decorated by the AutoMapper ones
        self::assertInstanceOf(AutoMapperJsonStreamReader::class, $reader);
        self::assertInstanceOf(AutoMapperJsonStreamWriter::class, $writer);

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, '{"id":1,"name":"foo"}');
        rewind($stream);

        $addressDto = $reader->read($stream, Type::object(AddressDTO::class));
        self::assertInstanceOf(AddressDTO::class, $addressDto);

        // and the writer streams it back
        self::assertJson((string) $writer->write($addressDto, Type::object(AddressDTO::class)));
    }

    public function testJsonStreamerFallsBackToSymfonyForUnhandledTypes(): void
    {
        static::bootKernel();
        $writer = self::getContainer()->get(StreamWriterInterface::class);

        // a scalar is not something the AutoMapper owns: the decorated Symfony writer handles it
        self::assertSame('"foo"', (string) $writer->write('foo', Type::string()));
    }

    public function testJsonStreamerDelegatesCustomValueObjectsToTheirTransformer(): void
    {
        if (!interface_exists(ValueObjectTransformerInterface::class)) {
            self::markTestSkipped('Value objects are supported by the JsonStreamer since Symfony 8.1.');
        }

        static::bootKernel([
            'additionalConfigFile' => __DIR__ . '/Resources/config/with-json-streamer-value-object.yml',
        ]);
        $container = self::getContainer();
        $reader = $container->get(StreamReaderInterface::class);
        $writer = $container->get(StreamWriterInterface::class);

        // at the top level, by the Symfony implementation
        self::assertSame('"10 EUR"', (string) $writer->write(new Money(10, 'EUR'), Type::object(Money::class)));
        self::assertEquals(new Money(10, 'EUR'), $reader->read('"10 EUR"', Type::object(Money::class)));

        // nested in an object mapped by the AutoMapper
        $invoice = new Invoice();
        $invoice->reference = 'F-1';
        $invoice->total = new Money(10, 'EUR');

        $json = (string) $writer->write($invoice, Type::object(Invoice::class));

        self::assertJsonStringEqualsJsonString('{"reference":"F-1","total":"10 EUR"}', $json);
        self::assertEquals($invoice, $reader->read($json, Type::object(Invoice::class)));
    }

    public function testJsonStreamerAppliesTheDefaultOptions(): void
    {
        $symfonyWriterParameters = array_map(
            static fn (\ReflectionParameter $parameter): string => $parameter->getName(),
            (new \ReflectionMethod(SymfonyJsonStreamWriter::class, '__construct'))->getParameters(),
        );

        if (!\in_array('defaultOptions', $symfonyWriterParameters, true)) {
            self::markTestSkipped('The JsonStreamer default options are supported since Symfony 8.1.');
        }

        static::bootKernel([
            'additionalConfigFile' => __DIR__ . '/Resources/config/with-json-streamer-default-options.yml',
        ]);
        $container = self::getContainer();

        // the configured default options are given to the AutoMapper reader and writer
        foreach ([$container->get(StreamReaderInterface::class), $container->get(StreamWriterInterface::class)] as $streamer) {
            $defaultOptions = (new \ReflectionProperty($streamer, 'defaultOptions'))->getValue($streamer);

            self::assertSame('Y-m-d', $defaultOptions['date_time_format'] ?? null);
        }
    }

    public function testMapFromClassWithPrivatePropertyPhpstan(): void
    {
        static::bootKernel([
            'additionalConfigFile' => __DIR__ . '/Resources/config/with-private-properties.yml',
        ]);
        $autoMapper = self::getContainer()->get(AutoMapperInterface::class);
        $address = new Address();
        $address->setCity('Toulon');

        self::assertEquals(
            ['foo' => 'foo', 'bar' => 'bar', 'addresses' => [['city' => 'Toulon']]],
            $autoMapper->map(new ClassWithPrivateProperty('foo', [$address]), 'array')
        );
    }
}

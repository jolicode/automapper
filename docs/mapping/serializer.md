# Symfony Serializer Attributes

Symfony Serializer is a powerful component that can serialize and deserialize objects to and from various formats.
It can use several attributes to customize the serialization process.

When this component is available, AutoMapper can use these attributes to customize the mapping process.

### `#[Groups]`

The Symfony Serializer `#[Groups]` attribute can be used to define groups of properties that should be mapped.

```php
use Symfony\Component\Serializer\Attribute\Groups;

class Source
{
    #[Groups(['group1', 'group2'])]
    public $groupedProperty;
}
```

>! [!WARNING]
> When both `target` and `source` objects have groups, the property will be mapped only if the context contains at least
> one group from the `target` object and one group from the `source` object.

[More information on the Groups attribute](https://symfony.com/doc/current/components/serializer.html#attributes-groups)

### `#[Ignore]`

The Symfony Serializer `#[Ignore]` attribute can be used to ignore a property during the mapping process.

```php
use Symfony\Component\Serializer\Attribute\Ignore;

class Source
{
    #[Ignore]
    public $ignoredProperty;
}
```

[More information on the Ignore attribute](https://symfony.com/doc/current/components/serializer.html#ignoring-attributes)

### `#[MaxDepth]`

The Symfony Serializer `#[MaxDepth]` attribute can be used to limit the depth of the serialization process.

```php
use Symfony\Component\Serializer\Attribute\MaxDepth;

class Source
{
    #[MaxDepth(1)]
    public  $nestedProperty;
}
```

[More information on the MaxDepth attribute](https://symfony.com/doc/current/components/serializer.html#handling-serialization-depth)

### Name converters

AutoMapper can use the Symfony Serializer name converters to convert the property names, when mapping to 
or from an array.

```php
use Symfony\Component\Serializer\NameConverter\CamelCaseToSnakeCaseNameConverter;

$autoMapper = AutoMapper::create(nameConverter: new CamelCaseToSnakeCaseNameConverter());
```

It also supports the `Symfony\Component\Serializer\Attribute\SerializedName` attribute.

```php
use Symfony\Component\Serializer\Attribute\SerializedName;

class Source
{
    #[SerializedName('nested')]
    public $nestedProperty;
}
```

[More information on the Name converters](https://symfony.com/doc/current/components/serializer.html#converting-property-names-when-serializing-and-deserializing)

### Normalizer Bridge

Additionally, this library provide a normalizer which implements the `Symfony\Component\Serializer\Normalizer\NormalizerInterface`
interface.

It's goal is to be as close as possible to the `ObjectNormalizer` of the `symfony/serializer` component, but with a focus on
performance.

```php
use AutoMapper\Normalizer\AutoMapperNormalizer;
use Symfony\Component\Serializer\Serializer;

$autoMapper = AutoMapper::create();
$serializer = new Serializer([new AutoMapperNormalizer($autoMapper)]);
```

### Discriminator Map

The Symfony Serializer `#[DiscriminatorMap]` attribute can be used to define a discriminator map for polymorphic mapping.

```php
use Symfony\Component\Serializer\Annotation\DiscriminatorMap;

#[DiscriminatorMap(typeProperty: 'type', mapping: [
    'dog' => Dog::class,
    'cat' => Cat::class,
])]
abstract class Pet
{
    public $name;
}
```

When several types map to the same class, the first one is written by default. Enable the `discriminatorTypeFromObject`
configuration option (`discriminator_type_from_object` in the bundle) to read the type from the discriminator property
of the object, like the Symfony Serializer does since 8.2: the property is read by reflection, whatever its visibility,
and the first type is still used when the value is not one of the types of the class.

```php
#[DiscriminatorMap(typeProperty: 'type', mapping: [
    'cat' => Cat::class,
    'kitten' => Cat::class,
    'dog' => Dog::class,
])]
abstract class Pet
{
}

class Cat extends Pet
{
    public function __construct(
        public string $type = 'cat',
    ) {
    }
}

$autoMapper->map(new Cat(type: 'kitten'), 'array'); // ['type' => 'kitten'] with the option enabled
```

Since Symfony 8.2, a child class can add itself to the discriminator map of its parent with the
`#[DiscriminatorMapType]` attribute, and the `mapping` argument of `#[DiscriminatorMap]` becomes optional.

```php
use Symfony\Component\Serializer\Attribute\DiscriminatorMap;
use Symfony\Component\Serializer\Attribute\DiscriminatorMapType;

#[DiscriminatorMap(typeProperty: 'type')]
abstract class Pet
{
}

#[DiscriminatorMapType('cat', Pet::class)]
class Cat extends Pet
{
}
```

The bundle supports it out of the box, through the serializer metadata. When using the AutoMapper without the bundle,
the child classes cannot be discovered: pass a class metadata factory whose loader knows them.

```php
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactory;
use Symfony\Component\Serializer\Mapping\Loader\AttributeLoader;

$autoMapper = AutoMapper::create(classMetadataFactory: new ClassMetadataFactory(new AttributeLoader(discriminatorMapTypes: [
    Pet::class => ['cat' => Cat::class],
])));
```

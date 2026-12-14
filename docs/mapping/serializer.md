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

### `#[SerializedPath]`

The Symfony Serializer `#[SerializedPath]` attribute maps a property to a nested key of the array.

```php
use Symfony\Component\Serializer\Attribute\SerializedPath;

class User
{
    #[SerializedPath('[profile][name]')]
    public string $name; // mapped to and from ['profile' => ['name' => ...]]
}
```

>! [!NOTE]
> When mapping from an array, a `null` value at the end of the path is handled as a missing value. A path element
> containing a dot (`[first.name]`) is split into several nested keys.

[More information on the SerializedPath attribute](https://symfony.com/doc/current/serializer.html)

### Serialized names and paths per group

With `symfony/serializer` 8.2 or later, the `#[SerializedName]` and `#[SerializedPath]` attributes can be repeated and
bound to some groups. As with the Serializer, the name or path used depends on the groups of the context, in this order:

1. the first serialized path bound to one of these groups, in declaration order;
2. the serialized path not bound to any group, which wins over any serialized name;
3. the first serialized name bound to one of these groups, in declaration order;
4. the serialized name not bound to any group, or the name given by the name converter.

A serialized name and a serialized path bound to the same group are rejected with a `LogicException` when the mapper is
generated.

```php
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Attribute\SerializedPath;

class Book
{
    #[Groups(['public', 'admin'])]
    #[SerializedName('book_title', groups: 'public')]
    #[SerializedPath('[meta][title]', groups: 'admin')]
    public string $title;
}

$autoMapper->map($book, 'array', [MapperContext::GROUPS => ['public']]); // ['book_title' => ...]
$autoMapper->map($book, 'array', [MapperContext::GROUPS => ['admin']]);  // ['meta' => ['title' => ...]]
```

When mapping from an array, only the name or path selected by the groups is read: if it is missing, the property is
not mapped, even if the array contains another name of this property.

>! [!WARNING]
> Serialized paths, and serialized names bound to groups, are not applied when reading or writing JSON streams with the
> [JsonStreamer integration](../bundle/json-streamer.md): the property keeps its name, or the serialized name not bound to
> any group.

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

Some context options of the Symfony Serializer are not implemented by the AutoMapper. When one of them is passed with a
value other than its Symfony default, the normalizer declines the call (`supportsNormalization()` or
`supportsDenormalization()` returns `false`), so the next normalizer of the chain, usually the `ObjectNormalizer`, handles
it with the exact Symfony behaviour:

* when normalizing: `callbacks` (not empty), `max_depth_handler`, `preserve_empty_objects` and `empty_array_as_object`;
* when denormalizing: `callbacks` (not empty), `collect_denormalization_errors`, `collect_extra_attributes_errors`,
  `allow_extra_attributes` (set to `false`), `skip_invalid_attributes`, `disable_type_enforcement`, `filter_bool`,
  `enable_type_conversion` (whatever its value), `require_all_properties` and `allow_invalid_values`.

```php
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

$serializer = new Serializer([new AutoMapperNormalizer($autoMapper), new ObjectNormalizer()]);

// handled by the ObjectNormalizer, which throws a PartialDenormalizationException with all the errors
$serializer->denormalize($data, Book::class, context: [DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true]);
```

As the support depends on the context, the normalizer declares its supported types as not cacheable, and the Serializer
calls `supportsNormalization()` / `supportsDenormalization()` for each object it (de)normalizes. The objects nested in an
object mapped by the AutoMapper do not go through the Serializer.

>! [!WARNING]
> Only the context passed to the Serializer is checked: the default context of the Serializer (`default_context` of the
> `framework.serializer` configuration) is not seen by the normalizer, so those options must be passed in the context of
> the call to be handled by the `ObjectNormalizer`.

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

The bundle supports it through the serializer metadata, as long as the child classes are registered as autoconfigured
services: Symfony discovers the `#[DiscriminatorMapType]` attributes on the services only, so the child classes must be
in a path scanned by a service resource (e.g. `App\:` with `resource: '../src/'`) and not in an excluded one, like the
entities often are. Otherwise, register them with the `discriminatorMapTypes` argument of the
`serializer.mapping.attribute_loader` service.

When using the AutoMapper without the bundle, the child classes cannot be discovered: pass a class metadata factory
whose loader knows them.

```php
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactory;
use Symfony\Component\Serializer\Mapping\Loader\AttributeLoader;

$autoMapper = AutoMapper::create(classMetadataFactory: new ClassMetadataFactory(new AttributeLoader(discriminatorMapTypes: [
    Pet::class => ['cat' => Cat::class],
])));
```

# Configuration

AutoMapper ships with a default configuration that should work out of the box. However, you can customize it to your needs.

You need to create a `Configuration` object and pass it to the `AutoMapper::create()` method.

```php
use AutoMapper\Configuration;
use AutoMapper\AutoMapper;

$configuration = new Configuration(
    classPrefix: 'Mapper_'
    constructorStrategy: 'auto',
    dateTimeFormat: \DateTimeInterface::RFC3339,
    attributesChecking: true,
    groupsChecking: true,
    autoRegister: true,
    mapPrivateProperties: true,
    allowReadonlyTargetToPopulate: false,
    strictTypes: false,
    reloadStrategy: \AutoMapper\Loader\FileReloadStrategy::ON_CHANGE,
    allowExtraProperties: false,
    extractTypesFromGetter: false,
    discriminatorTypeFromObject: false,
    unionTriesEachClass: false,
    objectMapperNestedTransformReceivesSource: true,
    ungroupedContextIncludesAllProperties: true,
);
$autoMapper = AutoMapper::create(configuration: $configuration);
```

The `Configuration` object allows you to define the following options:

* `classPrefix` (default: `AutoMapper_`)

The prefix to use for the generated mappers class names. It can be useful to change it you have a different AutoMapper 
instance in your application and they should not conflict when mapping the same classes.

* `constructorStrategy` (default: `auto`)

If the generated mapper should use the constructor to instantiate the target. When set to auto, AutoMapper will use the
constructor if all mandatory properties are present in the source object, otherwise it will not use it.
Set it to `never` to never use the constructor.
Set it to `always` to always use the constructor, even if some mandatory properties are missing. In this cas you may need
to [provide a default value for the missing properties using the context](context.md).

* `dateTimeFormat` (default: `\DateTimeInterface::RFC3339`)

The format to use to transform a date from/to a string. It may be useful if all your dates are in a specific format and 
you want to avoid repeating the format in all your mappings.

* `attributesChecking` (default: `true`)

Setting this to false will not generate the code to check for `allowed_attributes` and `ignored_attributes` at runtime. 
Some applications may not need this feature and disabling it will improve the performance as it avoid a check for each 
property at runtime.

* `groupsChecking` (default: `true`)

Setting this to false will not generate the code to check for property `groups` at runtime. 
Some applications may not need this feature and disabling it will improve the performance as it avoid a check for each 
property at runtime.

* `autoRegister` (default: `true`)

AutoMapper generate the mappers on the fly when they are needed, also it store them in a cache directory. On the next
run it will try to fetch the mapper from the cache directory.

Caching on the fly may slow down the first request or the disk may not be writable resulting in an error in some environments.

Setting this to false will make the `AutoMapper` throw an exception if the mapper is not found in the cache directory.

This can be useful if you want to pre generate all the mappers and have tests to ensure that all the mappers are
generated.

* `mapPrivateProperties` (default: `true`)

When set to true, the generated mappers will map private and protected properties.

* `strictTypes` (default: `false`)

When set to true, the generated mappers will add `declare(strict_types=1);` at the top of the generated files.

* `reloadStrategy` (default: `FileReloadStrategy::ON_CHANGE`)

Allow specifying which strategy to use to reload the generated mappers. It can be one of the following:

  * `FileReloadStrategy::NEVER`: never reload the mapper, even if the source code changes. This is useful in production
    environments where you are sure that the source code will not change and avoid useless checks.
  * `FileReloadStrategy::ON_CHANGE`: reload the mapper only if the source code changes. This is a good compromise between
    performance and development convenience.
  * `FileReloadStrategy::ALWAYS`: reload the mapper each time it is needed. This is useful when debugging automapper itself, but
     it is not recommended for most cases as it will slow down the performance.

* `allowExtraProperties` (default: `false`)

Settings this to true will allow the mapper to map extra properties from the source object to the target object when
the source or the target implements the `ArrayAccess` interface.

* `extractTypesFromGetter` (default: `false`)

When set to true, the generated mappers will used the return type of the getters to determine the type of the property
even when writing to the property. This can be useful with covariance when the getter return a more specific type than the
setter.

* `discriminatorTypeFromObject` (default: `false`, will be `true` in 11.0)

When several types of a serializer `#[DiscriminatorMap]` map to the class of the source object, the type held by the
discriminator property of the object is written, like the Symfony Serializer does since 8.2. The property is read by
reflection, whatever its visibility. When the value is not one of the types of the class, or when this option is
`false`, the first type of the class is written.

* `unionTriesEachClass` (default: `false`, will be `true` in 11.0)

When an array is mapped into a property typed with a union of classes, like `Foo|Bar` or `array<Foo|Bar>`, each class
of the union is tried in order, and the first one whose constructor arguments are present in the array is used. When
this option is `false`, the same class of the union is always used. See [Property Type](../mapping/type.md#union-of-classes).

Not setting this option is deprecated: set it explicitly to `true` to opt in, or to `false` to keep the current behavior.

* `objectMapperNestedTransformReceivesSource` (default: `false`, will be `true` in 11.0)

Only used with the [Object Mapper integration](../bundle/object-mapper.md). When set to true, the class-level `transform`
of the `#[Map]` attribute of a nested object receives, like with the Symfony Object Mapper, this nested object as value,
the parent source and the parent target. Otherwise, it receives a new target instance, the nested object and `null`.
The transform of the root object always receives a new target instance, the source and `null`.
Not setting this option is deprecated, set it explicitly.

* `ungroupedContextIncludesAllProperties` (default: `false`, will be `true` in 11.0)

When set to true, like the Symfony Serializer, every property is mapped when the context has no groups or an empty
`groups` array, including the properties with a Symfony `#[Groups]` attribute. Otherwise, only the properties without
groups are mapped. The properties with groups defined by `#[MapTo]` or `#[MapFrom]` are still only mapped when the
context contains one of them. See [Groups](../mapping/groups.md#context-without-groups).

Not setting this option is deprecated: set it explicitly to `true` to opt in, or to `false` to keep the current behavior.

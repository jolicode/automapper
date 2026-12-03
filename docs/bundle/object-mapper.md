# Object Mapper integration

> [!WARNING]
> The object mapper integration is in a experimental state, and may change in the future.
> Some behavior may not be handled correctly, and some features may not be implemented.
>
> If you find a bug or missing feature, please report it on the [issue tracker](https://github.com/jolicode/automapper/issues).

This bundle provides a way to integrate with [Object Mapper Component of Symfony](https://symfony.com/doc/current/object_mapper.html) 
by reading the mapping metadata from the Object Mapper `#[Map]` attributes. and also by providing an
implementation of the `Symfony\Component\ObjectMapper\ObjectMapperInterface` interface using the 
AutoMapper library.

You have to enable the `object_mapper` option in the configuration to use this feature.

## Reverse mapping

Like the Symfony Object Mapper, a target class can declare the class it is mapped from with
`#[Map(source: Source::class)]`, so `$objectMapper->map($source)` finds the target without having to
give it. The bundle uses the metadata factory of the Symfony Object Mapper, which knows those classes
when they are discovered as services.

Without the bundle, pass the `ReverseClassObjectMapperMetadataFactory` of `symfony/object-mapper` (8.1 or
higher) with the list of the sources and their targets:

```php
use AutoMapper\ObjectMapper\ObjectMapper;
use Symfony\Component\ObjectMapper\Metadata\ReflectionObjectMapperMetadataFactory;
use Symfony\Component\ObjectMapper\Metadata\ReverseClassObjectMapperMetadataFactory;

$objectMapper = new ObjectMapper(
    autoMapper: $autoMapper,
    metadataFactory: new ReverseClassObjectMapperMetadataFactory(new ReflectionObjectMapperMetadataFactory(), [
        Source::class => Target::class,
    ]),
);
```

## Merging objects

Like the Symfony Object Mapper, the AutoMapper merges into the same target:

* the nested object of a property without `#[Map]` attribute, when its class is mapped to the same target class and the
  target has no property with this name: the values of the source itself, and the ones given to the target constructor,
  win over the merged ones;
* the objects that several `#[Map]` attributes map to the same target property.

There are some known differences with the Symfony Object Mapper:

* the objects are not merged when the `#[Map]` attribute of the nested class has an `if` condition or a `transform`;
* the nested objects to merge are detected from the declared type of the properties, not from their value at runtime.

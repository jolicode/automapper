# Property Type

When mapping properties, AutoMapper uses the property type to determine how to map the value from the source to the target. 

It works well when both source and target properties are object, but when mapping to or from a generic data structure 
like an array or `\stdClass`, the property type is not available.

In this case the type is, by default, transformed to a native PHP type (`int`, `float`, `string`, `bool`, `array`, `object`, `null`).

You can override this behavior by specifying the `sourcePropertyType` or `targetPropertyType` argument in the `#[MapTo]` or 
`#[MapFrom]` attributes. You can override the source type, the target type, or both, depending on the mapping direction.

```php
class Entity
{
    #[MapTo(target: 'array', targetPropertyType: 'int')]
    public string $number;
}
```

In this example, when mapping to an array, the `number` property will be converted to an `int` instead of a `string`.

This can also be useful when mapping to an object type with an union type, but you want to force a specific type during the mapping.

```php
class EntityDto
{
    #[MapTo(target: Entity::class, sourcePropertyType: 'int')]
    private int|float $value;
}
```

In this example we consider, that the source property is always an `int`, so AutoMapper will never consider 
the `float` type during the mapping.

## Generic types

Property types are read from PHPDoc (`@var`, `@param`, `@return`), including templates. With `symfony/type-info` and 
`symfony/property-info` 8.2 or later, a template declared in a parent class, an interface or a trait is resolved with the type 
given by the `@extends`, `@implements` or `@use` tag, and PHPDoc types are inherited from parent classes:

```php
/**
 * @template T of object
 */
class Box
{
    /** @var T */
    public $item;
}

/**
 * @extends Box<Circle>
 */
class CircleBox extends Box
{
}

// $circleBox->item is a Circle
$circleBox = $autoMapper->map(['item' => ['radius' => 1.5]], CircleBox::class);
```

## Array and object shapes

Array shapes (`array{name: string, age?: int}`) are mapped key by key, each value being transformed to the type declared
for its key. With `symfony/type-info` 8.1 or later, object shapes (`object{name: string, age?: int}`) are mapped the
same way to a `\stdClass`, and can be read from an object, a `\stdClass` or an array:

```php
class User
{
    /** @var object{name: string, age: int, address?: Address} */
    public object $profile;
}

// $user->profile is a \stdClass, with `age` cast to int and `address` mapped to an Address
$user = $autoMapper->map(['profile' => ['name' => 'Jane', 'age' => '30', 'address' => ['city' => 'Lille']]], User::class);
```

Optional keys are only mapped when they exist in the source. When reading from an object, only its public and initialized
properties are read.

## Union of classes

When an array is mapped into a property typed with a union of classes, like `Foo|Bar` or `array<Foo|Bar>`, the class
cannot be guessed from the value. By default the same class of the union is always used. Enable the
`unionTriesEachClass` [configuration option](../getting-started/configuration.md) (`union_tries_each_class` in the
bundle) to use the first class whose constructor arguments are present in the array: each class of the union is tried
in order, and the next one is used only when the array lacks the constructor arguments of the previous one (any other
error is not caught). When no class can be created, the error of the first class tried is thrown.

```php
class Foo
{
    public function __construct(public bool $foo) {}
}

class Bar
{
    public function __construct(public bool $bar) {}
}

class Container
{
    /** @param array<Foo|Bar> $items */
    public function __construct(public array $items) {}
}

$container = $autoMapper->map(['items' => [['foo' => true], ['bar' => true]]], Container::class);
// $container->items is [Foo, Bar] with the option enabled
```

> [!NOTE]
> Classes without required constructor arguments always match, so the order of the union matters: like the Symfony
> Serializer, the classes are tried in the alphabetical order of their full name. Use a discriminator map when the
> type is carried by the value.

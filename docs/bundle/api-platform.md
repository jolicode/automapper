# Api Platform integration

> [!WARNING]
> The api platform integration is in a experimental state, and may change in the future.
> Some behavior may not be handled correctly, and some features may not be implemented.
>
> If you find a bug or missing feature, please report it on the [issue tracker](https://github.com/jolicode/automapper/issues).

This bundle provides a way to integrate with [Api Platform](https://api-platform.com/) by generating the mappers for you.

It injects extra data in the mappers when we map a Resource class to or from an array.

You have to enable the `api_platform` option in the configuration to use this feature.

If you have custom normalizer with some logic inside you will have to convert this logic with our library way of doing things.
[See our migrate guide](migrate.md) for more information.

## Output DTOs

When an operation declares an `output` class, or when a class is mapped from a resource with `#[Mapper(source: ...)]`
(or the ObjectMapper `#[Map(source: ...)]`), this class is written as the resource in JSON-LD, including when it is
embedded in another object:

* its `@id` is the IRI of the item operation of the resource, built from the identifiers of the DTO: the properties
  marked with `#[ApiProperty(identifier: true)]`, or else the properties named as the identifiers of the resource;
* its `@type` is the type of the resource, and its `@context` the context of the resource.

```php
#[ApiResource(operations: [new Get(), new GetCollection()], output: BookOutput::class)]
class Book
{
    public ?int $id = null;
}

class BookOutput
{
    #[ApiProperty(identifier: true)]
    public int $reference;
}
```

The DTO does not need to be a resource.

Since API Platform 5.1, the `output` classes of the operations are resources themselves, and they are written as API
Platform writes them:

* an output class is a blank node, with its own `@id` (`/.well-known/genid/...`), `@type` and `@context`;
* unless the operations returning it are views: their item template (`itemUriTemplate` on a collection operation,
  `canonicalUriTemplate` on an item operation) resolves to the item operation of a resource. The output class is
  then written as this resource, as described above.

```php
#[ApiResource(operations: [
    new Get(uriTemplate: '/books/{id}'),
    new GetCollection(uriTemplate: '/book-cards', output: BookCard::class, itemUriTemplate: '/books/{id}'),
])]
class Book
{
    public ?int $id = null;
}
```

A mapper is generated for a class, not for an operation: an output class which is a view in some operations and not in
others is written as a blank node.

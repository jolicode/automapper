<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\SerializedNamePerGroup;

use AutoMapper\Attribute\MapFrom;
use AutoMapper\Attribute\MapTo;
use AutoMapper\Exception\LogicException;
use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;
use PHPUnit\Framework\Assert;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Serializer\Attribute\MaxDepth;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Attribute\SerializedPath;
use Symfony\Component\Serializer\Mapping\AttributeMetadata;

class Book
{
    // the first name bound to one of the context groups wins, in declaration order
    #[Groups(['public', 'admin', 'internal', 'other'])]
    #[SerializedName('book_title', groups: ['public', 'internal'])]
    #[SerializedName('admin_title', groups: 'admin')]
    #[SerializedName('bookTitle')]
    public string $title;

    // names and paths can be bound to different groups
    #[Groups(['public', 'admin', 'internal', 'other'])]
    #[SerializedPath('[meta][isbn]', groups: 'admin')]
    #[SerializedName('public_isbn', groups: 'public')]
    public string $isbn;

    #[Groups(['public', 'admin', 'internal', 'other'])]
    public string $author;
}

final readonly class Review
{
    public function __construct(
        #[Groups(['public', 'admin'])]
        #[SerializedName('public_rating', groups: 'public')]
        #[SerializedPath('[scores][rating]', groups: 'admin')]
        public int $rating,
    ) {
    }
}

// the serialized name of a property bound to a group is the default name of another property
class Person
{
    #[Groups(['v1', 'v2'])]
    #[SerializedName('name', groups: 'v1')]
    public string $fullName = 'Full';

    #[Groups(['v1', 'v2'])]
    #[SerializedName('nickname', groups: 'v1')]
    public string $name = 'Nick';
}

// custom mappings replace the serialized names bound to groups
class CustomMapping
{
    #[Groups(['public'])]
    #[SerializedName('public_ignored', groups: 'public')]
    #[MapFrom(source: 'array', ignore: true)]
    public string $ignored = 'default';

    #[Groups(['public'])]
    #[SerializedName('public_from', groups: 'public')]
    #[MapFrom(source: 'array', property: 'custom_from')]
    public string $from = 'default';

    #[Groups(['public'])]
    #[SerializedName('public_to', groups: 'public')]
    #[MapTo(target: 'array', property: 'custom_to')]
    public string $to = 'default';
}

class IgnoredAndMaxDepth
{
    #[Groups(['public'])]
    #[SerializedName('public_ignored', groups: 'public')]
    #[Ignore]
    public string $ignored = 'ignored';

    #[Groups(['public'])]
    public int $id;

    #[Groups(['public'])]
    #[SerializedName('public_child', groups: 'public')]
    #[MaxDepth(1)]
    public ?self $child = null;

    public function __construct(int $id, ?self $child = null)
    {
        $this->id = $id;
        $this->child = $child;
    }
}

class Conflict
{
    #[Groups(['public'])]
    #[SerializedName('public_name', groups: 'public')]
    #[SerializedPath('[public][name]', groups: 'public')]
    public string $name = 'name';
}

return (static function () {
    if (!method_exists(AttributeMetadata::class, 'getSerializedNames')) {
        Assert::markTestSkipped('Serialized names per group require symfony/serializer 8.2 or later.');
    }

    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    $book = new Book();
    $book->title = 'Dune';
    $book->isbn = '978-0441013593';
    $book->author = 'Frank Herbert';

    yield 'public' => $autoMapper->map($book, 'array', [MapperContext::GROUPS => ['public']]);
    yield 'admin' => $autoMapper->map($book, 'array', [MapperContext::GROUPS => ['admin']]);
    yield 'admin-and-public' => $autoMapper->map($book, 'array', [MapperContext::GROUPS => ['admin', 'public']]);
    yield 'other' => $autoMapper->map($book, 'array', [MapperContext::GROUPS => ['other']]);

    $data = [
        'book_title' => 'from public',
        'admin_title' => 'from admin',
        'bookTitle' => 'from default',
        'public_isbn' => 'isbn from public',
        'meta' => ['isbn' => 'isbn from admin'],
        'isbn' => 'isbn from default',
        'author' => 'Frank Herbert',
    ];

    yield 'array-public' => $autoMapper->map($data, Book::class, [MapperContext::GROUPS => ['public']]);
    yield 'array-admin' => $autoMapper->map($data, Book::class, [MapperContext::GROUPS => ['admin']]);
    yield 'array-other' => $autoMapper->map($data, Book::class, [MapperContext::GROUPS => ['other']]);
    // the name selected by the groups is missing: the property is missing, the other names are not used
    yield 'array-admin-missing' => $autoMapper->map(['bookTitle' => 'from default'], Book::class, [MapperContext::GROUPS => ['admin']]);

    yield 'constructor-public' => $autoMapper->map(new Review(4), 'array', [MapperContext::GROUPS => ['public']]);
    yield 'constructor-admin' => $autoMapper->map(new Review(4), 'array', [MapperContext::GROUPS => ['admin']]);
    yield 'constructor-array-public' => $autoMapper->map(['public_rating' => 3, 'scores' => ['rating' => 5]], Review::class, [MapperContext::GROUPS => ['public']]);
    yield 'constructor-array-admin' => $autoMapper->map(['public_rating' => 3, 'scores' => ['rating' => 5]], Review::class, [MapperContext::GROUPS => ['admin']]);

    yield 'collision-v1' => $autoMapper->map(new Person(), 'array', [MapperContext::GROUPS => ['v1']]);
    yield 'collision-v2' => $autoMapper->map(new Person(), 'array', [MapperContext::GROUPS => ['v2']]);
    yield 'collision-array-v1' => $autoMapper->map(['name' => 'Full from v1', 'nickname' => 'Nick from v1', 'fullName' => 'Full from v2'], Person::class, [MapperContext::GROUPS => ['v1']]);

    yield 'custom-array-public' => $autoMapper->map(['public_ignored' => 'x', 'public_from' => 'x', 'custom_from' => 'from custom'], CustomMapping::class, [MapperContext::GROUPS => ['public']]);
    yield 'custom-object-public' => $autoMapper->map(new CustomMapping(), 'array', [MapperContext::GROUPS => ['public']]);

    yield 'ignore-and-max-depth' => $autoMapper->map(new IgnoredAndMaxDepth(1, new IgnoredAndMaxDepth(2, new IgnoredAndMaxDepth(3))), 'array', [MapperContext::GROUPS => ['public']]);

    try {
        $autoMapper->map(new Conflict(), 'array', [MapperContext::GROUPS => ['public']]);

        yield 'conflict' => 'no exception';
    } catch (LogicException $e) {
        yield 'conflict' => $e->getMessage();
    }
})();

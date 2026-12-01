<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\SerializedNamePerGroup;

use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;
use PHPUnit\Framework\Assert;
use Symfony\Component\Serializer\Attribute\Groups;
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
})();

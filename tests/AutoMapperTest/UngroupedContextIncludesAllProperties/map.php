<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\UngroupedContextIncludesAllProperties;

use AutoMapper\Attribute\MapTo;
use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\Groups;

class Book
{
    public string $title = 'title';

    #[Groups(['read'])]
    public string $isbn = 'isbn';

    #[Groups(['internal'])]
    public string $notes = 'notes';

    #[MapTo(target: 'array', groups: ['admin'])]
    public string $price = 'price';
}

class BookInput
{
    public ?string $title = null;

    #[Groups(['write'])]
    public ?string $isbn = null;
}

return (static function () {
    $data = ['title' => 'title', 'isbn' => 'isbn'];

    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    yield 'disabled-no-groups' => $autoMapper->map(new Book(), 'array');

    yield 'disabled-empty-groups' => $autoMapper->map(new Book(), 'array', ['groups' => []]);

    yield 'disabled-to-object' => $autoMapper->map($data, BookInput::class);

    $autoMapper = AutoMapperBuilder::buildAutoMapper(classPrefix: 'UngroupedContextIncludesAllProperties_', ungroupedContextIncludesAllProperties: true);

    yield 'no-groups' => $autoMapper->map(new Book(), 'array');

    yield 'empty-groups' => $autoMapper->map(new Book(), 'array', ['groups' => []]);

    yield 'groups' => $autoMapper->map(new Book(), 'array', ['groups' => ['read']]);

    yield 'ignored-groups' => $autoMapper->map(new Book(), 'array', ['ignored_groups' => ['internal']]);

    yield 'to-object' => $autoMapper->map($data, BookInput::class);
})();

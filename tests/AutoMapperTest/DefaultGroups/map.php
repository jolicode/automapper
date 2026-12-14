<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\DefaultGroups;

use AutoMapper\Attribute\MapTo;
use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\Groups;

class Author
{
    public string $name = 'name';

    #[Groups(['custom'])]
    public string $email = 'email';

    #[MapTo(groups: ['AuthorDTO'])]
    public string $bio = 'bio';
}

class AuthorDTO
{
    public ?string $name = null;
    public ?string $email = null;
    public ?string $bio = null;
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    yield 'disabled' => $autoMapper->map(new Author(), AuthorDTO::class, ['groups' => ['Default']]);

    yield 'default' => $autoMapper->map(new Author(), AuthorDTO::class, ['groups' => ['Default'], 'enable_default_groups' => true]);

    yield 'source-class' => $autoMapper->map(new Author(), AuthorDTO::class, ['groups' => ['Author'], 'enable_default_groups' => true]);

    yield 'target-class' => $autoMapper->map(new Author(), AuthorDTO::class, ['groups' => ['AuthorDTO'], 'enable_default_groups' => true]);

    yield 'ignored-default' => $autoMapper->map(new Author(), AuthorDTO::class, ['ignored_groups' => ['Default'], 'enable_default_groups' => true]);

    yield 'ignored-class' => $autoMapper->map(new Author(), AuthorDTO::class, ['groups' => ['custom'], 'ignored_groups' => ['Author'], 'enable_default_groups' => true]);

    yield 'ignored-default-disabled' => $autoMapper->map(new Author(), AuthorDTO::class, ['ignored_groups' => ['Default']]);

    yield 'custom' => $autoMapper->map(new Author(), AuthorDTO::class, ['groups' => ['custom'], 'enable_default_groups' => true]);
})();

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\SerializerContextAttribute;

use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;

class Event
{
    #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    public ?\DateTimeImmutable $day = null;

    // without the attribute, the format of the context is used
    public ?\DateTimeImmutable $createdAt = null;

    // the direction specific contexts replace the common one
    #[Context(
        context: [DateTimeNormalizer::FORMAT_KEY => 'Y'],
        normalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'd/m/Y'],
        denormalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d H:i'],
    )]
    public ?\DateTimeImmutable $startAt = null;

    // only the common context applies between two objects
    #[Context(normalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'd/m/Y'])]
    public ?\DateTimeImmutable $endAt = null;
}

class EventDto
{
    public ?string $day = null;
    public ?string $createdAt = null;
    public ?string $startAt = null;
    public ?string $endAt = null;
}

class Grouped
{
    #[Groups(['extended', 'simple', 'other'])]
    #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    #[Context(normalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d H:i'], groups: ['extended'])]
    #[Context(denormalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'd/m/Y'], groups: ['simple'])]
    public ?\DateTimeImmutable $date = null;
}

#[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
#[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d H:i'], groups: ['extended'])]
class ClassLevel
{
    #[Groups(['extended', 'simple'])]
    public ?\DateTimeImmutable $date = null;

    #[Groups(['extended', 'simple'])]
    #[Context(denormalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'd/m/Y'], groups: ['simple'])]
    public ?\DateTimeImmutable $other = null;
}

final readonly class Promoted
{
    public function __construct(
        #[Context([DateTimeNormalizer::FORMAT_KEY => 'd/m/Y'])]
        public \DateTimeImmutable $date,
    ) {
    }
}

class Accessor
{
    private ?\DateTimeImmutable $date = null;

    #[Context(normalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    public function getDate(): ?\DateTimeImmutable
    {
        return $this->date;
    }

    #[Context(denormalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'd/m/Y'])]
    public function setDate(?\DateTimeImmutable $date): void
    {
        $this->date = $date;
    }
}

class Author
{
    #[Groups(['author'])]
    public string $name = 'Jane';

    #[Groups(['author:secret'])]
    public string $email = 'jane@example.com';
}

class Article
{
    #[Groups(['article'])]
    public string $title = 'Title';

    // the nested object is mapped with the groups of the attribute
    #[Groups(['article'])]
    #[Context(normalizationContext: [MapperContext::GROUPS => ['author']])]
    public Author $author;

    // the name of the property is resolved with the groups of the call, not the ones of its context
    #[Groups(['article', 'author'])]
    #[SerializedName('writer', groups: ['article'])]
    #[Context(normalizationContext: [MapperContext::GROUPS => ['author', 'author:secret']])]
    public Author $coAuthor;

    public function __construct()
    {
        $this->author = new Author();
        $this->coAuthor = new Author();
    }
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    $event = new Event();
    $event->day = new \DateTimeImmutable('2026-03-11 17:00:00', new \DateTimeZone('UTC'));
    $event->createdAt = new \DateTimeImmutable('2026-03-11 17:00:00', new \DateTimeZone('UTC'));
    $event->startAt = new \DateTimeImmutable('2026-03-11 17:00:00', new \DateTimeZone('UTC'));
    $event->endAt = new \DateTimeImmutable('2026-03-11 17:00:00', new \DateTimeZone('UTC'));

    yield 'normalize' => $autoMapper->map($event, 'array');
    yield 'normalize-context-wins' => $autoMapper->map($event, 'array', [MapperContext::DATETIME_FORMAT => 'H:i']);
    // the Serializer metadata merges the common context into each direction: between two objects, a common context
    // overridden in one direction (startAt) is not used
    yield 'object-to-object' => $autoMapper->map($event, EventDto::class);

    $denormalized = $autoMapper->map([
        'day' => '2026-03-11',
        'createdAt' => '2026-03-11T17:00:00+00:00',
        'startAt' => '2026-03-11 17:00',
    ], Event::class);

    yield 'denormalize' => [
        'day' => $denormalized->day->format('Y-m-d'),
        'createdAt' => $denormalized->createdAt->format('Y-m-d H:i'),
        'startAt' => $denormalized->startAt->format('Y-m-d H:i'),
    ];

    $grouped = new Grouped();
    $grouped->date = new \DateTimeImmutable('2026-03-11 17:00:00', new \DateTimeZone('UTC'));

    yield 'grouped-normalize' => [
        'none' => $autoMapper->map($grouped, 'array'),
        'extended' => $autoMapper->map($grouped, 'array', [MapperContext::GROUPS => ['extended']]),
        'simple' => $autoMapper->map($grouped, 'array', [MapperContext::GROUPS => ['simple']]),
        'other' => $autoMapper->map($grouped, 'array', [MapperContext::GROUPS => ['other']]),
    ];

    yield 'grouped-denormalize' => [
        'extended' => $autoMapper->map(['date' => '2026-03-11'], Grouped::class, [MapperContext::GROUPS => ['extended']])->date->format('Y-m-d'),
        'simple' => $autoMapper->map(['date' => '11/03/2026'], Grouped::class, [MapperContext::GROUPS => ['simple']])->date->format('Y-m-d'),
    ];

    $classLevel = new ClassLevel();
    $classLevel->date = new \DateTimeImmutable('2026-03-11 17:00:00', new \DateTimeZone('UTC'));
    $classLevel->other = new \DateTimeImmutable('2026-03-11 17:00:00', new \DateTimeZone('UTC'));

    yield 'class-level' => [
        'simple' => $autoMapper->map($classLevel, 'array', [MapperContext::GROUPS => ['simple']]),
        'extended' => $autoMapper->map($classLevel, 'array', [MapperContext::GROUPS => ['extended']]),
        'denormalize' => $autoMapper->map(['other' => '11/03/2026'], ClassLevel::class, [MapperContext::GROUPS => ['simple']])->other->format('Y-m-d'),
    ];

    $promoted = $autoMapper->map(['date' => '11/03/2026'], Promoted::class);

    yield 'promoted' => [
        'denormalize' => $promoted->date->format('Y-m-d'),
        'normalize' => $autoMapper->map(new Promoted(new \DateTimeImmutable('2026-03-11 17:00:00')), 'array'),
    ];

    $accessor = $autoMapper->map(['date' => '11/03/2026'], Accessor::class);

    yield 'accessor' => [
        'denormalize' => $accessor->getDate()->format('Y-m-d'),
        'normalize' => $autoMapper->map($accessor, 'array'),
    ];

    yield 'nested-groups' => $autoMapper->map(new Article(), 'array', [MapperContext::GROUPS => ['article']]);
})();

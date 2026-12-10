<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\SkipUninitializedWithoutAttributeChecking;

use AutoMapper\Attribute\Mapper;
use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;

#[Mapper(checkAttributes: false)]
class ArticlePatch
{
    public string $title;
    public ?string $description;
    private ?string $summary;

    public function setSummary(?string $summary): void
    {
        $this->summary = $summary;
    }
}

class CheckedArticlePatch
{
    private ?string $summary;

    public function setSummary(?string $summary): void
    {
        $this->summary = $summary;
    }
}

class Article
{
    public string $title = 'original title';
    public ?string $description = 'original description';
    public ?string $summary = 'original summary';
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper(mapPrivatePropertiesAndMethod: true);
    $context = [MapperContext::SKIP_UNINITIALIZED_VALUES => true];

    $patch = new ArticlePatch();
    $patch->description = null;

    yield 'uninitialized' => $autoMapper->map($patch, new Article(), $context);

    $patch = new ArticlePatch();
    $patch->title = 'new title';
    $patch->setSummary(null);

    yield 'initialized' => $autoMapper->map($patch, new Article(), $context);

    $patch = new CheckedArticlePatch();
    $patch->setSummary(null);

    yield 'initialized_with_attribute_checking' => $autoMapper->map($patch, new Article(), $context);
})();

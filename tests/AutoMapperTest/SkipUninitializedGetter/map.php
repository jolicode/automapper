<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\SkipUninitializedGetter;

use AutoMapper\Attribute\Mapper;
use AutoMapper\MapperContext;
use AutoMapper\Tests\AutoMapperBuilder;

class ArticlePatch
{
    private string $title;
    private ?string $description;

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }
}

#[Mapper(checkAttributes: false)]
class UncheckedArticlePatch
{
    private string $title;
    private ?string $description;

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }
}

class PrivateGetterArticlePatch
{
    private string $title;
    private ?string $description = null;

    private function getTitle(): string
    {
        return $this->title;
    }

    private function getDescription(): ?string
    {
        return $this->description;
    }
}

class Article
{
    public string $title = 'original title';
    public ?string $description = 'original description';
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();
    $context = [MapperContext::SKIP_UNINITIALIZED_VALUES => true];

    $patch = new ArticlePatch();
    $patch->setDescription(null);

    yield 'uninitialized' => $autoMapper->map($patch, new Article(), $context);

    $patch = new UncheckedArticlePatch();
    $patch->setDescription(null);

    yield 'uninitialized_without_attribute_checking' => $autoMapper->map($patch, new Article(), $context);

    $patch = new ArticlePatch();
    $patch->setTitle('new title');

    yield 'skip_null_values' => $autoMapper->map($patch, new Article(), [...$context, MapperContext::SKIP_NULL_VALUES => true]);

    $privateAutoMapper = AutoMapperBuilder::buildAutoMapper(mapPrivatePropertiesAndMethod: true);

    yield 'private_getter' => $privateAutoMapper->map(new PrivateGetterArticlePatch(), new Article(), $context);
})();

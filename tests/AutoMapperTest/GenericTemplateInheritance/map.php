<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\GenericTemplateInheritance;

use AutoMapper\Tests\AutoMapperBuilder;
use PHPUnit\Framework\Assert;
use Symfony\Component\PropertyInfo\PropertyNameExtractorInterface;
use Symfony\Component\TypeInfo\TypeContext\TypeContext;

class Circle
{
    public float $radius;
}

/**
 * @template T of object
 */
class Box
{
    /** @var T */
    public $item;

    /** @var list<T> */
    public array $items = [];
}

/**
 * @extends Box<Circle>
 */
class CircleBox extends Box
{
}

/**
 * @template-covariant T
 */
interface Container
{
    /**
     * @return T
     */
    public function getContent(): mixed;

    /**
     * @param T $content
     */
    public function setContent(mixed $content): void;
}

/**
 * @implements Container<Circle>
 */
class CircleContainer implements Container
{
    private mixed $content = null;

    public function getContent(): mixed
    {
        return $this->content;
    }

    public function setContent(mixed $content): void
    {
        $this->content = $content;
    }
}

/**
 * @template T
 */
trait HasPayload
{
    /** @var T */
    public $payload;
}

class CirclePayload
{
    /** @use HasPayload<Circle> */
    use HasPayload;
}

class Shape
{
    /** @var Circle */
    public $main;
}

class ShapeWithInheritedDoc extends Shape
{
    public $main;
}

class CircleDto
{
    public float $radius;
}

class CircleBoxDto
{
    public ?CircleDto $item = null;

    /** @var list<CircleDto> */
    public array $items = [];
}

return (static function () {
    if (!property_exists(TypeContext::class, 'inheritedTemplateTypes')) {
        Assert::markTestSkipped('Resolving templates from @extends, @implements and @use requires symfony/type-info >= 8.2.');
    }

    // PropertyNameExtractorInterface marks symfony/property-info 8.2, which also makes PhpStanExtractor
    // resolve inherited templates on accessors and inherit PHPDoc types from parent classes
    if (!interface_exists(PropertyNameExtractorInterface::class)) {
        Assert::markTestSkipped('Resolving templates from @extends, @implements and @use requires symfony/property-info >= 8.2.');
    }

    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    $data = ['item' => ['radius' => 1.5], 'items' => [['radius' => 2.5]]];

    yield 'array-to-extends' => $autoMapper->map($data, CircleBox::class);

    yield 'array-to-implements' => $autoMapper->map(['content' => ['radius' => 3.5]], CircleContainer::class);

    yield 'array-to-use' => $autoMapper->map(['payload' => ['radius' => 4.5]], CirclePayload::class);

    yield 'array-to-inherited-doc' => $autoMapper->map(['main' => ['radius' => 5.5]], ShapeWithInheritedDoc::class);

    $circleBox = $autoMapper->map($data, CircleBox::class);

    yield 'object-to-object' => $autoMapper->map($circleBox, CircleBoxDto::class);

    yield 'object-to-array' => $autoMapper->map($circleBox, 'array');
})();

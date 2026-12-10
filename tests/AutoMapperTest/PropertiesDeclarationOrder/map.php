<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\PropertiesDeclarationOrder;

use AutoMapper\Attribute\MapTo;
use AutoMapper\Tests\AutoMapperBuilder;

class Product
{
    public string $title = 'Lamp';

    #[MapTo(target: 'array', property: 'reference')]
    public int $id = 42;

    public float $price = 9.99;

    public string $color = 'red';

    #[MapTo(target: 'array', property: '@type')]
    public string $kind = 'Product';

    #[MapTo(target: 'array', property: '@id')]
    public string $iri = '/products/42';
}

return (static function () {
    yield 'sorted_by_name' => AutoMapperBuilder::buildAutoMapper()->map(new Product(), 'array');

    yield 'declaration_order' => AutoMapperBuilder::buildAutoMapper(classPrefix: 'DeclarationOrder_', propertiesInDeclarationOrder: true)->map(new Product(), 'array');
})();

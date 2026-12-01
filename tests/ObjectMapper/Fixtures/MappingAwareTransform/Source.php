<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(target: Target::class)]
class Source
{
    #[Map(transform: new MappingAwareTransform())]
    public string $inline = 'foo';

    #[Map(target: 'renamed', transform: MappingAwareTransform::class)]
    public string $service = 'bar';

    public ProvidedSource $provided;
}

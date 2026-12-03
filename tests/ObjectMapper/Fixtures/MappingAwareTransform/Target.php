<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MappingAwareTransform;

class Target
{
    public string $inline;
    public string $renamed;

    public ProvidedTarget $provided;
}

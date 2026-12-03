<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\Cycle;

class ItemTarget
{
    public RootTarget $parent;
    public string $name;
}

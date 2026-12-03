<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware\Cycle;

class RootTarget
{
    /** @var ItemTarget[] */
    public array $items;
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\ObjectMapperAware;

class Target
{
    public string $inline;
    public string $service;

    /** @var ItemTarget[] */
    public array $items;
}

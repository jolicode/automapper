<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MergeRepeatedMap;

class PromotedTarget
{
    public function __construct(
        public Profile $profile,
    ) {
    }
}

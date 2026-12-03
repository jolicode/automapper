<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\JsonStreamer;

final readonly class Money
{
    public function __construct(
        public int $amount,
        public string $currency,
    ) {
    }
}

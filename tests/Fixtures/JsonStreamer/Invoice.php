<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\JsonStreamer;

class Invoice
{
    public string $reference = '';
    public ?Money $total = null;
}

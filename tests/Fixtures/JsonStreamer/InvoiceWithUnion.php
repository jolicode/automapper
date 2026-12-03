<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\JsonStreamer;

class InvoiceWithUnion
{
    public Money|string|null $total = null;
    public Money|int|null $discount = null;
}

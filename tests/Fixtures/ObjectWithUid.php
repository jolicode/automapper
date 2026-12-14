<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures;

use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

class ObjectWithUid
{
    public function __construct(
        public Uuid $uuid,
        public Ulid $ulid,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\JsonStreamer;

use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

class Event
{
    public Uuid $id;
    public Ulid $ulid;
    public \DateTimeImmutable $startAt;
    public \DateInterval $duration;
}

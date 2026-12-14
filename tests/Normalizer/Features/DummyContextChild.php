<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Normalizer\Features;

use Symfony\Component\Serializer\Attribute\Context;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
class DummyContextChild extends Context
{
}

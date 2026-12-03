<?php

declare(strict_types=1);

namespace AutoMapper\Tests\ObjectMapper\Fixtures\MergeRepeatedMap;

use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(target: PromotedTarget::class)]
class PromotedSource
{
    #[Map(target: 'profile')]
    public Identity $identity;

    #[Map(target: 'profile')]
    public Contact $contact;
}

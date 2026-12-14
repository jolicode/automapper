<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\Normalizer;

class DefaultGroupsTalkDummy
{
    public string $title = 'Keynote';

    public function getTitle(): string
    {
        return $this->title;
    }
}

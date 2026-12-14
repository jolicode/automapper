<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\SerializedNameOnAccessorNamedProperty;

use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Attribute\SerializedPath;

class Subscription
{
    #[SerializedName('get_ready')]
    private bool $getReady = false;

    #[SerializedName('has_answers')]
    private bool $hasAnswers = true;

    #[SerializedName('can_subscribe')]
    private bool $canSubscribe = false;

    #[SerializedName('is_active')]
    private bool $isActive = true;

    public function getReady(): bool
    {
        return $this->getReady;
    }

    public function hasAnswers(): bool
    {
        return $this->hasAnswers;
    }

    public function canSubscribe(): bool
    {
        return $this->canSubscribe;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }
}

class PublicSubscription
{
    #[SerializedName('is_active')]
    public bool $isActive = true;

    public function isActive(): bool
    {
        return $this->isActive;
    }
}

class PathSubscription
{
    #[SerializedPath('[flags][active]')]
    private bool $isActive = true;

    public function isActive(): bool
    {
        return $this->isActive;
    }
}

class NoSerializedNameSubscription
{
    private bool $isActive = true;

    public function isActive(): bool
    {
        return $this->isActive;
    }
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    yield 'private' => $autoMapper->map(new Subscription(), 'array');
    yield 'public' => $autoMapper->map(new PublicSubscription(), 'array');
    yield 'path' => $autoMapper->map(new PathSubscription(), 'array');
    yield 'no-serialized-name' => $autoMapper->map(new NoSerializedNameSubscription(), 'array');
})();

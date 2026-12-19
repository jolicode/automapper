<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Bundle\Resources\App;

use ApiPlatform\Metadata\Resource\Factory\ViewResolverFactoryInterface;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Serializer\Attribute\DiscriminatorMapType;

class AppKernel extends Kernel
{
    use MicroKernelTrait;

    public function __construct(
        string $environment,
        bool $debug,
        private ?string $additionalConfigFile = null,
    ) {
        parent::__construct($environment, $debug);
    }

    protected function buildContainer(): ContainerBuilder
    {
        $containerBuilder = parent::buildContainer();

        if (class_exists(DiscriminatorMapType::class)) {
            $this->getContainerLoader($containerBuilder)->load(__DIR__ . '/../config/discriminator-map-type.yaml');
        }

        if (interface_exists(ViewResolverFactoryInterface::class)) {
            $this->getContainerLoader($containerBuilder)->load(__DIR__ . '/../config/api-platform-views.yaml');
        }

        if ($this->additionalConfigFile) {
            $this->getContainerLoader($containerBuilder)->load($this->additionalConfigFile);
        }

        return $containerBuilder;
    }

    public function getProjectDir(): string
    {
        return __DIR__ . '/..';
    }

    public function getCacheDir(): string
    {
        if ($this->getEnvironment() === 'dev') {
            return parent::getCacheDir();
        }

        return parent::getCacheDir() . '/' . md5($this->additionalConfigFile ?? '');
    }
}

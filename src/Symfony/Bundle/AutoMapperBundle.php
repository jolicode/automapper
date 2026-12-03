<?php

declare(strict_types=1);

namespace AutoMapper\Symfony\Bundle;

use AutoMapper\Symfony\Bundle\DependencyInjection\AutoMapperExtension;
use AutoMapper\Symfony\Bundle\DependencyInjection\Compiler\DoctrineCompilerPass;
use AutoMapper\Symfony\Bundle\DependencyInjection\Compiler\JsonStreamerDefaultOptionsPass;
use AutoMapper\Symfony\Bundle\DependencyInjection\Compiler\JsonStreamerValueObjectPass;
use AutoMapper\Symfony\Bundle\DependencyInjection\Compiler\MapperServiceLocatorPass;
use AutoMapper\Symfony\Bundle\DependencyInjection\Compiler\TransformerFactoryPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class AutoMapperBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new DoctrineCompilerPass());
        // registers mapper services, so it must run before the mapper service locator is built
        $container->addCompilerPass(new JsonStreamerValueObjectPass());
        $container->addCompilerPass(new MapperServiceLocatorPass());
        $container->addCompilerPass(new TransformerFactoryPass());
        $container->addCompilerPass(new JsonStreamerDefaultOptionsPass());
    }

    public function getContainerExtension(): ?ExtensionInterface
    {
        return new AutoMapperExtension();
    }
}

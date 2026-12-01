<?php

declare(strict_types=1);

namespace AutoMapper\Symfony\Bundle\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Applies the `json_streamer.default_options` configuration (Symfony 8.1+) to the AutoMapper
 * reader and writer, which replace the Symfony ones receiving them.
 */
class JsonStreamerDefaultOptionsPass implements CompilerPassInterface
{
    private const string PARAMETER = '.json_streamer.default_options';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('automapper.json_streamer.stream_reader') || !$container->hasParameter(self::PARAMETER)) {
            return;
        }

        foreach (['reader', 'writer'] as $kind) {
            $container->getDefinition("automapper.json_streamer.stream_{$kind}")
                ->setArgument('$defaultOptions', '%' . self::PARAMETER . '%');
        }
    }
}

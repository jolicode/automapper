<?php

declare(strict_types=1);

namespace AutoMapper\Symfony\Bundle\DependencyInjection\Compiler;

use AutoMapper\JsonStreamer\ValueObjectPropertyTransformer;
use AutoMapper\ValueObjectTypes;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\JsonStreamer\Transformer\ValueObjectTransformerInterface;

/**
 * Lets the value objects having a Symfony JsonStreamer value object transformer be streamed by
 * that transformer, instead of being mapped by the AutoMapper as regular objects.
 */
class JsonStreamerValueObjectPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('automapper.json_streamer.stream_reader') || !interface_exists(ValueObjectTransformerInterface::class)) {
            return;
        }

        $valueObjectClasses = [];

        foreach ($container->findTaggedServiceIds('json_streamer.value_object_transformer', true) as $id => $_) {
            $class = $container->getParameterBag()->resolveValue($container->getDefinition($id)->getClass());

            // Symfony validates the tagged services itself
            if (!\is_string($class) || !is_a($class, ValueObjectTransformerInterface::class, true)) {
                continue;
            }

            $valueObjectClass = $class::getValueObjectClassName();
            $valueObjectClasses[] = $valueObjectClass;

            // the built-in value objects keep their AutoMapper transformers when nested
            if (ValueObjectTypes::isUnsupported($valueObjectClass)) {
                continue;
            }

            $container->setDefinition(
                'automapper.json_streamer.value_object_property_transformer.' . $id,
                (new Definition(ValueObjectPropertyTransformer::class, [new Reference($id), $valueObjectClass]))
                    ->addTag('automapper.property_transformer_support')
                    ->addTag('automapper.mapper_service'),
            );
        }

        foreach (['reader', 'writer'] as $kind) {
            $container->getDefinition("automapper.json_streamer.stream_{$kind}")
                ->setArgument('$valueObjectClasses', array_values(array_unique($valueObjectClasses)));
        }
    }
}

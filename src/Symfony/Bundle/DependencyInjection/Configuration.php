<?php

declare(strict_types=1);

namespace AutoMapper\Symfony\Bundle\DependencyInjection;

use AutoMapper\ConstructorStrategy;
use AutoMapper\Loader\FileReloadStrategy;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Symfony\Component\Serializer\SerializerInterface;

readonly class Configuration implements ConfigurationInterface
{
    /**
     * @return TreeBuilder<'array'>
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('automapper');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->scalarNode('class_prefix')->defaultValue('Symfony_Mapper_')->end()
                ->enumNode('constructor_strategy')
                    ->values(array_map(static fn (ConstructorStrategy $strategy) => $strategy->value, ConstructorStrategy::cases()))
                    ->defaultValue(ConstructorStrategy::AUTO->value)
                ->end()
                ->scalarNode('date_time_format')->defaultValue(\DateTimeInterface::RFC3339)->end()
                ->booleanNode('check_attributes')->defaultTrue()->end()
                ->booleanNode('check_groups')->defaultTrue()->end()
                ->booleanNode('auto_register')->defaultTrue()->end()
                ->booleanNode('map_private_properties')->defaultFalse()->end()
                ->booleanNode('allow_readonly_target_to_populate')->defaultFalse()->end()
                ->booleanNode('discriminator_type_from_object')->defaultNull()->end()
                ->booleanNode('union_tries_each_class')->defaultNull()->end()
                ->booleanNode('ungrouped_context_includes_all_properties')
                    ->info('Map every property, including the ones with serializer groups, when the context has no groups, like Symfony. Not setting it is deprecated, it will default to true in 11.0.')
                    ->defaultNull()
                ->end()
                ->booleanNode('properties_in_declaration_order')->defaultFalse()->info('Map the properties in their declaration order, instead of sorting them by name.')->end()
                ->arrayNode('normalizer')
                    ->children()
                        ->booleanNode('enabled')->defaultFalse()->end()
                        ->booleanNode('only_registered_mapping')->defaultFalse()->end()
                        ->integerNode('priority')->defaultValue(1000)->end()
                    ->end()
                    ->addDefaultsIfNotSet()
                ->end()
                ->arrayNode('json_streamer')
                    ->info('Replace the symfony/json-streamer reader and writer with the AutoMapper ones.')
                    ->children()
                        ->booleanNode('enabled')->defaultFalse()->end()
                        ->booleanNode('only_registered_mapping')->defaultFalse()->end()
                    ->end()
                    ->addDefaultsIfNotSet()
                ->end()
                ->booleanNode('serializer_attributes')->defaultValue(interface_exists(SerializerInterface::class))->end()
                ->booleanNode('api_platform')->defaultFalse()->end()
                ->booleanNode('object_mapper')->defaultFalse()->end()
                ->booleanNode('object_mapper_nested_transform_receives_source')
                    ->info('Give to the class-level ObjectMapper transform of a nested object this object, the parent source and the parent target, like Symfony. Not setting it is deprecated, it will default to true in 11.0.')
                    ->defaultNull()
                ->end()
                ->booleanNode('doctrine')->defaultFalse()->end()
                ->scalarNode('name_converter')->defaultNull()->end()
                ->arrayNode('loader')
                    ->children()
                        ->booleanNode('eval')->defaultFalse()->end()
                        ->scalarNode('cache_dir')->defaultValue('%kernel.cache_dir%/automapper')->end()
                        ->enumNode('reload_strategy')->values(array_map(static fn (FileReloadStrategy $value) => $value->value, FileReloadStrategy::cases()))->defaultNull()->end()
                    ->end()
                    ->addDefaultsIfNotSet()
                ->end()
                ->arrayNode('mapping')
                    ->children()
                        ->arrayNode('paths')
                            ->scalarPrototype()->end()
                        ->end()
                        ->arrayNode('mappers')
                            ->arrayPrototype()
                                ->children()
                                    ->scalarNode('source')->defaultValue('array')->end()
                                    ->scalarNode('target')->defaultValue('array')->end()
                                    ->booleanNode('reverse')->defaultFalse()->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                    ->addDefaultsIfNotSet()
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}

<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use AutoMapper\Configuration;
use AutoMapper\Transformer\ArrayShapeTransformerFactory;
use AutoMapper\Transformer\ArrayTransformerFactory;
use AutoMapper\Transformer\BuiltinTransformerFactory;
use AutoMapper\Transformer\ChainTransformerFactory;
use AutoMapper\Transformer\CopyTransformerFactory;
use AutoMapper\Transformer\DateIntervalTransformerFactory;
use AutoMapper\Transformer\DateTimeTransformerFactory;
use AutoMapper\Transformer\DateTimeZoneTransformerFactory;
use AutoMapper\Transformer\DoctrineCollectionTransformerFactory;
use AutoMapper\Transformer\EnumTransformerFactory;
use AutoMapper\Transformer\MixedTransformerFactory;
use AutoMapper\Transformer\MultipleTransformerFactory;
use AutoMapper\Transformer\NullableTargetTransformerFactory;
use AutoMapper\Transformer\NullableTransformerFactory;
use AutoMapper\Transformer\NumberTransformerFactory;
use AutoMapper\Transformer\ObjectTransformerFactory;
use AutoMapper\Transformer\SymfonyUidTransformerFactory;
use AutoMapper\Transformer\TransformerFactoryInterface;
use AutoMapper\Transformer\UniqueTypeTransformerFactory;

return static function (ContainerConfigurator $container) {
    $container->services()
        ->set(ChainTransformerFactory::class)
            ->args([
                [], // transformers list from DI
            ])
            ->alias(TransformerFactoryInterface::class, ChainTransformerFactory::class)

        ->set(MultipleTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => 1003])

        ->set(NullableTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => 1002])

        ->set(NullableTargetTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => 1001])

        ->set(UniqueTypeTransformerFactory::class)
            ->args([service(Configuration::class)])
            ->tag('automapper.transformer_factory', ['priority' => 1000])

        ->set(DateTimeTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => -1000])

        ->set(NumberTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => -1000])

        ->set(DateIntervalTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => -1000])

        ->set(DateTimeZoneTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => -1000])

        ->set(DoctrineCollectionTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => -1000])

        ->set(BuiltinTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => -1001])

        ->set(ArrayShapeTransformerFactory::class)
            ->args([service('automapper.property_info.source_type_extractor')])
            ->tag('automapper.transformer_factory', ['priority' => -1002])

        ->set(ArrayTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => -1003])

        ->set(ObjectTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => -1004])

        ->set(EnumTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => -1005])

        ->set(MixedTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => -1006])

        ->set(CopyTransformerFactory::class)
            ->tag('automapper.transformer_factory', ['priority' => -1007])

        ->set(SymfonyUidTransformerFactory::class)
    ;
};

<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\MapperContext;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;

/**
 * Maps a nested object into the target being mapped, instead of into a property of this target.
 *
 * @internal
 */
final readonly class MergeIntoTargetTransformer implements TransformerInterface, DependentTransformerInterface
{
    /**
     * @param class-string<object> $source
     * @param class-string<object> $target
     */
    public function __construct(
        private string $source,
        private string $target,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /*
         * $this->mappers['Mapper_Source_Target']->map($input, MapperContext::withNewContext($context, 'property', $result));
         */
        return [new Expr\MethodCall(new Expr\ArrayDimFetch(
            new Expr\PropertyFetch(new Expr\Variable('this'), 'mappers'),
            new Scalar\String_($this->getDependencyName())
        ), 'map', [
            new Arg($input),
            new Arg(new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'withNewContext', [
                new Arg(new Expr\Variable('context')),
                new Arg(new Scalar\String_($propertyMapping->source->property)),
                new Arg($target),
            ])),
        ]), []];
    }

    public function getDependencies(): array
    {
        return [new MapperDependency($this->getDependencyName(), $this->source, $this->target)];
    }

    private function getDependencyName(): string
    {
        return 'Mapper_' . $this->source . '_' . $this->target;
    }
}

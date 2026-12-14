<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\MapperContext;
use AutoMapper\Metadata\PropertyMetadata;
use AutoMapper\ObjectMapper\PreservedProperties;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;

use function AutoMapper\PhpParser\create_expr_array_item;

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
     * @param list<string>         $preservedProperties the properties of the target written by its constructor, which win over the merged values
     */
    public function __construct(
        private string $source,
        private string $target,
        private array $preservedProperties = [],
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /*
         * $this->mappers['Mapper_Source_Target']->map($input, MapperContext::withNewContext($context, 'property', $result));
         */
        $mapExpr = new Expr\MethodCall(new Expr\ArrayDimFetch(
            new Expr\PropertyFetch(new Expr\Variable('this'), 'mappers'),
            new Scalar\String_($this->getDependencyName())
        ), 'map', [
            new Arg($input),
            new Arg(new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'withNewContext', [
                new Arg(new Expr\Variable('context')),
                new Arg(new Scalar\String_($propertyMapping->source->property)),
                new Arg($target),
                ...(null !== $propertyMapping->attributeAlias ? [new Arg(new Scalar\String_($propertyMapping->attributeAlias))] : []),
            ])),
        ]);

        if (!$this->preservedProperties) {
            return [$mapExpr, []];
        }

        /*
         * $preserved = PreservedProperties::snapshot($result, ['property']);
         * PreservedProperties::restore($this->mappers['Mapper_Source_Target']->map(...), $preserved);
         */
        $preservedVar = new Expr\Variable($uniqueVariableScope->getUniqueName('preserved'));

        return [
            new Expr\StaticCall(new Name\FullyQualified(PreservedProperties::class), 'restore', [
                new Arg($mapExpr),
                new Arg($preservedVar),
            ]),
            [
                new Stmt\Expression(new Expr\Assign($preservedVar, new Expr\StaticCall(new Name\FullyQualified(PreservedProperties::class), 'snapshot', [
                    new Arg($target),
                    new Arg(new Expr\Array_(array_map(static fn (string $property) => create_expr_array_item(new Scalar\String_($property)), $this->preservedProperties))),
                ]))),
            ],
        ];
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

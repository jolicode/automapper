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
 * Maps a nested object into the object already written in the target property, when it is an instance of the class
 * the nested object is mapped to, or into a new object otherwise.
 *
 * @internal
 */
final readonly class MergeIntoPropertyTransformer implements TransformerInterface, DependentTransformerInterface, AssignedByReferenceTransformerInterface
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
        if (null !== $existingValue) {
            // the value already computed, like a constructor argument: $existingValue instanceof Target ? $existingValue : null
            $existingValue = new Expr\Ternary(
                new Expr\Instanceof_($existingValue, new Name\FullyQualified($this->target)),
                $existingValue,
                new Expr\ConstFetch(new Name('null'))
            );
        } elseif (null === $propertyMapping->target->readAccessor) {
            $existingValue = new Expr\ConstFetch(new Name('null'));
        } else {
            // ($isDefined ? $result->property : null) instanceof Target ? $result->property : null
            $readExpression = $propertyMapping->target->readAccessor->getExpression($target);
            $isDefined = $propertyMapping->target->readAccessor->getIsDefinedExpression($target);

            $existingValue = new Expr\Ternary(
                new Expr\Instanceof_(
                    null !== $isDefined ? new Expr\Ternary($isDefined, $readExpression, new Expr\ConstFetch(new Name('null'))) : $readExpression,
                    new Name\FullyQualified($this->target)
                ),
                $readExpression,
                new Expr\ConstFetch(new Name('null'))
            );
        }

        /*
         * $this->mappers['Mapper_Source_Target']->map($input, MapperContext::withNewContext($context, 'property', $existingValue));
         */
        return [new Expr\MethodCall(new Expr\ArrayDimFetch(
            new Expr\PropertyFetch(new Expr\Variable('this'), 'mappers'),
            new Scalar\String_($this->getDependencyName())
        ), 'map', [
            new Arg($input),
            new Arg(new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'withNewContext', [
                new Arg(new Expr\Variable('context')),
                new Arg(new Scalar\String_($propertyMapping->source->property)),
                new Arg($existingValue),
                ...(null !== $propertyMapping->attributeAlias ? [new Arg(new Scalar\String_($propertyMapping->attributeAlias))] : []),
            ])),
        ]), []];
    }

    public function assignByRef(): bool
    {
        return true;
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

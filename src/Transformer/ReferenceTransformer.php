<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\AttributeReference\Reference;
use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\Metadata\PropertyMetadata;
use AutoMapper\ObjectMapper\TransformCaller;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;

final readonly class ReferenceTransformer implements TransformerInterface, ReentrantTransformerInterface
{
    public function __construct(
        private Reference $reference,
        private bool $objectMapperTransformer = false,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        $attributeExpr = $this->reference->getAttributeExpression();

        if ($this->objectMapperTransformer) {
            /** TransformCaller::call(AttributeInstance::get(...)->transform, AttributeInstance::get(...), $value, $source, $result, $context, 'sourceProperty', 'targetProperty') */
            return [
                new Expr\StaticCall(new Name\FullyQualified(TransformCaller::class), 'call', [
                    new Arg(new Expr\PropertyFetch($attributeExpr, 'transform')),
                    new Arg($attributeExpr),
                    new Arg($input),
                    new Arg($source),
                    new Arg(new Expr\Variable('result')),
                    new Arg(new Expr\Variable('context')),
                    new Arg(new Scalar\String_($propertyMapping->source->property)),
                    new Arg(new Scalar\String_($propertyMapping->target->property)),
                ]), [],
            ];
        }

        /** (AttributeInstance::get($attributeClassName, $index, $reference)->transformer)($value, $source, $context) */
        return [
            new Expr\FuncCall(new Expr\PropertyFetch($attributeExpr, 'transformer'), [
                new Arg($input),
                new Arg($source),
                new Arg(new Expr\Variable('context')),
            ]), [],
        ];
    }

    public function isReentrant(): bool
    {
        return $this->objectMapperTransformer;
    }
}

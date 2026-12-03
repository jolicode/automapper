<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\AttributeReference\AttributeInstance;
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
        $reflectionReferenceExpr = $this->reference->getReferenceExpression();

        /** AttributeInstance::get($attributeClassName, $index, $reference) */
        $attributeExpr = new Expr\StaticCall(
            new Name\FullyQualified(AttributeInstance::class),
            'get',
            [
                new Arg(new Scalar\String_($this->reference->attributeClassName)),
                new Arg($reflectionReferenceExpr),
                new Arg(new Scalar\Int_($this->reference->attributeIndex)),
            ]
        );

        if ($this->objectMapperTransformer) {
            /** TransformCaller::call(AttributeInstance::get(...)->transform, $value, $source, null, $context) */
            return [
                new Expr\StaticCall(new Name\FullyQualified(TransformCaller::class), 'call', [
                    new Arg(new Expr\PropertyFetch($attributeExpr, 'transform')),
                    new Arg($input),
                    new Arg($source),
                    new Arg(new Expr\ConstFetch(new Name('null'))),
                    new Arg(new Expr\Variable('context')),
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

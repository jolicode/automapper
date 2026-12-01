<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;

/**
 * Transform an ISO 8601 duration string, optionally signed, to a \DateInterval object.
 *
 * @internal
 */
final readonly class StringToDateIntervalTransformer implements TransformerInterface, CheckTypeInterface
{
    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        $valueVar = new Expr\Variable($uniqueVariableScope->getUniqueName('intervalValue'));
        $intervalVar = new Expr\Variable($uniqueVariableScope->getUniqueName('interval'));

        /*
         * $intervalValue = $input;
         * $interval = new \DateInterval(\ltrim($intervalValue, '+-'));
         * $interval->invert = (int) \str_starts_with($intervalValue, '-');
         */
        return [$intervalVar, [
            new Stmt\Expression(new Expr\Assign($valueVar, $input)),
            new Stmt\Expression(new Expr\Assign($intervalVar, new Expr\New_(new Name\FullyQualified(\DateInterval::class), [
                new Arg(new Expr\FuncCall(new Name\FullyQualified('ltrim'), [new Arg($valueVar), new Arg(new Scalar\String_('+-'))])),
            ]))),
            new Stmt\Expression(new Expr\Assign(
                new Expr\PropertyFetch($intervalVar, 'invert'),
                new Expr\Cast\Int_(new Expr\FuncCall(new Name\FullyQualified('str_starts_with'), [new Arg($valueVar), new Arg(new Scalar\String_('-'))])),
            )),
        ]];
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        /* is_string($input) */
        return new Expr\FuncCall(new Name('is_string'), [new Arg($input)]);
    }
}

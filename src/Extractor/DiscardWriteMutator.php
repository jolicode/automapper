<?php

declare(strict_types=1);

namespace AutoMapper\Extractor;

use PhpParser\Node\Expr;

/**
 * Evaluates the transformed value without writing it, for transformers writing into the target themselves.
 *
 * @internal
 */
final readonly class DiscardWriteMutator implements WriteMutatorInterface
{
    public function getExpression(Expr $output, Expr $value, bool $byRef = false): Expr
    {
        return $value;
    }

    public function getRemoveExpression(Expr $object, Expr $value): ?Expr
    {
        return null;
    }

    public function getHydrateCallback(string $className): ?Expr
    {
        return null;
    }

    public function isAdderRemover(): bool
    {
        return false;
    }
}

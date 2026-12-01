<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use Symfony\Component\Uid\Ulid;

/**
 * Transform a string to a Symfony Uid object.
 *
 * @author Baptiste Leduc <baptiste.leduc@gmail.com>
 *
 * @internal
 */
final readonly class StringToSymfonyUidTransformer implements TransformerInterface, CheckTypeInterface
{
    public function __construct(
        private string $className,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /*
         * Create a Symfony Uid object from a string, in any of the Uid formats.
         *
         * 36 === \strlen($input) ? new \Symfony\Component\Uid\Uuid($input) : \Symfony\Component\Uid\Uuid::fromString($input);
         *
         * The constructor keeps the exact target class for the canonical format (36 characters for
         * an uuid, 26 for an ulid), the other formats are converted by fromString().
         */
        $canonicalLength = is_a($this->className, Ulid::class, true) ? 26 : 36;

        return [
            new Expr\Ternary(
                new Expr\BinaryOp\Identical(new Scalar\Int_($canonicalLength), new Expr\FuncCall(new Name\FullyQualified('strlen'), [new Arg($input)])),
                new Expr\New_(new Name($this->className), [new Arg($input)]),
                new Expr\StaticCall(new Name($this->className), 'fromString', [new Arg($input)]),
            ),
            [],
        ];
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        /* is_string($input) */
        return new Expr\FuncCall(new Name('is_string'), [new Arg($input)]);
    }
}

<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\MapperContext;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use Symfony\Component\Uid\AbstractUid;

/**
 * Transform a Symfony Uid object to a string.
 *
 * @author Joel Wurtz <jwurtz@jolicode.com>
 *
 * @internal
 */
final readonly class SymfonyUidToStringTransformer implements TransformerInterface, CheckTypeInterface
{
    public function __construct(
        private bool $isUlid,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /*
         * Create a string from a Symfony Uid object, in the format asked by the context.
         *
         * match ($context[MapperContext::UID_FORMAT] ?? null) {
         *     'base58' => $input->toBase58(),
         *     'base32' => $input->toBase32(),
         *     'rfc4122' => $input->toRfc4122(),
         *     default => $input->toBase32(), // ulid, or $input->toRfc4122() for uuid
         * };
         */
        $arms = [];
        foreach (['base58' => 'toBase58', 'base32' => 'toBase32', 'rfc4122' => 'toRfc4122'] as $format => $method) {
            $arms[] = new Node\MatchArm([new Scalar\String_($format)], new Expr\MethodCall($input, $method));
        }
        $arms[] = new Node\MatchArm(null, new Expr\MethodCall($input, $this->isUlid ? 'toBase32' : 'toRfc4122'));

        return [
            new Expr\Match_(
                new Expr\BinaryOp\Coalesce(
                    new Expr\ArrayDimFetch(new Expr\Variable('context'), new Scalar\String_(MapperContext::UID_FORMAT)),
                    new Expr\ConstFetch(new Name('null')),
                ),
                $arms,
            ),
            [],
        ];
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        /* $input instanceof \Symfony\Component\Uid\AbstractUid */
        return new Expr\Instanceof_($input, new Name\FullyQualified(AbstractUid::class));
    }
}

<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Exception\InvalidArgumentException;
use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\MapperContext;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Arg;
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
         * Create a string from a Symfony Uid object, in the format asked by the context if any.
         *
         * isset($context[MapperContext::UID_FORMAT])
         *     ? SymfonyUidToStringTransformer::formatUid($input, $context[MapperContext::UID_FORMAT])
         *     : $input->toRfc4122(); // or $input->toBase32() for an ulid
         */
        $formatExpr = new Expr\ArrayDimFetch(new Expr\Variable('context'), new Scalar\String_(MapperContext::UID_FORMAT));

        return [
            new Expr\Ternary(
                new Expr\Isset_([$formatExpr]),
                new Expr\StaticCall(new Name\FullyQualified(self::class), 'formatUid', [new Arg($input), new Arg($formatExpr)]),
                new Expr\MethodCall($input, $this->isUlid ? 'toBase32' : 'toRfc4122'),
            ),
            [],
        ];
    }

    /**
     * Called by the generated mappers, with the same formats as the Symfony JsonStreamer `uid_format` option.
     */
    public static function formatUid(AbstractUid $uid, mixed $format): string
    {
        return match ($format) {
            'canonical' => (string) $uid,
            'base58' => $uid->toBase58(),
            'base32' => $uid->toBase32(),
            'rfc4122' => $uid->toRfc4122(),
            default => throw new InvalidArgumentException(\sprintf('The "%s" format is not valid.', \is_string($format) ? $format : get_debug_type($format))),
        };
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        /* $input instanceof \Symfony\Component\Uid\AbstractUid */
        return new Expr\Instanceof_($input, new Name\FullyQualified(AbstractUid::class));
    }
}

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

/**
 * Transform an ISO 8601 duration string, optionally signed, to a \DateInterval object.
 *
 * @internal
 */
final readonly class StringToDateIntervalTransformer implements TransformerInterface, CheckTypeInterface
{
    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /* \AutoMapper\Transformer\StringToDateIntervalTransformer::createDateInterval($input, $context[MapperContext::DATEINTERVAL_FORMAT] ?? null) */
        return [new Expr\StaticCall(new Name\FullyQualified(self::class), 'createDateInterval', [
            new Arg($input),
            new Arg(new Expr\BinaryOp\Coalesce(
                new Expr\ArrayDimFetch(new Expr\Variable('context'), new Scalar\String_(MapperContext::DATEINTERVAL_FORMAT)),
                new Expr\ConstFetch(new Name('null')),
            )),
        ]), []];
    }

    /**
     * Called by the generated mappers.
     */
    public static function createDateInterval(mixed $value, ?string $format = null): \DateInterval
    {
        if (!\is_string($value)) {
            throw new InvalidArgumentException(\sprintf('Cannot create a "DateInterval" from a value of type "%s", an ISO 8601 duration string is expected.', get_debug_type($value)));
        }

        // same validation as the Symfony serializer and JsonStreamer
        if (!preg_match('/^[\-+]?P(?=\w*(?:\d|%\w))(?:\d+Y|%[yY]Y)?(?:\d+M|%[mM]M)?(?:\d+W|%[wW]W)?(?:\d+D|%[dD]D)?(?:T(?:\d+H|[hH]H)?(?:\d+M|[iI]M)?(?:\d+S|[sS]S)?)?$/', $value)) {
            throw new InvalidArgumentException(\sprintf('Cannot create a "DateInterval" from "%s": an ISO 8601 duration string is expected.', $value));
        }

        $format ??= DateIntervalToStringTransformer::DEFAULT_FORMAT;
        $pattern = $format;
        $signPattern = match (substr($pattern, 0, 2)) {
            '%R' => '[-+]',
            '%r' => '-?',
            default => '',
        };

        if ('' !== $signPattern) {
            $pattern = substr($pattern, 2);
        }

        $valuePattern = '/^' . $signPattern . preg_replace('/%([yYmMdDhHiIsSwW])(\w)/', '(?:(?P<$1>\d+)$2)?', (string) preg_replace('/(T.*)$/', '($1)?', $pattern)) . '$/';

        if (!preg_match($valuePattern, $value)) {
            throw new InvalidArgumentException(\sprintf('Cannot create a "DateInterval" from "%s": it contains intervals not accepted by format "%s".', $value, $format));
        }

        try {
            $interval = new \DateInterval(ltrim($value, '+-'));
        } catch (\DateMalformedIntervalStringException $e) {
            throw new InvalidArgumentException(\sprintf('Cannot create a "DateInterval" from "%s": %s', $value, $e->getMessage()), 0, $e);
        }

        $interval->invert = (int) str_starts_with($value, '-');

        return $interval;
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        /* is_string($input) */
        return new Expr\FuncCall(new Name('is_string'), [new Arg($input)]);
    }
}

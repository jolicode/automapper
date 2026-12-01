<?php

declare(strict_types=1);

namespace AutoMapper\Tests\Fixtures\JsonStreamer;

use Symfony\Component\JsonStreamer\Transformer\ValueObjectTransformerInterface;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\BuiltinType;

/**
 * @implements ValueObjectTransformerInterface<Money, string>
 */
final class MoneyValueObjectTransformer implements ValueObjectTransformerInterface
{
    public function transform(object $object, array $options = []): string
    {
        return $object->amount . ' ' . $object->currency;
    }

    public function reverseTransform(int|float|string|bool|null $scalar, array $options = []): Money
    {
        [$amount, $currency] = explode(' ', (string) $scalar);

        return new Money((int) $amount, $currency);
    }

    public static function getStreamValueType(): BuiltinType
    {
        return Type::string();
    }

    public static function getValueObjectClassName(): string
    {
        return Money::class;
    }
}

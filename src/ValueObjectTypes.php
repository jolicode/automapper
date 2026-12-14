<?php

declare(strict_types=1);

namespace AutoMapper;

/**
 * Value object types handled by their own dedicated Symfony normalizer or value transformer.
 *
 * The AutoMapper must not claim them, otherwise it would produce a structure dump
 * (`{"name":"FLAT","value":"flat"}`) instead of the expected representation (`"flat"`).
 *
 * @internal
 */
final class ValueObjectTypes
{
    /** @var list<class-string> */
    public const array UNSUPPORTED = [
        \DateTimeInterface::class,
        \DateTimeZone::class,
        \DateInterval::class,
        \UnitEnum::class,
        \Symfony\Component\Uid\AbstractUid::class,
        \BcMath\Number::class,
        \GMP::class,
    ];

    /** @var array<string, bool> */
    private static array $unsupportedClasses = [];

    /**
     * @param class-string $className
     */
    public static function isUnsupported(string $className): bool
    {
        // memoized, as the Symfony normalizer bridge checks it for each normalized object
        return self::$unsupportedClasses[$className] ??= self::computeIsUnsupported($className);
    }

    /**
     * @param class-string $className
     */
    private static function computeIsUnsupported(string $className): bool
    {
        foreach (self::UNSUPPORTED as $unsupported) {
            if (is_a($className, $unsupported, true)) {
                return true;
            }
        }

        return false;
    }
}

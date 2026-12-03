<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Metadata\MapperMetadata;
use AutoMapper\Metadata\SourcePropertyMetadata;
use AutoMapper\Metadata\TargetPropertyMetadata;
use Symfony\Component\TypeInfo\Type;

/**
 * Maps the arbitrary precision number objects (`BcMath\Number` and `GMP`) from and to their
 * numeric string, like the Symfony serializer and JsonStreamer do.
 *
 * @internal
 */
final class NumberTransformerFactory implements TransformerFactoryInterface, PrioritizedTransformerFactoryInterface
{
    /** @var list<class-string> */
    private const array NUMBER_CLASSES = [\BcMath\Number::class, \GMP::class];

    public function getTransformer(SourcePropertyMetadata $source, TargetPropertyMetadata $target, MapperMetadata $mapperMetadata): ?TransformerInterface
    {
        $sourceClass = $this->getNumberClass($source->type);
        $targetClass = $this->getNumberClass($target->type);

        // Both are immutable value objects, a number can be shared as is.
        if ($sourceClass !== null && $sourceClass === $targetClass) {
            return new CopyTransformer();
        }

        // \GMP <-> \BcMath\Number, through the numeric string
        if ($sourceClass !== null && $targetClass !== null) {
            return new StringToNumberTransformer($targetClass, $sourceClass);
        }

        if ($sourceClass !== null) {
            return new NumberToStringTransformer($sourceClass);
        }

        if ($targetClass !== null) {
            return new StringToNumberTransformer($targetClass);
        }

        return null;
    }

    /**
     * @return class-string|null
     */
    private function getNumberClass(?Type $type): ?string
    {
        if (!$type instanceof Type\ObjectType) {
            return null;
        }

        /** @var class-string $className */
        $className = $type->getClassName();

        // both classes are final
        return \in_array($className, self::NUMBER_CLASSES, true) ? $className : null;
    }

    public function getPriority(): int
    {
        return 24;
    }
}

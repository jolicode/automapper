<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\MapperContext;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\TypeIdentifier;

/**
 * Transform to an object which can be mapped by AutoMapper (sub mapping).
 *
 * @author Joel Wurtz <jwurtz@jolicode.com>
 *
 * @internal
 */
final class ObjectTransformer implements TransformerInterface, DependentTransformerInterface, AssignedByReferenceTransformerInterface, CheckTypeInterface, IdentifierHashInterface
{
    public function __construct(
        private readonly Type $sourceType,
        private readonly Type $targetType,
        public bool $deepTargetToPopulate = true,
        /**
         * Forces the sub-mapper source, for the sides that are not a real class: a nested value of a
         * `json` source is another decoded document, so it keeps `json` as its own source.
         *
         * @var class-string<object>|'array'|'json'|null
         */
        private readonly ?string $sourceOverride = null,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        $mapperName = $this->getDependencyName();

        $newContextArgs = [
            new Arg(new Expr\Variable('context')),
            new Arg(new Scalar\String_($propertyMapping->source->property)),
        ];

        // ($context['deep_target_to_populate'] ?? false) ? $source->property : null
        if ($propertyMapping->target->readAccessor !== null && $this->deepTargetToPopulate) {
            $isDefined = $propertyMapping->target->readAccessor->getIsDefinedExpression(new Expr\Variable('result'));
            $existingValue = $propertyMapping->target->readAccessor->getExpression(new Expr\Variable('result'));

            if (null !== $isDefined) {
                $existingValue = new Expr\Ternary(
                    $isDefined,
                    $existingValue,
                    new Expr\ConstFetch(new Name('null'))
                );
            }

            $newContextArgs[] = new Arg(
                new Expr\Ternary(
                    new Expr\BinaryOp\Coalesce(
                        new Expr\ArrayDimFetch(new Expr\Variable('context'), new Scalar\String_(MapperContext::DEEP_TARGET_TO_POPULATE)),
                        new Expr\ConstFetch(new Name('false'))
                    ),
                    $existingValue,
                    new Expr\ConstFetch(new Name('null'))
                )
            );
        } elseif ($existingValue !== null) {
            $newContextArgs[] = new Arg($existingValue);
        }

        if (null !== $propertyMapping->attributeAlias) {
            $newContextArgs[] = new Arg(new Scalar\String_($propertyMapping->attributeAlias), name: new Identifier('alias'));
        }

        /*
         * Use a sub mapper to map the property
         *
         * $this->mappers['Mapper_SourceType_TargetType']->map($input, MapperContext::withNewContext($context, $propertyMapping->property));
         */
        return [new Expr\MethodCall(new Expr\ArrayDimFetch(
            new Expr\PropertyFetch(new Expr\Variable('this'), 'mappers'),
            new Scalar\String_($mapperName)
        ), 'map', [
            new Arg($input),
            new Arg(new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'withNewContext', $newContextArgs)),
        ]), []];
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): ?Expr
    {
        if ($this->sourceType instanceof Type\ObjectType) {
            $condition = new Expr\Instanceof_($input, new Name\FullyQualified(ltrim($this->sourceType->getClassName(), '\\')));
        } elseif ($this->sourceType instanceof Type\BuiltinType) {
            if ($this->sourceType->getTypeIdentifier() === TypeIdentifier::OBJECT) {
                $condition = new Expr\FuncCall(
                    new Name('is_object'),
                    [
                        new Arg($input),
                    ]
                );
            } else {
                $condition = new Expr\FuncCall(
                    new Name('is_array'),
                    [
                        new Arg($input),
                    ]
                );
            }
        } else {
            // Other types are not supported for object mapping
            return null;
        }

        return new Expr\BinaryOp\BooleanOr(
            new Expr\BinaryOp\Identical(new Expr\ConstFetch(new Name('null')), $input),
            $condition
        );
    }

    public function assignByRef(): bool
    {
        return true;
    }

    public function getDependencies(): array
    {
        return [new MapperDependency($this->getDependencyName(), $this->getSource(), $this->getTarget())];
    }

    private function getDependencyName(): string
    {
        return 'Mapper_' . $this->getSource() . '_' . $this->getTarget();
    }

    /**
     * @return class-string<object>|'array'|'json'
     */
    private function getSource(): string
    {
        if (null !== $this->sourceOverride) {
            return $this->sourceOverride;
        }

        $sourceTypeName = 'array';

        if ($this->sourceType instanceof Type\ObjectType) {
            /**
             * Cannot be null since we check the source type is an Object.
             *
             * @var class-string<object> $sourceTypeName
             */
            $sourceTypeName = ltrim($this->sourceType->getClassName(), '\\');
        }

        return $sourceTypeName;
    }

    /**
     * @return class-string<object>|'array'
     */
    private function getTarget(): string
    {
        $targetTypeName = 'array';

        if ($this->targetType instanceof Type\ObjectType) {
            /**
             * Cannot be null since we check the target type is an Object.
             *
             * @var class-string<object> $targetTypeName
             */
            $targetTypeName = ltrim($this->targetType->getClassName(), '\\');
        }

        return $targetTypeName;
    }

    public function getSourceHashExpression(Expr $source): Expr
    {
        $mapperName = $this->getDependencyName();

        return new Expr\MethodCall(new Expr\ArrayDimFetch(
            new Expr\PropertyFetch(new Expr\Variable('this'), 'mappers'),
            new Scalar\String_($mapperName)
        ), 'getSourceHash', [
            new Arg($source),
        ]);
    }

    public function getTargetHashExpression(Expr $target): Expr
    {
        $mapperName = $this->getDependencyName();

        return new Expr\MethodCall(new Expr\ArrayDimFetch(
            new Expr\PropertyFetch(new Expr\Variable('this'), 'mappers'),
            new Scalar\String_($mapperName)
        ), 'getTargetHash', [
            new Arg($target),
        ]);
    }

    public function getIdentifierExpression(Expr $input): Expr
    {
        $mapperName = $this->getDependencyName();

        return new Expr\MethodCall(new Expr\ArrayDimFetch(
            new Expr\PropertyFetch(new Expr\Variable('this'), 'mappers'),
            new Scalar\String_($mapperName)
        ), 'getTargetIdentifiers', [
            new Arg($input),
        ]);
    }

    public function __toString(): string
    {
        return \sprintf('%s<%s, %s>', static::class, $this->sourceType, $this->targetType);
    }
}

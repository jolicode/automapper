<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\AttributeReference\Reference;
use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\Metadata\PropertyMetadata;
use AutoMapper\ObjectMapper\TransformCaller;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;

/**
 * Use a service locator to transform.
 *
 * @internal
 */
final class ServiceLocatorTransformer implements TransformerInterface, ReentrantTransformerInterface
{
    public function __construct(
        private string $serviceId,
        private ?Reference $reference = null,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /** TransformCaller::call($this->serviceLocator->get($serviceId), AttributeInstance::get(...), $value, $source, $result, $context, 'sourceProperty', 'targetProperty') */
        return [
            new Expr\StaticCall(new Name\FullyQualified(TransformCaller::class), 'call', [
                new Arg(new Expr\MethodCall(
                    new Expr\PropertyFetch(new Expr\Variable('this'), 'serviceLocator'),
                    'get',
                    [new Arg(new Scalar\String_($this->serviceId))],
                )),
                new Arg($this->reference?->getAttributeExpression() ?? new Expr\ConstFetch(new Name('null'))),
                new Arg($input),
                new Arg($source),
                new Arg(new Expr\Variable('result')),
                new Arg(new Expr\Variable('context')),
                new Arg(new Scalar\String_($propertyMapping->source->property)),
                new Arg(new Scalar\String_($propertyMapping->target->property)),
            ]),
            [],
        ];
    }

    public function isReentrant(): bool
    {
        return true;
    }
}

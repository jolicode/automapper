<?php

declare(strict_types=1);

namespace AutoMapper\Generator;

use AutoMapper\AttributeReference\AttributeInstance;
use AutoMapper\AttributeReference\Reference;
use AutoMapper\Exception\CompileException;
use AutoMapper\Extractor\ArrayReadAccessor;
use AutoMapper\Extractor\MethodReadAccessor;
use AutoMapper\Extractor\NestedReadAccessor;
use AutoMapper\Extractor\PropertyReadAccessor;
use AutoMapper\MapperContext;
use AutoMapper\Metadata\GeneratorMetadata;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\ObjectMapper\ConditionCallableInterface;

use function AutoMapper\PhpParser\create_expr_array_item;
use function AutoMapper\PhpParser\create_scalar_int;

/**
 * We generate a list of conditions that will allow the field to be mapped to the target.
 *
 * @internal
 */
final readonly class PropertyConditionsGenerator
{
    private Parser $parser;

    public function __construct(
        private ExpressionLanguage $expressionLanguage,
        ?Parser $parser = null,
        private bool $ungroupedContextIncludesAllProperties = false,
    ) {
        $this->parser = $parser ?? (new ParserFactory())->createForHostVersion();
    }

    public function generate(GeneratorMetadata $metadata, PropertyMetadata $propertyMetadata, bool $onlyExists = false): ?Expr
    {
        $conditions = [];

        $conditions[] = $this->customCondition($metadata, $propertyMetadata);
        $conditions[] = $this->propertyExistsForStdClass($metadata, $propertyMetadata);
        $conditions[] = $this->propertyExistsForArray($metadata, $propertyMetadata);
        $conditions[] = $this->nestedSourceIsAccessible($metadata, $propertyMetadata);
        $conditions[] = self::variantGroupsCheck($metadata->variableRegistry, $propertyMetadata);

        if (!$onlyExists) {
            $conditions[] = $this->isAllowedAttribute($metadata, $propertyMetadata);
            $conditions[] = $this->skipUninitializedValue($metadata, $propertyMetadata);

            if (!$propertyMetadata->disableGroupsCheck) {
                $sourceDefaultGroups = $this->defaultGroups($metadata->mapperMetadata->isSourceArrayLike() ? null : $metadata->mapperMetadata->source);
                $targetDefaultGroups = $this->defaultGroups($metadata->mapperMetadata->isTargetArrayLike() ? null : $metadata->mapperMetadata->target);
                $defaultGroups = array_values(array_unique([...$sourceDefaultGroups, ...$targetDefaultGroups]));

                $conditions[] = $this->groupsCheck($metadata->variableRegistry, $propertyMetadata->groups, $defaultGroups); // Property groups

                if ($propertyMetadata->groups === null) {
                    // Like the Symfony Serializer, a context without groups may map the properties with serializer groups
                    $conditions[] = $this->groupsCheck($metadata->variableRegistry, $propertyMetadata->source->groups, $sourceDefaultGroups, $this->ungroupedContextIncludesAllProperties); // Source groups
                    $conditions[] = $this->groupsCheck($metadata->variableRegistry, $propertyMetadata->target->groups, $targetDefaultGroups, $this->ungroupedContextIncludesAllProperties); // Target groups
                }

                // Ignored groups exclude the property whatever its groups come from, even the overridden ones
                $conditions[] = $this->ignoredGroupsCheck($metadata->variableRegistry, array_values(array_unique([
                    ...$propertyMetadata->groups ?? [],
                    ...$propertyMetadata->source->groups ?? [],
                    ...$propertyMetadata->target->groups ?? [],
                ])));

                $conditions[] = $this->noGroupsCheck($metadata, $propertyMetadata, $defaultGroups);
                $conditions[] = $this->ignoredDefaultGroupsCheck($metadata, $propertyMetadata, $defaultGroups);
            }

            $conditions[] = $this->maxDepthCheck($metadata, $propertyMetadata);
        }

        $conditions = array_values(array_filter($conditions));

        if (!$conditions) {
            return null;
        }

        /**
         * If there is any conditions generated we encapsulate the mapping into it.
         *
         * ```php
         * if (condition1 && condition2 && ...) {
         *    ... // mapping statements
         * }
         * ```
         */
        $condition = array_shift($conditions);

        while ($conditions) {
            $condition = new Expr\BinaryOp\BooleanAnd($condition, array_shift($conditions));
        }

        return $condition;
    }

    /**
     * When reading from a nested property, the whole mapping is skipped if a value on the path cannot be accessed.
     *
     * ```php
     * isset($source->parent) && isset($source->parent->child)
     * ```
     */
    private function nestedSourceIsAccessible(GeneratorMetadata $metadata, PropertyMetadata $propertyMetadata): ?Expr
    {
        if (!$propertyMetadata->source->accessor instanceof NestedReadAccessor) {
            return null;
        }

        return $propertyMetadata->source->accessor->getIsDefinedExpression($metadata->variableRegistry->getSourceInput());
    }

    /**
     * In case of source is an \stdClass we ensure that the property exists.
     *
     * ```php
     * property_exists($source, 'propertyName')
     * ```
     */
    private function propertyExistsForStdClass(GeneratorMetadata $metadata, PropertyMetadata $propertyMetadata): ?Expr
    {
        if (!$propertyMetadata->source->checkExists || \stdClass::class !== $metadata->mapperMetadata->source) {
            return null;
        }

        return new Expr\FuncCall(new Name('property_exists'), [
            new Arg($metadata->variableRegistry->getSourceInput()),
            new Arg(new Scalar\String_($propertyMetadata->source->property)),
        ]);
    }

    /**
     * When the source is read as an array shape we ensure that the key exists, so an absent key is
     * skipped instead of mapped as null.
     *
     * ```php
     * array_key_exists('propertyName', $source)     // plain array source
     * $source->offsetExists('propertyName')         // ArrayAccess source
     * ```
     *
     * The exact check is provided by the read accessor itself, so it stays correct whatever the
     * array-like source is (plain array, `stdClass`, a native `ArrayAccess` document, ...)
     * instead of being guessed from the source name.
     */
    private function propertyExistsForArray(GeneratorMetadata $metadata, PropertyMetadata $propertyMetadata): ?Expr
    {
        if (!$propertyMetadata->source->checkExists) {
            return null;
        }

        if ($propertyMetadata->source->accessor instanceof ArrayReadAccessor) {
            return $propertyMetadata->source->accessor->getIsDefinedExpression($metadata->variableRegistry->getSourceInput(), nullable: true);
        }

        return null;
    }

    /**
     * In case of supporting attributes checking, we check if the property is allowed to be mapped.
     *
     * ```php
     * MapperContext::isAllowedAttribute($context, 'propertyName', isset($source->field)).
     * ```
     */
    private function isAllowedAttribute(GeneratorMetadata $metadata, PropertyMetadata $propertyMetadata): ?Expr
    {
        if (!$propertyMetadata->source->accessor || !$metadata->checkAttributes) {
            return null;
        }

        $variableRegistry = $metadata->variableRegistry;

        return new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'isAllowedAttribute', [
            new Arg($variableRegistry->getContext()),
            new Arg(new Scalar\String_($propertyMetadata->source->property)),
            new Arg(new Expr\Closure([
                'uses' => [new Expr\ClosureUse($variableRegistry->getSourceInput()), new Expr\ClosureUse($variableRegistry->getContext())],
                'stmts' => [new Stmt\Return_($propertyMetadata->source->accessor->getIsNullExpression($variableRegistry->getSourceInput()))],
            ])),
            new Arg($this->isUndefinedExpression($metadata, $propertyMetadata)),
        ]);
    }

    /**
     * Without attributes checking, the `skip_uninitialized_values` option is still honored for the source properties
     * which can be uninitialized: the typed ones without default value.
     *
     * ```php
     * !($context['skip_uninitialized_values'] ?? false) || array_key_exists('propertyName', (array) $source)
     * ```
     *
     * A getter may read such a property, it is called to know whether the value is uninitialized.
     *
     * ```php
     * !MapperContext::isUninitializedValue($context, fn () => $source->getPropertyName())
     * ```
     */
    private function skipUninitializedValue(GeneratorMetadata $metadata, PropertyMetadata $propertyMetadata): ?Expr
    {
        $accessor = $propertyMetadata->source->accessor;

        if ($metadata->checkAttributes) {
            return null;
        }

        if ($accessor instanceof MethodReadAccessor) {
            return $this->getterReadsUninitializedValue($metadata, $accessor, negate: true);
        }

        if (!$accessor instanceof PropertyReadAccessor) {
            return null;
        }

        $reflectionProperty = $this->reflectionProperty($metadata->mapperMetadata->source, $accessor->property);

        if (null === $reflectionProperty || !$this->canBeUninitialized($reflectionProperty)) {
            return null;
        }

        return new Expr\BinaryOp\BooleanOr(
            new Expr\BooleanNot(new Expr\BinaryOp\Coalesce(
                new Expr\ArrayDimFetch($metadata->variableRegistry->getContext(), new Scalar\String_(MapperContext::SKIP_UNINITIALIZED_VALUES)),
                new Expr\ConstFetch(new Name('false')),
            )),
            $this->isInitializedExpression($metadata, $reflectionProperty),
        );
    }

    /**
     * Whether the source property is undefined, given to `MapperContext::isAllowedAttribute()`.
     *
     * A private property is checked by its mangled name in the object array, so a property initialized to `null`
     * is not mistaken for an uninitialized one, and is never undefined when it cannot be uninitialized.
     */
    private function isUndefinedExpression(GeneratorMetadata $metadata, PropertyMetadata $propertyMetadata): Expr
    {
        $accessor = $propertyMetadata->source->accessor;
        \assert(null !== $accessor);

        if ($accessor instanceof PropertyReadAccessor && $accessor->private && null !== $reflectionProperty = $this->reflectionProperty($metadata->mapperMetadata->source, $accessor->property)) {
            return $this->canBeUninitialized($reflectionProperty)
                ? new Expr\BooleanNot($this->isInitializedExpression($metadata, $reflectionProperty))
                : new Expr\ConstFetch(new Name('false'));
        }

        if ($accessor instanceof MethodReadAccessor && null !== $getterIsUndefined = $this->getterReadsUninitializedValue($metadata, $accessor)) {
            return $getterIsUndefined;
        }

        return $accessor->getIsUndefinedExpression($metadata->variableRegistry->getSourceInput());
    }

    /**
     * A getter of a source class with properties that can be uninitialized may read one of them: the value is undefined
     * when calling the getter fails because of it.
     *
     * ```php
     * MapperContext::isUninitializedValue($context, fn () => $source->getPropertyName())
     * ```
     */
    private function getterReadsUninitializedValue(GeneratorMetadata $metadata, MethodReadAccessor $accessor, bool $negate = false): ?Expr
    {
        if (!$this->hasPropertiesThatCanBeUninitialized($metadata->mapperMetadata->source)) {
            return null;
        }

        $variableRegistry = $metadata->variableRegistry;

        $expr = new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'isUninitializedValue', [
            new Arg($variableRegistry->getContext()),
            new Arg(new Expr\ArrowFunction(['expr' => $accessor->getExpression($variableRegistry->getSourceInput())])),
        ]);

        return $negate ? new Expr\BooleanNot($expr) : $expr;
    }

    private function hasPropertiesThatCanBeUninitialized(string $class): bool
    {
        if (\stdClass::class === $class || !class_exists($class)) {
            return false;
        }

        $reflectionClass = new \ReflectionClass($class);

        do {
            foreach ($reflectionClass->getProperties() as $reflectionProperty) {
                if (!$reflectionProperty->isStatic() && $this->canBeUninitialized($reflectionProperty)) {
                    return true;
                }
            }
        } while ($reflectionClass = $reflectionClass->getParentClass());

        return false;
    }

    /**
     * ```php
     * array_key_exists("\0ClassName\0propertyName", (array) $source)
     * ```.
     */
    private function isInitializedExpression(GeneratorMetadata $metadata, \ReflectionProperty $reflectionProperty): Expr
    {
        $key = match (true) {
            $reflectionProperty->isPrivate() => "\0" . $reflectionProperty->getDeclaringClass()->getName() . "\0" . $reflectionProperty->getName(),
            $reflectionProperty->isProtected() => "\0*\0" . $reflectionProperty->getName(),
            default => $reflectionProperty->getName(),
        };

        return new Expr\FuncCall(new Name('array_key_exists'), [
            new Arg(new Scalar\String_($key, $reflectionProperty->isPublic() ? [] : ['kind' => Scalar\String_::KIND_DOUBLE_QUOTED])),
            new Arg(new Expr\Cast\Array_($metadata->variableRegistry->getSourceInput())),
        ]);
    }

    private function reflectionProperty(string $class, string $property): ?\ReflectionProperty
    {
        if (\stdClass::class === $class || !class_exists($class)) {
            return null;
        }

        try {
            return new \ReflectionProperty($class, $property);
        } catch (\ReflectionException) {
            return null;
        }
    }

    private function canBeUninitialized(\ReflectionProperty $reflectionProperty): bool
    {
        return $reflectionProperty->hasType() && !$reflectionProperty->hasDefaultValue() && !$reflectionProperty->isPromoted();
    }

    /**
     * The groups an ungrouped property belongs to when the `enable_default_groups` option is set: `Default` and the
     * short name of the class.
     *
     * @return string[]
     */
    private function defaultGroups(?string $class): array
    {
        if (null === $class) {
            return ['Default'];
        }

        return ['Default', (false !== $nsSep = strrpos($class, '\\')) ? substr($class, $nsSep + 1) : $class];
    }

    /**
     * When there is groups associated we check if the context has the same groups.
     *
     * ```php
     * (null !== $context[MapperContext::GROUPS] ?? null && array_intersect($context[MapperContext::GROUPS] ?? [], ['group1', 'group2']))
     * ```
     *
     * When some of the groups are default groups, the `enable_default_groups` option also allows them through any
     * default group in the context.
     *
     * ```php
     * || (($context[MapperContext::ENABLE_DEFAULT_GROUPS] ?? false) && array_intersect($context[MapperContext::GROUPS] ?? [], ['Default', 'ClassName']))
     * ```
     *
     * When the context without groups includes all the properties, it is also allowed when the context has no groups.
     *
     * ```php
     * !($context[MapperContext::GROUPS] ?? []) || ...
     * ```
     *
     * @param string[]|null $groups
     * @param string[]      $defaultGroups
     */
    private function groupsCheck(VariableRegistry $variableRegistry, ?array $groups = [], array $defaultGroups = [], bool $ungroupedContextIncludes = false): ?Expr
    {
        if (!$groups) {
            return null;
        }

        $condition = new Expr\BinaryOp\BooleanAnd(
            new Expr\BinaryOp\NotIdentical(
                new Expr\ConstFetch(new Name('null')),
                new Expr\BinaryOp\Coalesce(
                    new Expr\ArrayDimFetch($variableRegistry->getContext(), new Scalar\String_(MapperContext::GROUPS)),
                    new Expr\Array_()
                )
            ),
            self::contextGroupsIntersect($variableRegistry, $groups),
        );

        if (array_intersect($groups, $defaultGroups)) {
            $condition = new Expr\BinaryOp\BooleanOr($condition, $this->defaultGroupsCheck($variableRegistry, $defaultGroups));
        }

        if (!$ungroupedContextIncludes) {
            return $condition;
        }

        return new Expr\BinaryOp\BooleanOr(
            new Expr\BooleanNot(new Expr\BinaryOp\Coalesce(
                new Expr\ArrayDimFetch($variableRegistry->getContext(), new Scalar\String_(MapperContext::GROUPS)),
                new Expr\Array_()
            )),
            $condition,
        );
    }

    /**
     * When there is groups associated we check that none of them is ignored by the context.
     *
     * ```php
     * !array_intersect($context[MapperContext::IGNORED_GROUPS] ?? [], ['group1', 'group2'])
     * ```
     *
     * @param string[]|null $groups
     */
    private function ignoredGroupsCheck(VariableRegistry $variableRegistry, ?array $groups = []): ?Expr
    {
        if (!$groups) {
            return null;
        }

        return new Expr\BooleanNot(
            new Expr\FuncCall(new Name('array_intersect'), [
                new Arg(
                    new Expr\BinaryOp\Coalesce(
                        new Expr\ArrayDimFetch($variableRegistry->getContext(), new Scalar\String_(MapperContext::IGNORED_GROUPS)),
                        new Expr\Array_()
                    )
                ),
                new Arg(new Expr\Array_(array_map(static function (string $group) {
                    return create_expr_array_item(new Scalar\String_($group));
                }, $groups))),
            ])
        );
    }

    /**
     * When the property is one of the variants selected by the groups of the context (like the serialized names or paths
     * bound to some groups), check that at least one of its required groups and none of its excluded groups is in the context.
     *
     * Unlike the other groups checks, it applies even when groups checking is disabled: it selects how the property is
     * mapped, not whether it is mapped.
     *
     * ```php
     * array_intersect($context[MapperContext::GROUPS] ?? [], ['required1', 'required2'])
     *     && !array_intersect($context[MapperContext::GROUPS] ?? [], ['excluded1', 'excluded2'])
     * ```
     */
    public static function variantGroupsCheck(VariableRegistry $variableRegistry, PropertyMetadata $propertyMetadata): ?Expr
    {
        $condition = null;

        if ($propertyMetadata->requiredGroups) {
            $condition = self::contextGroupsIntersect($variableRegistry, $propertyMetadata->requiredGroups);
        }

        if ($propertyMetadata->excludedGroups) {
            $excluded = new Expr\BooleanNot(self::contextGroupsIntersect($variableRegistry, $propertyMetadata->excludedGroups));
            $condition = null === $condition ? $excluded : new Expr\BinaryOp\BooleanAnd($condition, $excluded);
        }

        return $condition;
    }

    /**
     * @param string[] $groups
     */
    private static function contextGroupsIntersect(VariableRegistry $variableRegistry, array $groups): Expr
    {
        $items = [];

        foreach ($groups as $group) {
            $items[] = create_expr_array_item(new Scalar\String_($group));
        }

        return new Expr\FuncCall(new Name('array_intersect'), [
            new Arg(
                new Expr\BinaryOp\Coalesce(
                    new Expr\ArrayDimFetch($variableRegistry->getContext(), new Scalar\String_(MapperContext::GROUPS)),
                    new Expr\Array_()
                )
            ),
            new Arg(new Expr\Array_($items)),
        ]);
    }

    /**
     * When there is no groups associated to the target property or source property we check if the context has the same groups.
     *
     * ```php
     * (!array_key_exists(MapperContext::GROUPS, $context) || !$context[MapperContext::GROUPS])
     * ```
     *
     * With the `enable_default_groups` option, the property is in the default groups.
     *
     * ```php
     * || (($context[MapperContext::ENABLE_DEFAULT_GROUPS] ?? false) && array_intersect($context[MapperContext::GROUPS] ?? [], ['Default', 'ClassName']))
     * ```
     *
     * @param string[] $defaultGroups
     */
    private function noGroupsCheck(GeneratorMetadata $metadata, PropertyMetadata $propertyMetadata, array $defaultGroups): ?Expr
    {
        if ($propertyMetadata->groups || $propertyMetadata->target->groups || $propertyMetadata->source->groups) {
            return null;
        }

        return new Expr\BinaryOp\BooleanOr(
            new Expr\BinaryOp\BooleanOr(
                new Expr\BooleanNot(
                    new Expr\FuncCall(new Name('array_key_exists'), [
                        new Arg(new Scalar\String_(MapperContext::GROUPS)),
                        new Arg($metadata->variableRegistry->getContext()),
                    ])
                ),
                new Expr\BooleanNot(
                    new Expr\ArrayDimFetch($metadata->variableRegistry->getContext(), new Scalar\String_(MapperContext::GROUPS))
                )
            ),
            $this->defaultGroupsCheck($metadata->variableRegistry, $defaultGroups),
        );
    }

    /**
     * With the `enable_default_groups` option, a property without groups is in the default groups, so ignoring one of
     * them excludes it.
     *
     * ```php
     * !(($context[MapperContext::ENABLE_DEFAULT_GROUPS] ?? false) && array_intersect($context[MapperContext::IGNORED_GROUPS] ?? [], ['Default', 'ClassName']))
     * ```
     *
     * @param string[] $defaultGroups
     */
    private function ignoredDefaultGroupsCheck(GeneratorMetadata $metadata, PropertyMetadata $propertyMetadata, array $defaultGroups): ?Expr
    {
        if ($propertyMetadata->groups || $propertyMetadata->target->groups || $propertyMetadata->source->groups) {
            return null;
        }

        $variableRegistry = $metadata->variableRegistry;
        $items = [];

        foreach ($defaultGroups as $group) {
            $items[] = create_expr_array_item(new Scalar\String_($group));
        }

        return new Expr\BooleanNot(new Expr\BinaryOp\BooleanAnd(
            new Expr\BinaryOp\Coalesce(
                new Expr\ArrayDimFetch($variableRegistry->getContext(), new Scalar\String_(MapperContext::ENABLE_DEFAULT_GROUPS)),
                new Expr\ConstFetch(new Name('false'))
            ),
            new Expr\FuncCall(new Name('array_intersect'), [
                new Arg(new Expr\BinaryOp\Coalesce(
                    new Expr\ArrayDimFetch($variableRegistry->getContext(), new Scalar\String_(MapperContext::IGNORED_GROUPS)),
                    new Expr\Array_()
                )),
                new Arg(new Expr\Array_($items)),
            ]),
        ));
    }

    /**
     * @param string[] $defaultGroups
     */
    private function defaultGroupsCheck(VariableRegistry $variableRegistry, array $defaultGroups): Expr
    {
        return new Expr\BinaryOp\BooleanAnd(
            new Expr\BinaryOp\Coalesce(
                new Expr\ArrayDimFetch($variableRegistry->getContext(), new Scalar\String_(MapperContext::ENABLE_DEFAULT_GROUPS)),
                new Expr\ConstFetch(new Name('false'))
            ),
            self::contextGroupsIntersect($variableRegistry, $defaultGroups),
        );
    }

    /**
     * When there is a max depth for this property we check if the context has a depth lower or equal to the max depth.
     *
     * ```php
     * ($context[MapperContext::DEPTH] ?? 0) <= $maxDepth
     * ```
     */
    private function maxDepthCheck(GeneratorMetadata $metadata, PropertyMetadata $propertyMetadata): ?Expr
    {
        if (!$propertyMetadata->maxDepth) {
            return null;
        }

        $variableRegistry = $metadata->variableRegistry;

        return new Expr\BinaryOp\SmallerOrEqual(
            new Expr\BinaryOp\Coalesce(
                new Expr\ArrayDimFetch($variableRegistry->getContext(), new Scalar\String_(MapperContext::DEPTH)),
                new Expr\ConstFetch(new Name('0'))
            ),
            create_scalar_int($propertyMetadata->maxDepth),
        );
    }

    /**
     * When there is a if condition we check if the condition is true.
     */
    private function customCondition(GeneratorMetadata $metadata, PropertyMetadata $propertyMetadata): ?Expr
    {
        if (null === $propertyMetadata->if) {
            return null;
        }

        $callableName = null;
        $value = $metadata->variableRegistry->getSourceInput();
        $input = null;

        // use read accessor
        if ($propertyMetadata->source->accessor !== null) {
            $input = $propertyMetadata->source->accessor->getExpression($metadata->variableRegistry->getSourceInput());
        }

        if ($propertyMetadata->if instanceof Reference) {
            $refExpr = $propertyMetadata->if->getReferenceExpression();
            $inputExpr = $input ?? new Expr\ConstFetch(new Name('null'));
            $ifVariable = new Expr\Variable($metadata->variableRegistry->getUniqueVariableScope()->getUniqueName('ifCallable'));

            /*
             * Replicate the symfony/object-mapper calling convention: a string callable only receives the
             * value while other callables receive the value, the source and the target
             *
             * \is_string($ifCallable = AttributeInstance::get(...)->if) ? $ifCallable($input) : $ifCallable($input, $value, $result)
             */
            $ifExpr = new Expr\Assign($ifVariable, new Expr\PropertyFetch(new Expr\StaticCall(
                new Name\FullyQualified(AttributeInstance::class),
                'get',
                [
                    new Arg(new Scalar\String_($propertyMetadata->if->attributeClassName)),
                    new Arg($refExpr),
                    new Arg(new Scalar\Int_($propertyMetadata->if->attributeIndex)),
                ]
            ), 'if'));

            return new Expr\Ternary(
                new Expr\FuncCall(new Name('is_string'), [new Arg($ifExpr)]),
                new Expr\FuncCall($ifVariable, [
                    new Arg($inputExpr),
                ]),
                new Expr\FuncCall($ifVariable, [
                    new Arg($inputExpr),
                    new Arg($value),
                    new Arg(new Expr\Variable('result')),
                ]),
            );
        }

        if (\is_callable($propertyMetadata->if, false, $callableName)) {
            if (\function_exists($callableName)) {
                // Get arguments count of the function
                $reflectionFunction = new \ReflectionFunction($callableName);
                $argumentsCount = $reflectionFunction->getNumberOfRequiredParameters();

                if ($argumentsCount === 1) {
                    return new Expr\FuncCall(
                        new Name($callableName),
                        [
                            new Arg($value),
                        ]
                    );
                }

                if ($argumentsCount === 2) {
                    return new Expr\FuncCall(
                        new Name($callableName),
                        [
                            new Arg($value),
                            new Arg(new Expr\Variable('context')),
                        ]
                    );
                }

                if ($argumentsCount > 3) {
                    throw new CompileException('Callable condition must have 1 or 2 arguments required, but it has ' . $argumentsCount);
                }
            }

            return new Expr\FuncCall(
                new Name($callableName),
                [
                    new Arg($value),
                    new Arg($input ?? new Expr\ConstFetch(new Name('null'))),
                    new Arg(new Expr\Variable('context')),
                ]
            );
        }

        if ($metadata->mapperMetadata->sourceReflectionClass !== null && $metadata->mapperMetadata->sourceReflectionClass->hasMethod($propertyMetadata->if)) {
            $reflectionMethod = $metadata->mapperMetadata->sourceReflectionClass->getMethod($propertyMetadata->if);

            if ($reflectionMethod->isStatic()) {
                return new Expr\StaticCall(
                    new Name\FullyQualified($metadata->mapperMetadata->source),
                    $propertyMetadata->if,
                    [
                        new Arg($value),
                        new Arg($input ?? new Expr\ConstFetch(new Name('null'))),
                        new Arg(new Expr\Variable('context')),
                    ]
                );
            }

            return new Expr\MethodCall(
                $metadata->variableRegistry->getSourceInput(),
                $propertyMetadata->if,
                [
                    // pass null as value if there is no read accessor
                    new Arg($input ?? new Expr\ConstFetch(new Name('null'))),
                    new Arg(new Expr\Variable('context')),
                ]
            );
        }

        if (class_exists($propertyMetadata->if) && is_subclass_of($propertyMetadata->if, ConditionCallableInterface::class)) {
            return new Expr\MethodCall(
                new Expr\NullsafeMethodCall(
                    new Expr\PropertyFetch(
                        new Expr\Variable('this'),
                        'serviceLocator'
                    ),
                    'get',
                    [
                        new Arg(new Scalar\String_($propertyMetadata->if)),
                    ]
                ),
                '__invoke',
                [
                    new Arg($input ?? $value),
                    new Arg($value),
                    new Arg(new Expr\Variable('result')),
                ]
            );
        }

        $expression = $this->expressionLanguage->compile($propertyMetadata->if, ['value' => 'source', 'context']);
        $expr = $this->parser->parse('<?php ' . $expression . ';')[0] ?? null;

        if ($expr instanceof Stmt\Expression) {
            return $expr->expr;
        }

        throw new CompileException('Cannot use callback or create expression language condition from expression "' . $propertyMetadata->if . "'");
    }
}

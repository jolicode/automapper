<?php

declare(strict_types=1);

namespace AutoMapper\Generator;

use AutoMapper\Exception\MissingConstructorArgumentsException;
use AutoMapper\Generator\Shared\CachedReflectionStatementsGenerator;
use AutoMapper\Generator\Shared\DiscriminatorStatementsGenerator;
use AutoMapper\Lazy\LazyMap;
use AutoMapper\MapperContext;
use AutoMapper\Metadata\GeneratorMetadata;
use AutoMapper\Metadata\PropertyMetadata;
use AutoMapper\Transformer\AllowNullValueTransformerInterface;
use PhpParser\Node\Arg;
use PhpParser\Node\ClosureUse;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar;
use PhpParser\Node\StaticVar;
use PhpParser\Node\Stmt;

use function AutoMapper\PhpParser\create_scalar_int;

/**
 * @internal
 */
final readonly class CreateTargetStatementsGenerator
{
    public function __construct(
        private DiscriminatorStatementsGenerator $discriminatorStatementsGeneratorSource,
        private DiscriminatorStatementsGenerator $discriminatorStatementsGeneratorTarget,
        private CachedReflectionStatementsGenerator $cachedReflectionStatementsGenerator,
        private PropertyConditionsGenerator $propertyConditionsGenerator,
    ) {
    }

    /**
     * If the result is null, we create the object.
     *
     * ```php
     * if (null === $result) {
     *    ... // create object statements
     * }
     * ```
     *
     * @return Stmt[]
     */
    public function generate(GeneratorMetadata $metadata, VariableRegistry $variableRegistry, bool $callDoConstruct): array
    {
        $createObjectStatements = [];

        $createObjectStatements[] = $this->lazyLoadStatement($metadata, $variableRegistry, $callDoConstruct);
        $createObjectStatements[] = $this->targetAsArray($metadata);
        $createObjectStatements[] = $this->sourceAndTargetAsStdClass($metadata);
        $createObjectStatements[] = $this->targetAsStdClass($metadata);
        $createObjectStatements = [...$createObjectStatements, ...$this->discriminatorStatementsGeneratorSource->createTargetStatements($metadata)];
        $createObjectStatements = [...$createObjectStatements, ...$this->discriminatorStatementsGeneratorTarget->createTargetStatements($metadata)];
        $createObjectStatements[] = $this->cachedReflectionStatementsGenerator->createTargetStatement($metadata);
        $createObjectStatements[] = $this->constructorWithoutArgument($metadata);

        if ($callDoConstruct) {
            $createObjectStatements[] = $this->doConstructStatement($variableRegistry);
        }

        $createObjectStatements = array_values(array_filter($createObjectStatements));

        if ($this->canUseTargetToPopulate($metadata)) {
            return [new Stmt\If_(new Expr\BinaryOp\Identical(new Expr\ConstFetch(new Name('null')), $variableRegistry->getResult()), [
                'stmts' => $createObjectStatements,
            ])];
        }

        return $createObjectStatements;
    }

    public function canUseTargetToPopulate(GeneratorMetadata $metadata): bool
    {
        return !$this->discriminatorStatementsGeneratorTarget->supports($metadata);
    }

    private function lazyLoadStatement(GeneratorMetadata $metadata, VariableRegistry $variableRegistry, bool $callDoConstruct): Stmt
    {
        /** @var class-string<ClosureUse> $closureUseClass */
        $closureUseClass = class_exists(ClosureUse::class) ? ClosureUse::class : Arg::class;
        $doMapStmt = new Stmt\Expression(
            new Expr\MethodCall(
                new Expr\Variable('this'),
                'doMap',
                [
                    new Arg($variableRegistry->getSourceInput()),
                    new Arg($variableRegistry->getResult()),
                    new Arg($variableRegistry->getContext()),
                ],
            )
        );

        if ($metadata->mapperMetadata->target === 'array') {
            return new Stmt\If_(new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'shouldLazyLoad', [
                new Arg($variableRegistry->getContext()),
            ]), [
                'stmts' => [
                    new Stmt\Expression(new Expr\Assign($variableRegistry->getResult(), new Expr\New_(
                        new Name\FullyQualified(LazyMap::class), [
                            new Arg(new Expr\Closure([
                                'params' => [
                                    new Param($variableRegistry->getResult(), byRef: true),
                                ],
                                'stmts' => [$doMapStmt],
                                'uses' => [
                                    new $closureUseClass($variableRegistry->getSourceInput()),
                                    new $closureUseClass($variableRegistry->getContext()),
                                ],
                            ])),
                        ]
                    ))),
                    new Stmt\Return_($variableRegistry->getResult()),
                ],
            ]);
        }

        $closureStatements = [];

        if ($callDoConstruct) {
            $closureStatements[] = $this->doConstructStatement($variableRegistry);
        }

        $closureStatements[] = $doMapStmt;

        /**
         * ```php
         * if (MapperContext::shouldLazyLoad($context)) {
         *     static $reflectionClass = new \ReflectionClass(Target::class);
         *     $result = $reflectionClass->newLazyGhost(static function (&$result) use ($source, $context) {
         *        $this->doConstruct($value, $result, $context);
         *        $this->doMap($value, $result, $context);
         *    });
         *    return $result;
         * }.
         */
        $reflectionClassVarName = $variableRegistry->getVariableWithUniqueName('reflectionClass');

        return new Stmt\If_(new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'shouldLazyLoad', [
            new Arg($variableRegistry->getContext()),
        ]), [
            'stmts' => [
                new Stmt\Static_([
                    new StaticVar($reflectionClassVarName, new Expr\New_(new Name\FullyQualified(\ReflectionClass::class), [
                        new Arg(new Expr\ClassConstFetch(new Name\FullyQualified($metadata->mapperMetadata->target), 'class')),
                    ])),
                ]),
                new Stmt\Expression(new Expr\Assign($variableRegistry->getResult(), new Expr\MethodCall($reflectionClassVarName, 'newLazyGhost', [
                    new Arg(new Expr\Closure([
                        'params' => [
                            new Param($variableRegistry->getResult()),
                        ],
                        'stmts' => $closureStatements,
                        'uses' => [
                            new $closureUseClass($variableRegistry->getSourceInput()),
                            new $closureUseClass($variableRegistry->getContext()),
                        ],
                    ])),
                ]))),
                new Stmt\Return_($variableRegistry->getResult()),
            ],
        ]);
    }

    private function doConstructStatement(VariableRegistry $variableRegistry): Stmt
    {
        return new Stmt\Expression(
            new Expr\MethodCall(
                new Expr\Variable('this'),
                'doConstruct',
                [
                    new Arg($variableRegistry->getSourceInput()),
                    new Arg($variableRegistry->getResult()),
                    new Arg($variableRegistry->getContext()),
                ],
            )
        );
    }

    private function targetAsArray(GeneratorMetadata $metadata): ?Stmt
    {
        if ($metadata->mapperMetadata->target !== 'array') {
            return null;
        }

        return new Stmt\Expression(new Expr\Assign($metadata->variableRegistry->getResult(), new Expr\Array_()));
    }

    private function sourceAndTargetAsStdClass(GeneratorMetadata $metadata): ?Stmt
    {
        if (\stdClass::class !== $metadata->mapperMetadata->source || \stdClass::class !== $metadata->mapperMetadata->target) {
            return null;
        }

        return new Stmt\Expression(
            new Expr\Assign(
                $metadata->variableRegistry->getResult(),
                new Expr\FuncCall(
                    new Name('unserialize'),
                    [new Arg(new Expr\FuncCall(new Name('serialize'), [new Arg($metadata->variableRegistry->getSourceInput())]))]
                )
            )
        );
    }

    private function targetAsStdClass(GeneratorMetadata $metadata): ?Stmt
    {
        if (\stdClass::class === $metadata->mapperMetadata->source || \stdClass::class !== $metadata->mapperMetadata->target) {
            return null;
        }

        return new Stmt\Expression(new Expr\Assign($metadata->variableRegistry->getResult(), new Expr\New_(new Name(\stdClass::class))));
    }

    /**
     * @return Stmt[]
     */
    public function getConstructStatements(GeneratorMetadata $metadata): array
    {
        if (!$metadata->isTargetUserDefined()) {
            return [];
        }

        $targetConstructor = $metadata->mapperMetadata->targetReflectionClass?->getConstructor();

        if (!$targetConstructor || !$metadata->hasConstructor()) {
            return [];
        }

        $createObjectStatements = [];
        $constructVar = $metadata->variableRegistry->getVariableWithUniqueName('constructArgs');
        $missingVar = $metadata->variableRegistry->getVariableWithUniqueName('missingConstructorArgs');
        $hasRequiredArguments = false;
        $variadicVar = null;

        foreach ($targetConstructor->getParameters() as $constructorParameter) {
            // Find properties for parameter: the first one and its variants selected by the groups of the context are
            // alternatives, the other ones (repeated ObjectMapper #[Map] attributes) are merged into the value of the first one
            $propertiesMetadata = [];
            $mergedPropertiesMetadata = [];

            foreach ($metadata->getTargetPropertiesWithConstructor($constructorParameter->getName()) as $candidate) {
                if ([] === $propertiesMetadata || null !== $candidate->requiredGroups || null !== $candidate->excludedGroups) {
                    $propertiesMetadata[] = $candidate;
                } else {
                    $mergedPropertiesMetadata[] = $candidate;
                }
            }

            $propertyStatements = null;

            if ($constructorParameter->isVariadic()) {
                /* A variadic parameter cannot be passed by name, collect its values in a dedicated variable spread at the end of the constructor call */
                $variadicVar = $metadata->variableRegistry->getVariableWithUniqueName('variadicConstructArgs');
                $assignVar = $variadicVar;
            } else {
                $assignVar = new Expr\ArrayDimFetch(
                    $constructVar,
                    new Scalar\String_($constructorParameter->getName())
                );
            }

            if ([] !== $propertiesMetadata) {
                $propertyStatements = $this->constructorArgument($assignVar, $missingVar, $metadata, $propertiesMetadata, $constructorParameter);
            }

            if (null === $propertyStatements) {
                $propertyStatements = $this->constructorArgumentWithoutSource($assignVar, $missingVar, $metadata, $constructorParameter);
            }

            if (!$constructorParameter->isDefaultValueAvailable() && !$constructorParameter->isVariadic() && !$constructorParameter->allowsNull()) {
                $hasRequiredArguments = true;
            }

            if ([] !== $mergedPropertiesMetadata) {
                $propertyStatements = [...$propertyStatements, ...$this->otherConstructorArguments($assignVar, $metadata, $mergedPropertiesMetadata)];
            }

            $createObjectStatements = [...$createObjectStatements, ...$propertyStatements];
        }

        $createObjectStatements = [
            new Stmt\Expression(new Expr\Assign($constructVar, new Expr\Array_())),
            ...$createObjectStatements,
        ];

        if (null !== $variadicVar) {
            $createObjectStatements = [
                new Stmt\Expression(new Expr\Assign($variadicVar, new Expr\Array_())),
                ...$createObjectStatements,
            ];
        }

        if ($hasRequiredArguments) {
            /*
             * All the missing arguments are reported together
             *
             * $missingConstructorArgs = [];
             * ... // constructor arguments statements, adding the name of each missing argument
             * if ([] !== $missingConstructorArgs) {
             *     throw new MissingConstructorArgumentsException(sprintf('... : "$%s".', implode('", "$', $missingConstructorArgs)), 0, null, $missingConstructorArgs, 'Target');
             * }
             */
            $createObjectStatements = [
                new Stmt\Expression(new Expr\Assign($missingVar, new Expr\Array_())),
                ...$createObjectStatements,
                new Stmt\If_(new Expr\BinaryOp\NotIdentical(new Expr\Array_(), $missingVar), [
                    'stmts' => [
                        new Stmt\Expression(new Expr\Throw_(new Expr\New_(new Name\FullyQualified(MissingConstructorArgumentsException::class), [
                            new Arg(new Expr\FuncCall(new Name('sprintf'), [
                                new Arg(new Scalar\String_(\sprintf('Cannot create an instance of "%s" from mapping data because its constructor requires the following parameters to be present : "$%%s".', $metadata->mapperMetadata->target))),
                                new Arg(new Expr\FuncCall(new Name('implode'), [
                                    new Arg(new Scalar\String_('", "$')),
                                    new Arg($missingVar),
                                ])),
                            ])),
                            new Arg(create_scalar_int(0)),
                            new Arg(new Expr\ConstFetch(new Name('null'))),
                            new Arg($missingVar),
                            new Arg(new Scalar\String_($metadata->mapperMetadata->target)),
                        ]))),
                    ],
                ]),
            ];
        }

        /*
         * Create object with named constructor arguments, variadic values are spread positionally at the end
         *
         * $result->__construct(...$constructArgs, ...array_values($variadicConstructArgs));
         */
        $constructArguments = [new Arg($constructVar, unpack: true)];

        if (null !== $variadicVar) {
            $constructArguments[] = new Arg(
                new Expr\FuncCall(new Name('array_values'), [new Arg($variadicVar)]),
                unpack: true
            );
        }

        $createObjectStatements[] = new Stmt\Expression(
            new Expr\MethodCall(
                $metadata->variableRegistry->getResult(),
                '__construct',
                $constructArguments,
            )
        );

        return $createObjectStatements;
    }

    /**
     * Several properties can write the same constructor argument (repeated ObjectMapper #[Map] attributes): they are
     * mapped in their order, each one receiving the value computed by the previous ones.
     *
     * ```php
     * if ($value is defined) {
     *     $constructarg['param'] = transformation of value, with $constructarg['param'] ?? null as the existing value
     * }
     * ```
     *
     * @param list<PropertyMetadata> $propertiesMetadata
     *
     * @return Stmt[]
     */
    private function otherConstructorArguments(Expr\ArrayDimFetch|Expr\Variable $assignVar, GeneratorMetadata $metadata, array $propertiesMetadata): array
    {
        $variableRegistry = $metadata->variableRegistry;
        $statements = [];

        foreach ($propertiesMetadata as $propertyMetadata) {
            if ($propertyMetadata->ignored) {
                continue;
            }

            $fieldValueExpr = $propertyMetadata->source->accessor?->getExpression($variableRegistry->getSourceInput());

            if (null === $fieldValueExpr) {
                continue;
            }

            [$output, $propStatements] = $propertyMetadata->transformer->transform(
                $fieldValueExpr,
                $assignVar,
                $propertyMetadata,
                $variableRegistry->getUniqueVariableScope(),
                $variableRegistry->getSourceInput(),
                new Expr\BinaryOp\Coalesce($assignVar, new Expr\ConstFetch(new Name('null'))),
            );
            $propStatements = [...$propStatements, new Stmt\Expression(new Expr\Assign($assignVar, $output))];
            $conditionDefined = $propertyMetadata->source->accessor->getIsDefinedExpression($variableRegistry->getSourceInput());

            $statements = [...$statements, ...(null === $conditionDefined ? $propStatements : [new Stmt\If_($conditionDefined, ['stmts' => $propStatements])])];
        }

        return $statements;
    }

    /**
     * If source missing a constructor argument, check if there is a constructor argument in the context, otherwise we use the default value or throw exception.
     *
     * ```php
     *  if ($value is defined) {
     *      $constructarg['param'] = transformation of value
     *  } elseif (MapperContext::hasConstructorArgument($context, $target, 'propertyName')) {
     *      $constructarg['param'] = MapperContext::getConstructorArgument($context, $target, 'propertyName');
     *  } else {
     *      // add the argument to the missing ones if no default expression and no null allowed
     *  }
     * ```
     *
     * Like with Symfony, a value excluded by the context (attributes, ignored attributes, groups) is not provided.
     *
     * @param list<PropertyMetadata> $propertiesMetadata
     *
     * @return Stmt[]|null
     */
    private function constructorArgument(Expr\ArrayDimFetch|Expr\Variable $assignVar, Expr\Variable $missingVar, GeneratorMetadata $metadata, array $propertiesMetadata, \ReflectionParameter $parameter): ?array
    {
        $variableRegistry = $metadata->variableRegistry;
        $branches = [];

        // several properties are written to the same parameter when the property has variants selected by the groups of the context
        foreach ($propertiesMetadata as $propertyMetadata) {
            $fieldValueExpr = $propertyMetadata->source->accessor?->getExpression($variableRegistry->getSourceInput());
            $conditionDefined = $propertyMetadata->source->accessor?->getIsDefinedExpression($variableRegistry->getSourceInput(), $parameter->allowsNull());

            if (null === $fieldValueExpr) {
                if (!$propertyMetadata->transformer instanceof AllowNullValueTransformerInterface) {
                    continue;
                }

                $fieldValueExpr = new Expr\ConstFetch(new Name('null'));
            }

            /* Get extract and transform statements for this property */
            [$output, $propStatements] = $propertyMetadata->transformer->transform($fieldValueExpr, $assignVar, $propertyMetadata, $variableRegistry->getUniqueVariableScope(), $variableRegistry->getSourceInput());

            $condition = PropertyConditionsGenerator::variantGroupsCheck($variableRegistry, $propertyMetadata);
            $conditionAllowed = $this->propertyConditionsGenerator->generateConstructorArgument($metadata, $propertyMetadata);

            if (null !== $conditionAllowed) {
                $condition = null === $condition ? $conditionAllowed : new Expr\BinaryOp\BooleanAnd($condition, $conditionAllowed);
            }

            if (null !== $conditionDefined) {
                $condition = null === $condition ? $conditionDefined : new Expr\BinaryOp\BooleanAnd($condition, $conditionDefined);
            }

            $branches[] = [
                $condition,
                [
                    ...$propStatements,
                    new Stmt\Expression(new Expr\Assign($assignVar, $output)),
                ],
            ];
        }

        if ([] === $branches) {
            return null;
        }

        $targetProperty = $propertiesMetadata[0]->target->property;
        $defaultValueStmt = $this->defaultValueStatement($assignVar, $missingVar, $parameter);

        if (1 === \count($branches) && null === $branches[0][0]) {
            return $branches[0][1];
        }

        $hasConstructorArgument = new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'hasConstructorArgument', [
            new Arg($variableRegistry->getContext()),
            new Arg(new Scalar\String_($metadata->mapperMetadata->target)),
            new Arg(new Scalar\String_($targetProperty)),
        ]);
        $hasConstructorArgumentStmts = [
            new Stmt\Expression(new Expr\Assign($assignVar, new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'getConstructorArgument', [
                new Arg($variableRegistry->getContext()),
                new Arg(new Scalar\String_($metadata->mapperMetadata->target)),
                new Arg(new Scalar\String_($targetProperty)),
            ]))),
        ];

        $elseIfs = [];

        foreach (\array_slice($branches, 1) as [$condition, $statements]) {
            $elseIfs[] = new Stmt\ElseIf_($condition ?? new Expr\ConstFetch(new Name('true')), $statements);
        }

        $elseIfs[] = new Stmt\ElseIf_($hasConstructorArgument, $hasConstructorArgumentStmts);

        $if = new Stmt\If_(
            $branches[0][0] ?? new Expr\ConstFetch(new Name('true')),
            [
                'stmts' => $branches[0][1],
                'elseifs' => $elseIfs,
            ],
        );

        if (null !== $defaultValueStmt) {
            $if->else = new Stmt\Else_([$defaultValueStmt]);
        }

        return [
            $if,
        ];
    }

    /**
     * When the argument is not provided and has no default value: null when allowed, otherwise the argument is missing.
     *
     * ```php
     * $constructArgs['param'] = null;
     * // or
     * $missingConstructorArgs[] = 'param';
     * ```
     */
    private function defaultValueStatement(Expr\ArrayDimFetch|Expr\Variable $assignVar, Expr\Variable $missingVar, \ReflectionParameter $parameter): ?Stmt
    {
        if ($parameter->isDefaultValueAvailable() || $parameter->isVariadic()) {
            return null;
        }

        if ($parameter->allowsNull()) {
            return new Stmt\Expression(new Expr\Assign($assignVar, new Expr\ConstFetch(new Name('null'))));
        }

        return new Stmt\Expression(new Expr\Assign(new Expr\ArrayDimFetch($missingVar), new Scalar\String_($parameter->getName())));
    }

    /**
     * Check if there is a constructor argument in the context, otherwise we use the default value or throw exception.
     *
     * ```php
     *  $constructarg = MapperContext::hasConstructorArgument($context, $target, 'propertyName')
     *      ? MapperContext::getConstructorArgument($context, $target, 'propertyName')
     *      : {defaultValueExpr} // default value or throw exception
     * ```
     *  ```php
     *   if (MapperContext::hasConstructorArgument($context, $target, 'propertyName')) {}
     *       $constructArgs['paramName'] = MapperContext::getConstructorArgument($context, $target, 'propertyName');
     *   } else {
     *       // add the argument to the missing ones if no default expression and no null allowed
     *       $missingConstructorArgs[] = 'paramName';
     *       // set null if no default expression and null allowed
     *       $constructArgs['paramName'] = null;
     *   }
     *  ```
     *
     * @return Stmt[]
     */
    private function constructorArgumentWithoutSource(Expr\ArrayDimFetch|Expr\Variable $assignVar, Expr\Variable $missingVar, GeneratorMetadata $metadata, \ReflectionParameter $constructorParameter): array
    {
        $variableRegistry = $metadata->variableRegistry;
        $defaultValueStmt = $this->defaultValueStatement($assignVar, $missingVar, $constructorParameter);

        $if = new Stmt\If_(
            new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'hasConstructorArgument', [
                new Arg($variableRegistry->getContext()),
                new Arg(new Scalar\String_($metadata->mapperMetadata->target)),
                new Arg(new Scalar\String_($constructorParameter->getName())),
            ]),
            [
                'stmts' => [
                    new Stmt\Expression(new Expr\Assign($assignVar,
                        new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'getConstructorArgument', [
                            new Arg($variableRegistry->getContext()),
                            new Arg(new Scalar\String_($metadata->mapperMetadata->target)),
                            new Arg(new Scalar\String_($constructorParameter->getName())),
                        ])
                    )),
                ],
            ]
        );

        if (null !== $defaultValueStmt) {
            $if->else = new Stmt\Else_([$defaultValueStmt]);
        }

        return [
            $if,
        ];
    }

    /**
     * Create object with constructor (which have no arguments).
     *
     * ```php
     * $result = new Foo();
     * ```
     */
    private function constructorWithoutArgument(GeneratorMetadata $metadata): ?Stmt
    {
        if (!$metadata->isTargetUserDefined()
        ) {
            return null;
        }

        $targetConstructor = $metadata->mapperMetadata->targetReflectionClass?->getConstructor();

        if ($targetConstructor) {
            return null;
        }

        if ($metadata->mapperMetadata->targetReflectionClass?->isInstantiable() === false) {
            return null;
        }

        return new Stmt\Expression(new Expr\Assign($metadata->variableRegistry->getResult(), new Expr\New_(new Name\FullyQualified($metadata->mapperMetadata->target))));
    }
}

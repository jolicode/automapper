<?php

declare(strict_types=1);

namespace AutoMapper;

use AutoMapper\Loader\FileReloadStrategy;

final readonly class Configuration
{
    /**
     * When several types of a serializer discriminator map share the class of the source object, write the type held
     * by the discriminator property of the object, instead of the first type of the class.
     */
    public bool $discriminatorTypeFromObject;

    /**
     * When an array is mapped into a union of classes, try each class in order and use the first one whose constructor
     * arguments are present in the array, instead of always using the same class.
     */
    public bool $unionTriesEachClass;

    /**
     * @see self::__construct()
     */
    public ?bool $objectMapperNestedTransformReceivesSource;

    /**
     * Like the Symfony Serializer, map every property, including the ones with serializer groups, when the context has
     * no groups or empty groups, instead of only the properties without groups.
     */
    public bool $ungroupedContextIncludesAllProperties;

    public function __construct(
        /**
         * Class prefix used to prefix the class name of the generated mappers.
         */
        public string $classPrefix = 'Mapper_',
        /**
         * If the constructor should be used to map the properties.
         */
        public ConstructorStrategy $constructorStrategy = ConstructorStrategy::AUTO,
        /**
         * The date time format used to map \DateTimeInterface properties.
         */
        public string $dateTimeFormat = \DateTime::RFC3339,
        /**
         * If the attributes should be checked to map the properties.
         */
        public bool $attributeChecking = true,
        /**
         * If the mappers should be automatically generated if it does not exist
         * Otherwise the mapper will throw a MapperNotFoundException.
         */
        public bool $autoRegister = true,
        /**
         * Whether the private properties should be mapped.
         */
        public bool $mapPrivateProperties = true,
        /**
         * Does the mapper should throw an exception if the target is read-only.
         */
        public bool $allowReadOnlyTargetToPopulate = false,
        /**
         * Add declare(strict_types=1) to generated code.
         */
        public bool $strictTypes = false,
        /**
         * The strategy to use to generate the mappers between each request.
         */
        public FileReloadStrategy $reloadStrategy = FileReloadStrategy::ON_CHANGE,
        /**
         * Allow extra properties to be mapped when the target or the source implements ArrayAccess class.
         */
        public bool $allowExtraProperties = false,
        /**
         * When extracting types from a target property we generally try to use the one from where we write.
         *
         * However, this may cause bad type in case of covariance where the type should be extracted from the setter.
         *
         * Enable this option to extract the type from the getter instead of the setter.
         */
        public bool $extractTypesFromGetter = false,
        /**
         * Make mapper group aware, configure this to false when there is no groups behavior in your mapping, saving a lot of times.
         */
        public bool $groupChecking = true,
        ?bool $discriminatorTypeFromObject = null,
        ?bool $unionTriesEachClass = null,
        /*
         * Like the Symfony ObjectMapper, give to the class-level ObjectMapper transform of a nested object this nested
         * object as value, with the parent source and the parent target, instead of a new target instance, the nested
         * object and null.
         *
         * Not setting it is deprecated, it defaults to false and will default to true in 11.0.
         */
        ?bool $objectMapperNestedTransformReceivesSource = null,
        /**
         * Map the properties in their declaration order, instead of sorting them by name.
         */
        public bool $propertiesInDeclarationOrder = false,
        ?bool $ungroupedContextIncludesAllProperties = null,
    ) {
        if (null === $discriminatorTypeFromObject) {
            trigger_deprecation('jolicode/automapper', '10.4', 'Not setting the "%s" configuration option is deprecated, it defaults to false and will default to true in 11.0. Set it explicitly.', 'discriminatorTypeFromObject');
            $discriminatorTypeFromObject = false;
        }

        $this->discriminatorTypeFromObject = $discriminatorTypeFromObject;

        if (null === $unionTriesEachClass) {
            trigger_deprecation('jolicode/automapper', '10.4', 'Not setting the "%s" configuration option is deprecated, it defaults to false and will default to true in 11.0. Set it explicitly.', 'unionTriesEachClass');
            $unionTriesEachClass = false;
        }

        $this->unionTriesEachClass = $unionTriesEachClass;

        if (null === $objectMapperNestedTransformReceivesSource) {
            trigger_deprecation('jolicode/automapper', '10.4', 'Not setting the "%s" configuration option is deprecated, it defaults to false and will default to true in 11.0. Set it explicitly.', 'objectMapperNestedTransformReceivesSource');
            $objectMapperNestedTransformReceivesSource = false;
        }

        $this->objectMapperNestedTransformReceivesSource = $objectMapperNestedTransformReceivesSource;

        if (null === $ungroupedContextIncludesAllProperties) {
            trigger_deprecation('jolicode/automapper', '10.4', 'Not setting the "%s" configuration option is deprecated, it defaults to false and will default to true in 11.0. Set it explicitly.', 'ungroupedContextIncludesAllProperties');
            $ungroupedContextIncludesAllProperties = false;
        }

        $this->ungroupedContextIncludesAllProperties = $ungroupedContextIncludesAllProperties;
    }
}

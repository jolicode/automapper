# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Unreleased

### Fixed
- Write the output DTOs in JSON-LD as API Platform 5.1 does: a blank node, or the resource it is a view of when the item
  template of the operation being written resolves to the item operation of this resource
- Use `spl_object_id()` instead of `spl_object_hash()`, deprecated in PHP 8.6, to detect circular references in the
  generated mappers

## [10.4.1] - 2026-12-17

### Fixed
- Do not reference `symfony/object-mapper` in the `MapperContextArray` type, which made static analysis fail
  in projects without this package

## [10.4.0] - 2026-12-14

### Added
- Support API Platform 5 alongside API Platform 4
- Resolve templates inherited through `@extends`, `@implements` and `@use`, and PHPDoc types inherited from parent classes, with Symfony 8.2
- Read and write properties through the accessors declared with the `#[WithAccessors]` attribute of Symfony 8.2
- Map object shapes (`object{name: string, age?: int}`) to and from `\stdClass`, objects and arrays, with Symfony 8.1
- Stream custom value objects with their Symfony JsonStreamer value object transformer, both at the
  top level and nested in an object mapped by the AutoMapper
- Add a `propertiesInDeclarationOrder` configuration option (`properties_in_declaration_order` in the bundle) to map
  the properties in their declaration order, like the Symfony Serializer, instead of sorting them by name (the keys
  starting with `@`, like the JSON-LD keywords, stay first)

### Fixed
- Throw an `InvalidValueException` when a date string cannot be parsed with the expected format, instead of assigning
  `false` to the property; the Symfony normalizer bridge converts it, like an invalid duration or number string, to a
  `NotNormalizableValueException`
- Honour the `skip_uninitialized_values` option when a getter of the source reads an uninitialized typed
  property, instead of throwing an error
- Stream `BcMath\Number` and `GMP` properties as numeric strings with the JSON streamer, map them from
  and to strings when mapping to or from an array, and between each other. Reading a value which is
  not a numeric string or an integer now throws an `InvalidArgumentException`. A top-level
  `BcMath\Number` or `GMP` is delegated to the Symfony implementation, which supports it since
  Symfony 8.2
- Honor the Symfony JsonStreamer `date_time_format`, `date_time_timezone`, `date_interval_format` and
  `uid_format` options when streaming JSON, and stream a `\DateInterval` property as its ISO 8601
  duration string
- Add `MapperContext::DATETIME_TIMEZONE` (also set from the serializer `datetime_timezone` context) to
  convert the written dates to a timezone and create the read ones in it
- Add `MapperContext::DATEINTERVAL_FORMAT` to format a `\DateInterval` mapped to a string property
- Add `MapperContext::UID_FORMAT` to write Symfony Uids as `canonical`, `rfc4122`, `base32` or `base58`;
  Symfony Uids are now read from any of these formats
- Apply the Symfony JsonStreamer `default_options` configuration when streaming JSON through the
  AutoMapper, and allow to pass default options to its reader and writer
- Add an `ignored_groups` context option, also mapped from the serializer `AbstractNormalizer::IGNORED_GROUPS`, to exclude the properties belonging to the given groups
- Add an `enable_default_groups` context option, also mapped from the serializer `AbstractNormalizer::ENABLE_DEFAULT_GROUPS`, to put the properties without groups in the `Default` and class short name groups; ignoring one of these groups
  excludes them
- Add a `discriminatorTypeFromObject` configuration option (`discriminator_type_from_object` in the bundle) to read the
  discriminator type from the object when several types of a `#[DiscriminatorMap]` map to its class
- Allow to pass the serializer class metadata factory to `AutoMapper::create()`, e.g. to support
  discriminator maps extended with `#[DiscriminatorMapType]` without the bundle
- Add a `unionTriesEachClass` configuration option (`union_tries_each_class` in the bundle) to map an array into a
  property typed with a union of classes, e.g. `Foo|Bar` or `array<Foo|Bar>`, by using the first class whose constructor
  arguments are present in the array
- Find the target of the object mapper from the `#[Map(source: ...)]` attribute of the target class
  (Symfony 8.1 reverse class map) in the bundle
- Pass the `#[Map]` attribute being applied to the ObjectMapper transforms implementing
  `MappingAwareTransformCallableInterface` (Symfony 8.2)
- Add the `objectMapperNestedTransformReceivesSource` configuration option (bundle:
  `object_mapper_nested_transform_receives_source`): the class-level ObjectMapper transform of a nested object receives
  this object, the parent source and the parent target, like Symfony
- Merge into the target the nested objects mapped by the object mapper to the same class (Symfony 8.1), and
  merge the objects that repeated `#[Map]` attributes map to the same property (Symfony 8.2)
- Support the Serializer `#[SerializedPath]` attribute, and the serialized names and paths bound to groups of Symfony 8.2

### Fixed
- Stream `BcMath\Number` and `GMP` properties as numeric strings with the JSON streamer, map them from
  and to strings when mapping to or from an array, and between each other. Reading a value which is
  not a numeric string or an integer now throws an `InvalidArgumentException`. A top-level
  `BcMath\Number` or `GMP` is delegated to the Symfony implementation, which supports it since
  Symfony 8.2
- Honor the Symfony JsonStreamer `date_time_format`, `date_time_timezone`, `date_interval_format` and
  `uid_format` options when streaming JSON, and stream a `\DateInterval` property as its ISO 8601
  duration string
- The `AutoMapperNormalizer` ignores an `object_to_populate` which is not an instance of the denormalized class, like
  the Symfony `ObjectNormalizer`, instead of writing the data on it (e.g. the entity loaded by API Platform for an
  operation with an `input` DTO)
- Honor `MapperContext::SKIP_UNINITIALIZED_VALUES` when attributes checking is disabled, instead of failing on an
  uninitialized typed property (the ObjectMapper always sets it); a private property initialized to `null` is no longer
  skipped as uninitialized
- Write the `@id`, `@type` and `@context` of the resource in JSON-LD when mapping an output DTO of an API Platform
  resource (declared as the `output` of its operations, or mapped from it with `#[Mapper(source: ...)]` or
  `#[Map(source: ...)]`), also when it is embedded; the IRI is built from the identifiers of the DTO
- Fix the deprecation triggered by the bundle on Symfony 8.2 about the event dispatcher service alias
- Ignore the class-level `#[Map]` attributes declaring another target when the object mapper is given a target, like
  Symfony, instead of applying their transform
- Inject the object mapper into the ObjectMapper transforms implementing `ObjectMapperAwareInterface`, so
  `MapCollection` maps its items with the AutoMapper
- ObjectMapper property transforms now receive the target object instead of `null`, like Symfony

### Deprecated
- Not setting the `discriminatorTypeFromObject` configuration option (`discriminator_type_from_object` in the bundle) is
  deprecated, it defaults to `false` and will default to `true` in 11.0
- Not setting the `unionTriesEachClass` configuration option (`union_tries_each_class` in the bundle) is deprecated, it
  defaults to `false` and will default to `true` in 11.0
- Not setting the `objectMapperNestedTransformReceivesSource` configuration option
  (`object_mapper_nested_transform_receives_source` in the bundle) is deprecated, it defaults to `false` and will
  default to `true` in 11.0

## [10.3.0] - 2026-09-16

### Added
- Allow to disable group checking globally or per mapper, instead of only per property
- Add a `symfony/json-streamer` integration: the AutoMapper can now read and write JSON streams,
  keeping all its mapping features available while streaming. Enable it in the bundle with the
  `json_streamer.enabled` option, which decorates the Symfony reader and writer and keeps them as a
  fallback for the types the AutoMapper does not handle. Use `json_streamer.only_registered_mapping`
  to restrict it to the registered mappings. See the [documentation](docs/bundle/json-streamer.md)
- Add a `json` side to the mappers, naming the JSON document itself symmetrically in both
  directions: a `json` -> class mapper reads a JSON stream, a class -> `json` mapper writes one.
  Both are only reachable through the JsonStreamer integration, `map()` still refuses them
- Add a `MapperContext::STREAM` option, to read and write collections without buffering them, so the
  memory usage stays flat whatever the collection size
- Add an `arrayLike` option on the `#[Mapper]` attribute, to read or write a class as a keyed array
  shape (dynamic keys, `ArrayAccess`, ...) instead of a typed object. The array-like decision is now
  resolved once during metadata discovery and reused everywhere, instead of being guessed from the
  source and target names

### Changed
These are bug fixes, but they change the output of mappings that already worked:

- Convert between different backed enums through their backing value instead of copying the source instance
- Keep the concrete Symfony Uid subclass (e.g. `UuidV4`) when copying a uid instead of building a base `Uuid`/`Ulid`
- Keep the concrete date time subclass in date time to date time mapping instead of always building `DateTime`/`DateTimeImmutable`
- The `AutoMapperNormalizer` no longer claims value objects handled by dedicated symfony normalizers (`DateTimeInterface`, `BackedEnum`, `AbstractUid`, etc.), which could produce a structure dump instead of the expected representation
- The highest priority `Mapper` attribute wins as documented, instead of the lowest

### Fixed
- Resolve API Platform IRIs in every JSON format, not only JSON-LD, so a relation sent as an IRI on `application/json` or `application/merge-patch+json` no longer reaches the mapper as a raw string
- Use the `MapFrom` attribute reference instead of `MapTo` when resolving transformers in `MapFromListener`
- Do not run a transformation on a null source value when the target is not nullable, a `TypeError` is thrown for typed properties instead of the transformation crashing on the null value
- Create backed enum from scalar source value instead of assigning the raw scalar
- Normalize leading backslash in class names resolved from docblocks, fixing a parse error in generated mappers for global namespace classes and the `__PM__` proxy name off-by-one
- Implement `CheckTypeInterface` on enum, date-time and uid transformers so union source types generate a runtime check for every branch
- Unwrap nullable doctrine collection target type, items are mapped to the collection value type instead of plain arrays
- Capture the context in the `isAllowedAttribute` closure, fixing `MapToContext` combined with `skip_null_values`
- Guard nested property accessors (`parent.child`) against null or uninitialized parent values on read, write and constructor paths, support private nested leaf properties and nullable parent types
- Support variadic constructor parameters, values are spread as individual arguments and an absent variadic no longer throws `MissingConstructorArgumentsException`
- Correct identifier hashing: scalar identifiers are cast to string, object identifiers are hashed through their own mapper and `hash_final` no longer receives a string as its boolean argument, fixing mappers generated with `strictTypes: true`
- Atomic mapper file writes and locked registry updates in `FileLoader`, fixing partially written files and lost registry entries under concurrency, the cache warmer no longer discards previously registered mapper hashes
- Initialize `LazyMap` only once instead of re-running the mapping on every access
- Align `Map` attribute `if` condition semantics with symfony/object-mapper: `if: false` never maps the property, callables receive the value first and class level `Map` targets also match child classes
- Do not register the cache warmer when the `eval` loader is enabled, fixing container compilation with `automapper.loader.eval: true`
- Detect doctrine entities even when their metadata is not loaded yet, fixing missing provider and identifier on cold metadata factories
- Do not map static properties
- Guard a single matching union branch at runtime so a value of an unhandled union member is not blindly transformed
- Use the computed resource class in the API Platform JSON-LD context transformer instead of resolving it from a non-resource source (operator precedence fix)
- Only shorten an API Platform resource to its id for `array` or `mixed` targets, avoiding a `TypeError` on scalar targets
- Allow `final` and `static` public getters to be used with `#[MapToContext]`
- Run the object mapper listeners after the Doctrine and discriminator listeners in the bundle, so a `Map`-attributed source class keeps its Doctrine provider and discriminator handling
- The JsonStreamer integration no longer claims enums and uids, which were read as `null` and written as a structure dump (`{"name":"FLAT","value":"flat"}`) instead of being delegated to the Symfony reader and writer

## [10.2.0] - 2026-04-27
### Added
- [GH#336](https://github.com/jolicode/automapper/pull/336) Support for array shape

### Fixed
- [GH#340](https://github.com/jolicode/automapper/pull/340) Allow type resolver in 2.0 for dependencies
- [GH#341](https://github.com/jolicode/automapper/pull/341) Fix phpstan extractor not using private properties in bundle

## [10.1.0] - 2026-03-18
### Added
- [GH#328](https://github.com/jolicode/automapper/pull/328) Register mappers as lazy to reduce initialization calls when sub mappers are not used

### Fixed
- [GH#333](https://github.com/jolicode/automapper/pull/333) Fix incompatibility with `class-string<object>` notation
- [GH#330](https://github.com/jolicode/automapper/pull/330) Cast inner values of array properties when mapping from untyped sources

### Documentation
- [GH#332](https://github.com/jolicode/automapper/pull/332) Update interface name in transformer documentation for compute
- [GH#331](https://github.com/jolicode/automapper/pull/331) Fix syntax error in supports method return statement example
- [GH#329](https://github.com/jolicode/automapper/pull/329) Fix some typos

## [10.0.3] - 2026-02-25
- [GH#327](https://github.com/jolicode/automapper/pull/327) Fix cache extractor in symfony bundle being mixed between source and target.

## [10.0.2] - 2026-02-24
### Fixed
- [GH#326](https://github.com/jolicode/automapper/pull/326) Fix array, be consistent with old behavior, undefined array should be mapped with their keys.

## [10.0.1] - 2026-02-24
### Fixed
- [GH#325](https://github.com/jolicode/automapper/pull/325) Fix creating union or intersection type when not enough types.

## [10.0.0] - 2026-02-10
### Added
- [GH#297](https://github.com/jolicode/automapper/pull/297) Support PHP 8.5 and Symfony 8, this library now use the `TypeInfo` Component for types instead of PropertyInfo directly.
- [GH#297](https://github.com/jolicode/automapper/pull/297) Debug command now show the type of each property mapped, transformers will also display more information.
- [GH#297](https://github.com/jolicode/automapper/pull/297) Profiler now show the type of each property mapped, transformers will also display more information.
- [GH#304](https://github.com/jolicode/automapper/pull/304) Allow to override source and/or target property type.
- [GH#314](https://github.com/jolicode/automapper/pull/314) Add support for static callable in attribute transformer.
- [GH#317](https://github.com/jolicode/automapper/pull/317) Initial support for nested properties.
- [GH#318](https://github.com/jolicode/automapper/pull/318) Add support for lazy mapping.
- [GH#316](https://github.com/jolicode/automapper/pull/316) Add support for object invokable transformer in attribute transformer.
- [GH#319](https://github.com/jolicode/automapper/pull/319) Add support for discriminator with `Mapper` attribute.
- [GH#320](https://github.com/jolicode/automapper/pull/320) Add a new interface `PropertyTransformerComputeInterface` to allow property transformers with supports, to compute a value that will be fixed during code generation.
- [GH#306](https://github.com/jolicode/automapper/pull/306) Support ObjectMapper attributes.
- [GH#306](https://github.com/jolicode/automapper/pull/306) Add an implementation for Symfony `ObjectMapperInterface` using AutoMapper.

### Changed
- **[BC Break]** [GH#297](https://github.com/jolicode/automapper/pull/297) `PropertyTransformerSupportInterface` does not use a `TypesMatching` anymore, you can get the type directly from `SourcePropertyMetadata` or `TargetPropertyMetadata`.
- **[BC Break]** [GH#297](https://github.com/jolicode/automapper/pull/297) `ProviderInterface::provide` method now receive also the identifiers of the object to provide.

### Fixed
 - [GH#303](https://github.com/jolicode/automapper/pull/302) Fix api platform not returning an iri when there is no property mapped.

### Miscellaneous
- [GH#297](https://github.com/jolicode/automapper/pull/297) Add a castor task to serve the symfony app in tests for debugging purpose.

## [9.5.1] - 2026-04-27
### Fixed
- Allow type resolver deps in 2.0

## [9.5.0] - 2025-09-18
### Added
- [GH#260](https://github.com/jolicode/automapper/pull/260) Add support for identifiers detection and comparison of objects, this allow mappers to detect if objects are equals based on some properties, which allow better deep merge / update of collections. 
- [GH#253](https://github.com/jolicode/automapper/pull/253) Add support for Doctrine provider, which allow to fetch entities from database instead of creating new ones, this is an experimental feature.

### Changed
- [GH#286](https://github.com/jolicode/automapper/pull/286) Optimize condition order to avoid unnecessary method calls by prioritizing custom conditions

### Fixed
- [GH#280](https://github.com/jolicode/automapper/pull/280) Use correct property name to extract types from write mutator, which result in better extraction in some cases.
- [GH#272](https://github.com/jolicode/automapper/pull/272) Fixed circular references with promoted properties.
- [GH#285](https://github.com/jolicode/automapper/pull/285) Fix constructor not used when on a abstract class.

### Miscellaneous
- [GH#281](https://github.com/jolicode/automapper/pull/281) Generate expected data for test with new line to please IDE.
- [GH#263](https://github.com/jolicode/automapper/pull/263) Add a regression test for nested array bug that occured and fixed between 9.2.1 and 9.4.1.
- [GH#288](https://github.com/jolicode/automapper/pull/288) Update php cs fixer to support PHP 8.4.

## [9.4.1] - 2025-06-03
### Fixed
- [GH#278](https://github.com/jolicode/automapper/pull/278) Allow to set remove default property config in symfony bundle

## [9.4.0] - 2025-05-30
### Added
- [GH#246](https://github.com/jolicode/automapper/pull/246) Add support for PHP 8.4
- [GH#246](https://github.com/jolicode/automapper/pull/246) Add support for API Platform 4
- [GH#252](https://github.com/jolicode/automapper/pull/252) Add support for SerializedName attributes
- [GH#251](https://github.com/jolicode/automapper/pull/251) Allow to map extra properties on array/object
- [GH#242](https://github.com/jolicode/automapper/pull/242) Add support for DiscriminatorMap with interface
- [GH#256](https://github.com/jolicode/automapper/pull/256) Allow nested array to be transformed to object
- [GH#262](https://github.com/jolicode/automapper/pull/262) Allow to extract types from getter
- [GH#261](https://github.com/jolicode/automapper/pull/261) Remove existing values when using adder and remover on collection

### Changed
- [GH#243](https://github.com/jolicode/automapper/pull/243) [GH#258](https://github.com/jolicode/automapper/pull/258) Clean the tests suite
- [GH#264](https://github.com/jolicode/automapper/pull/264) Upgrade phpstan to make it work with PHP 8.4
- [GH#257](https://github.com/jolicode/automapper/pull/257) Better error reporting of missing 'typePropery' when using DiscriminatorMap
- [GH#265](https://github.com/jolicode/automapper/pull/265) Set deep populate to true if passing an existing value
- [GH#266](https://github.com/jolicode/automapper/pull/266) Use composer to get installed versions instead of const

### Fixed
- [GH#244](https://github.com/jolicode/automapper/pull/244) Avoid double CI run
- [GH#247](https://github.com/jolicode/automapper/pull/247) Update invalid syntax in configuration.md for constant
- [GH#255](https://github.com/jolicode/automapper/pull/255) Fix array and collection when using deep target populate
- [GH#274](https://github.com/jolicode/automapper/pull/274) Fix support for Symfony 7.3

## [9.3.1] - 2025-03-07
### Fixed
- [GH#236](https://github.com/jolicode/automapper/pull/236) Fix null values being used in constructor arguments when not allowed

## [9.3.0] - 2025-03-07
### Added
- [GH#223](https://github.com/jolicode/automapper/pull/223) Handle array to Doctrine Collection transformations
- [GH#225](https://github.com/jolicode/automapper/pull/225) Add mapCollection method to base interface
- [GH#200](https://github.com/jolicode/automapper/pull/200) Added skip_uninitialized_values context to skip non initialized properties
- [GH#200](https://github.com/jolicode/automapper/pull/200) Changed skip_null_values behavior to not handle initialized properties anymore
- [GH#230](https://github.com/jolicode/automapper/pull/230) Allow to map unknown array into object when it's nested
- [GH#235](https://github.com/jolicode/automapper/pull/235) Add possibility to use the `NameConverterInterface` from symfony 7.2

### Removed
- [GH#200](https://github.com/jolicode/automapper/pull/200) Drop nikic/php-parser < 5.0 compatibility

### Fixed
- [GH#231](https://github.com/jolicode/automapper/pull/231) Fix cases where constructor arguments were missing but not detected
- [GH#188](https://github.com/jolicode/automapper/pull/188) Correctly handle default constructor arguments when they are objects.
- [GH#234](https://github.com/jolicode/automapper/pull/234) Fix custom providers not being registered inside the bundle

### Miscellaneous
- [GH#232](https://github.com/jolicode/automapper/pull/232) Use castor for local and CI checks on the library

## [9.2.1] - 2025-01-31
### Fixed
- [GH#207](https://github.com/jolicode/automapper/pull/207) [GH#208](https://github.com/jolicode/automapper/pull/208) Fix implicity nullable parameter deprecations
- [GH#212](https://github.com/jolicode/automapper/pull/212) Fix cases where class target has adder and remover AND constructor arguments

## [9.2.0] - 2024-11-19
### Added
- [GH#180](https://github.com/jolicode/automapper/pull/180) Add configuration to generate code with strict types
- [GH#183](https://github.com/jolicode/automapper/pull/183) Ability to change reload strategy from AutoMapper::create()
- [GH#193](https://github.com/jolicode/automapper/pull/193) add icon to symfony profiler

### Changed
- [GH#186](https://github.com/jolicode/automapper/pull/186) Optimize creation from constructor
- [GH#205](https://github.com/jolicode/automapper/pull/205) Add support for phpstan/phpdoc-parser 2

### Fixed
- [GH#184](https://github.com/jolicode/automapper/pull/184) Fix error when mapping from stdClass to constructor with nullable/optional arguments
- [GH#185](https://github.com/jolicode/automapper/pull/185) Fix constructor with default parameter array does not work with constructor_arguments context
- [GH#187](https://github.com/jolicode/automapper/pull/187) Fix regression after [GH#184](https://github.com/jolicode/automapper/pull/184)
- [GH#192](https://github.com/jolicode/automapper/pull/192) Fix source and context not passed to callable transformer

## [9.1.2] - 2024-09-03
### Fixed
- [GH#174](https://github.com/jolicode/automapper/pull/174) Fix race condition when writing generated mappers
- [GH#167](https://github.com/jolicode/automapper/pull/167) Fix property metadata attribute name in docs
- [GH#166](https://github.com/jolicode/automapper/pull/166) Remove cache for property info, use specific services instead

## [9.1.1] - 2024-06-19
### Fixed
- [GH#164](https://github.com/jolicode/automapper/pull/164) Fix type extract with @param in constructor doc block

## [9.1.0] - 2024-06-06
### Added
- [GH#153](https://github.com/jolicode/automapper/pull/153) Handle DateTime format in MapTo/MapFrom/Mapper attributes

### Fixed
- [GH#158](https://github.com/jolicode/automapper/pull/158) Actually read reload_strategy from bundle configuration
- [GH#137](https://github.com/jolicode/automapper/pull/137) Always allow to write private props in constructor
- [GH#129](https://github.com/jolicode/automapper/pull/129) Use map_private_properties when configuring ReflectionExtractor

## [9.0.2] - 2024-05-23
### Deprecated
- [GH#136](https://github.com/jolicode/automapper/pull/136) Deprecate the ability to inject AST transformer factories withing stand-alone AutoMapper

### Fixed
- [GH#131](https://github.com/jolicode/automapper/pull/131) Require mandatory packages
- [GH#132](https://github.com/jolicode/automapper/pull/132) Use DI Extension class instead of deprecated HttpKernel Extension
- [GH#130](https://github.com/jolicode/automapper/pull/130) Make ClassDiscriminatorResolver optional
- [GH#135](https://github.com/jolicode/automapper/pull/135) Fix return type of AutoMapper::create()
- [GH#139](https://github.com/jolicode/automapper/pull/139) Fix unreachable variable in BuitinTransformer
- [GH#138](https://github.com/jolicode/automapper/pull/138) Declare CopyTransformerFactory as a service
- [GH#142](https://github.com/jolicode/automapper/pull/142) Make MapperMetadata non-internal because it is used within PropertyTransformerSupportInterface interface
- [GH#148](https://github.com/jolicode/automapper/pull/148) Handle deprecated class LNumber in nikic/php-parser v5
- [GH#151](https://github.com/jolicode/automapper/pull/151) Fix type in generated code

## [9.0.1] - 2024-05-10
### Fixed
- [GH#124](https://github.com/jolicode/automapper/pull/124) Fix Symfony's WebProfiler issues
- [GH#125](https://github.com/jolicode/automapper/pull/125) Fix MetadataCollector default highlight colors

## [9.0.0] - 2024-05-06
### Added
- [GH#114](https://github.com/jolicode/automapper/pull/114) Introducing Mapper Attribute
- [GH#117](https://github.com/jolicode/automapper/pull/117) Allow multiple source/target, allow overriding attribute with priority system

### Changed
- [GH#119](https://github.com/jolicode/automapper/pull/119) Change serializer configuration naming in Symfony Bundle

### Fixed
- [GH#109](https://github.com/jolicode/automapper/pull/109) Use AutoMapper exceptions
- [GH#115](https://github.com/jolicode/automapper/pull/115) Fix generating discriminator dependencies
- [GH#116](https://github.com/jolicode/automapper/pull/116) Fix property transformer with adder and remover methods

## [9.0.0-beta.2] - 2024-04-02
### Added
- [GH#95](https://github.com/jolicode/automapper/pull/95) Add Api Platform integration
- [GH#103](https://github.com/jolicode/automapper/pull/103) Add debug command and profiler for the symfony bundle

### Changed
- [GH#104](https://github.com/jolicode/automapper/pull/104) Replace allow_constructor with constructor_strategy to have more control on how to use the constructor
- [GH#102](https://github.com/jolicode/automapper/pull/102) Change default reload behavior for the symfony bundle

### Fixed
- [GH#101](https://github.com/jolicode/automapper/pull/101) Fix some inconsistencies with symfony/serializer behavior

## [9.0.0-beta.1] - 2024-03-25
### Added
- [GH#61](https://github.com/jolicode/automapper/pull/61) Add event system during code generation, make serializer optional thanks to it
- [GH#63](https://github.com/jolicode/automapper/pull/63) Merge bundle directly into automapper, will replace automapper-bundle
- [GH#59](https://github.com/jolicode/automapper/pull/59) Add MapTo & MapFrom attributes
- [GH#78](https://github.com/jolicode/automapper/pull/78) Add MapTo & MapFrom listeners to bundle
- [GH#80](https://github.com/jolicode/automapper/pull/80) Add if feature to MapTo / MapFrom attributes
- [GH#81](https://github.com/jolicode/automapper/pull/81) Allow MapTo / MapFrom attributes in class when declaring a transformer and a name
- [GH#82](https://github.com/jolicode/automapper/pull/82) Add groups to MapTo / MapFrom attributes
- [GH#84](https://github.com/jolicode/automapper/pull/84) Allow expression language for transformer and add provider for custom functions
- [GH#86](https://github.com/jolicode/automapper/pull/86) Bundle: Allow to use eval loader instead of file
- [GH#89](https://github.com/jolicode/automapper/pull/89) Add normalizer format in context, allow skipping group checking and remove registry interface from normalizer
- [GH#96](https://github.com/jolicode/automapper/pull/96) Add a way to instantiate the target object from external service using provider
- [GH#98](https://github.com/jolicode/automapper/pull/98) Allow normalizer to only work with registered mapping

### Changed
- [GH#56](https://github.com/jolicode/automapper/pull/56) Refactor metadata
- [GH#68](https://github.com/jolicode/automapper/pull/68) Allow to use sf 5.4 for most things, remove useless deps / suggests
- [GH#71](https://github.com/jolicode/automapper/pull/71) Use interface for class metadata factory
- [GH#75](https://github.com/jolicode/automapper/pull/75) Types: better matching between types to better handle multiple types
- [GH#79](https://github.com/jolicode/automapper/pull/79) Refactor the way to create custom transformer
- [GH#90](https://github.com/jolicode/automapper/pull/90) Allow to run symfony app in tests

### Fixed
- [GH#70](https://github.com/jolicode/automapper/pull/70) Split map to / map from, fix from array
- [GH#73](https://github.com/jolicode/automapper/pull/73) Don't map unexisting context, fix target to populate
- [GH#72](https://github.com/jolicode/automapper/pull/72) Don't map property if groups specified and no groups attached
- [GH#74](https://github.com/jolicode/automapper/pull/74) Check class exists when checking reflection class in object transformer factory
- [GH#77](https://github.com/jolicode/automapper/pull/77) Try to get types from read accessor / write mutator first
- [GH#83](https://github.com/jolicode/automapper/pull/83) Fix MapFrom: correctly use method from target if asked
- [GH#85](https://github.com/jolicode/automapper/pull/85) Fix mapping with proxies
- [GH#85](https://github.com/jolicode/automapper/pull/85) Fix \Traversable normalization
- [GH#85](https://github.com/jolicode/automapper/pull/85) Fix array fetching on string indexed array
- [GH#87](https://github.com/jolicode/automapper/pull/87) Correctly map from an inherited class
- [GH#93](https://github.com/jolicode/automapper/pull/93) Fix map to overriding ignore / groups attribute from serializer
- [GH#94](https://github.com/jolicode/automapper/pull/94) Fix most phpstan issues

### Documentation
- [GH#91](https://github.com/jolicode/automapper/pull/91) Add documentation versioning
- [GH#88](https://github.com/jolicode/automapper/pull/88) Reorganize documentation structure
- [GH#92](https://github.com/jolicode/automapper/pull/92) Add doc about mapping
- [GH#98](https://github.com/jolicode/automapper/pull/98) Add migration guide into documentation

## [8.2.2] - 2024-03-19
### Added
- [GH#54](https://github.com/jolicode/automapper/pull/54) Introduce `MapperContext::DATETIME_FORCE_TIMEZONE`

### Fixed
- [GH#55](https://github.com/jolicode/automapper/pull/55) Remove most of deprecations in tests
- [GH#69](https://github.com/jolicode/automapper/pull/69) Allow to handle union types with several objects

### Documentation
- [GH#64](https://github.com/jolicode/automapper/pull/64) Use poetry to run and build documentation

## [8.2.1] - 2024-03-11
### Changed
- [GH#50](https://github.com/jolicode/automapper/pull/50) Support generator mapping
- [GH#36](https://github.com/jolicode/automapper/pull/36) Compatibility with nikic/php-parser v5

### Fixed
- [GH#52](https://github.com/jolicode/automapper/pull/52) Don't tell we support internal php classes

## [8.2.0] - 2024-03-11
### Added
- [GH#25](https://github.com/jolicode/automapper/pull/25) Pass full input object to property custom transformers
- [GH#10](https://github.com/jolicode/automapper/pull/10) Introduce custom transformers
- [GH#26](https://github.com/jolicode/automapper/pull/26) Fix mappings involving DateTimeInterface type
- [GH#37](https://github.com/jolicode/automapper/pull/37) Adds useful phpDoc annotation in generated mappers

### Changed
- [GH#27](https://github.com/jolicode/automapper/pull/27) Use PhpStanExtractor instead of PhpDocExtractor
- [GH#35](https://github.com/jolicode/automapper/pull/35) Refactoring Mapper Generator
- [GH#47](https://github.com/jolicode/automapper/pull/47) Use directly the custom transformer instead of extracting it as a callback
- [GH#48](https://github.com/jolicode/automapper/pull/48) Change the way transformer factory are injected to make it work as soon as automapper is created

### Fixed
- [GH#33](https://github.com/jolicode/automapper/pull/33) Allow usage of imported class names in custom transformers
- [GH#45](https://github.com/jolicode/automapper/pull/45) Fix composer.lock for phpstan and php-cs-fixer tooling
- [GH#44](https://github.com/jolicode/automapper/pull/44) Allow skipping uninitialized property when skipping null values

## [8.1.0] - 2023-12-14
### Added
- [GH#22](https://github.com/jolicode/automapper/pull/22) Added generic AST extractor
- [GH#21](https://github.com/jolicode/automapper/pull/21) Add VERSION constants within AutoMapper class and use it for transformers hashes

### Changed
- [GH#19](https://github.com/jolicode/automapper/pull/19) Use attributes everywhere instead of annotations
- [GH#18](https://github.com/jolicode/automapper/pull/18) Symfony 7 support

## [8.0.2] - 2023-11-06
### Added
- [GH#11](https://github.com/jolicode/automapper/pull/11) Added phpstan level 5 in CI

### Fixed
- [GH#9](https://github.com/jolicode/automapper/pull/9) fix: `mapPrivatePropertiesAndMethod` should not be mandatory
- [GH#15](https://github.com/jolicode/automapper/pull/15) fix: check class existence in SymfonyUidTransformerFactory

## [8.0.1] - 2023-10-04
### Changed
- [GH#6](https://github.com/jolicode/automapper/pull/6) Document all AST code by explaining what it generates

### Fixed
- [GH#7](https://github.com/jolicode/automapper/pull/7) Fix NullableTransformer should check if array key exists

## [8.0.0] - 2023-09-26
### Changed
- Modernization, PHP 8.2 and typed properties everywhere
- [GH#1](https://github.com/jolicode/automapper/pull/1) Better private properties handling

### Fixed
- [GH#753](https://github.com/janephp/janephp/pull/753) Fix: AutoMapper should accept getters with default properties

## [7.5.3] - 2023-08-04
### Fixed
- [GH#742](https://github.com/janephp/janephp/pull/742) Always require registry during cache warmup
- [GH#741](https://github.com/janephp/janephp/pull/741) `#[MapToContext]` should accept virtual properties

## [7.5.2] - 2023-07-10
### Added
- [AutoMapper] [GH#733](https://github.com/janephp/janephp/pull/733) Configure date format with context
- [AutoMapper] [GH#731](https://github.com/janephp/janephp/pull/731) Introduce new attribute `MapToContext`

### Fixed
- [AutoMapper] [GH#734](https://github.com/janephp/janephp/pull/734) Cache warmer should generate mappers for nested classes

## [7.5.1] - 2023-06-13
### Fixed
- [AutoMapper] [GH#729](https://github.com/janephp/janephp/pull/729) Allow to add full objects in `allowed_attribute` context

## [7.5.0] - 2023-04-24
### Changed
- [AutoMapper] [GH#720](https://github.com/janephp/janephp/pull/720) Add mixed return type to generated mappers
- [AutoMapper] [GH#721](https://github.com/janephp/janephp/pull/721) Create mappers on Symfony cache warmup

## [7.4.4] - 2023-04-14
### Added
- [AutoMapper] [GH#710](https://github.com/janephp/janephp/pull/710) Add Enum support in AutoMapper bundle
- [AutoMapper] [GH#711](https://github.com/janephp/janephp/pull/711) Allow nesting properties with `MapperContext::isAllowedAttribute()`
- [AutoMapper] [GH#713](https://github.com/janephp/janephp/pull/713) Use serializer's "ignore" attribute
- [AutoMapper] [GH#714](https://github.com/janephp/janephp/pull/714) Allow custom context in AutomapperNormalizer
- [AutoMapper] [GH#716](https://github.com/janephp/janephp/pull/716) Add readonly properties support
- [AutoMapper] [GH#718](https://github.com/janephp/janephp/pull/718) Disallow readonly target when using object to populate

## [7.4.3] - 2023-03-23
### Added
- [AutoMapper] [GH#707](https://github.com/janephp/janephp/pull/707) Add Enum support

## [7.2.4] - 2022-06-15
### Fixed
- [AutoMapper] [GH#624](https://github.com/janephp/janephp/pull/624) AutoMapper directory creation should be out of registry functions

## [7.2.3] - 2022-06-15
### Changed
- [AutoMapper] [GH#623](https://github.com/janephp/janephp/pull/623) We don't need registry when not hot reloading

## [7.2.2] - 2022-03-21
### Fixed
- [AutoMapper] [GH#606](https://github.com/janephp/janephp/pull/606) Lock file when writing in AutoMapper registry

## [7.1.7] - 2022-02-03
### Fixed
- [AutoMapper] [GH#594](https://github.com/janephp/janephp/pull/594) Issue when no targetTypes in BuiltinTransformer

## [7.1.6] - 2022-01-27
### Fixed
- [AutoMapper] [GH#589](https://github.com/janephp/janephp/pull/589) Fix setting properties when using target to populate object

## [7.1.4] - 2021-12-16
### Fixed
- [AutoMapper] [GH#567](https://github.com/janephp/janephp/pull/567) Fixed MapperContext::withNewContext target_to_populate value

## [7.1.3] - 2021-11-12
### Changed
- [AutoMapper] [GH#564](https://github.com/janephp/janephp/pull/564) Remove deprecations

### Fixed
- [AutoMapper] [GH#567](https://github.com/janephp/janephp/pull/567) Fix the value of `target_to_populate` on `MapperContext::withNewContext` call

## [7.1.2] - 2021-10-18
### Fixed
- [AutoMapper] [GH#560](https://github.com/janephp/janephp/pull/560) Fix fail on generic object without explicit classname

## [7.1.1] - 2021-10-08
### Fixed
- [AutoMapper] [GH#553](https://github.com/janephp/janephp/pull/553) Fix generated Mappers with adder calls

## [7.1.0] - 2021-06-25
### Added
- [AutoMapper] [GH#546](https://github.com/janephp/janephp/pull/546) Add stdClass to stdClass transformation support

### Changed
- [AutoMapper] [GH#536](https://github.com/janephp/janephp/pull/536) Update benchmark scripts

## [7.0.0] - 2021-05-19
### Added
- [AutoMapper] [GH#462](https://github.com/janephp/janephp/pull/462) Move bundle out of the component
- [AutoMapper] [GH#433](https://github.com/janephp/janephp/pull/433) Handle dictionaries with ArrayTransformer
- [AutoMapper] [GH#432](https://github.com/janephp/janephp/pull/432) Ignore API Platform resources when using AutoMapper normalizer
- [AutoMapper] [GH#495](https://github.com/janephp/janephp/pull/495) Add Symfony Uid transformers #495
- [AutoMapper] [GH#507](https://github.com/janephp/janephp/pull/507) Add `skip_null_values` feature

### Changed
- [AutoMapper] [GH#458](https://github.com/janephp/janephp/pull/458) Add PrioritizedTransformerFactoryInterface and implementation
- [AutoMapper] [GH#459](https://github.com/janephp/janephp/pull/459) Add DependentTransformerInterface and implementation
- [AutoMapper] [GH#460](https://github.com/janephp/janephp/pull/460) Add AssignedByReferenceTransformerInterface and implementation

### Fixed
- [AutoMapper] [GH#461](https://github.com/janephp/janephp/pull/461) Transformer arguments typo
- [AutoMapper] [GH#487](https://github.com/janephp/janephp/pull/487)  Can not call getName when type is adders/removers

## [6.3.3] - 2021-02-10
### Changed
- [AutoMapper] [GH#498](https://github.com/janephp/janephp/pull/498) Improve FileLoader: do not use registry at all when hot reload is disabled.
- [AutoMapper] [GH#498](https://github.com/janephp/janephp/pull/498) When using bundle: automatically disable hot reload when not in debug mode.

## [6.3.2] - 2020-12-23
### Changed
- [AutoMapper] [GH#465](https://github.com/janephp/janephp/pull/465) Allow dateTimeFormat customisation when initialising

## [6.3.0] - 2020-11-22
### Added
- [AutoMapper] [GH#443](https://github.com/janephp/janephp/pull/443) Add configuration to use custom NameConverter
- [AutoMapper] [GH#446](https://github.com/janephp/janephp/pull/446) Add autoconfigure on TransformerFactoryInterface
- [AutoMapper] [GH#453](https://github.com/janephp/janephp/pull/453) Introducing autoregistering of custom Mapper configuration

### Changed
- [AutoMapper] [GH#431](https://github.com/janephp/janephp/pull/431) Add a second parameter to `forMember` with target object
- [AutoMapper] [GH#452](https://github.com/janephp/janephp/pull/452) Improve `ClassLoaderInterface` service definition

## [6.2.5] - 2020-11-18
### Fixed
- [AutoMapper] [GH#426](https://github.com/janephp/janephp/pull/426) Fix mapping for empty collection value on an array property

## [6.2.0] - 2020-09-09
### Added
- [AutoMapper] [GH#397](https://github.com/janephp/janephp/pull/397) Update AutoMapper to be able to bind custom TransformerFactory

### Changed
- [AutoMapper] [GH#403](https://github.com/janephp/janephp/pull/403)  Allow ^5.0 for phpdocumentor/reflection-docblock

### Fixed
- [AutoMapper] [GH#396](https://github.com/janephp/janephp/pull/396) Typo in DateTime transformer

## [6.1.0] - 2020-08-20
### Changed
- [AutoMapper] [GH#306](https://github.com/janephp/janephp/pull/306) AutoMapper update

### Fixed
- [AutoMapper] [GH#354](https://github.com/janephp/janephp/pull/354) Do not try to create an instance of an interface
- [AutoMapper] [GH#353](https://github.com/janephp/janephp/pull/353) Allow date_time_format override from bundle
- [AutoMapper] [GH#372](https://github.com/janephp/janephp/pull/372) Use copy transformer for sibling arrays

## [5.3.0] - 2020-01-15
### Added
* [AutoMapper] [GH#214](https://github.com/janephp/janephp/pull/214) Added a quick documentation about the AutoMapper

## [5.2.1] - 2019-11-25
### Fixed
* [AutoMapper] [GH#179](https://github.com/janephp/janephp/pull/179) Fixing incompatible changes in Symfony 5.0

[10.4.1]: https://github.com/jolicode/automapper/compare/10.4.0...10.4.1
[10.4.0]: https://github.com/jolicode/automapper/compare/10.3.0...10.4.0
[10.3.0]: https://github.com/jolicode/automapper/compare/10.2.0...10.3.0
[10.2.0]: https://github.com/jolicode/automapper/compare/10.1.0...10.2.0
[10.1.0]: https://github.com/jolicode/automapper/compare/10.0.3...10.1.0
[10.0.3]: https://github.com/jolicode/automapper/compare/10.0.2...10.0.3
[10.0.2]: https://github.com/jolicode/automapper/compare/10.0.1...10.0.2
[10.0.1]: https://github.com/jolicode/automapper/compare/10.0.0...10.0.1
[10.0.0]: https://github.com/jolicode/automapper/compare/9.5.0...10.0.0
[9.5.1]: https://github.com/jolicode/automapper/compare/9.5.0...9.5.1
[9.5.0]: https://github.com/janephp/janephp/compare/9.4.1...9.5.0
[9.4.1]: https://github.com/janephp/janephp/compare/9.4.0...9.4.1
[9.4.0]: https://github.com/janephp/janephp/compare/9.3.1...9.4.0
[9.3.1]: https://github.com/janephp/janephp/compare/9.3.0...9.3.1
[9.3.0]: https://github.com/janephp/janephp/compare/9.2.1...9.3.0
[9.2.1]: https://github.com/janephp/janephp/compare/9.2.0...9.2.1
[9.2.0]: https://github.com/janephp/janephp/compare/9.1.2...9.2.0
[9.1.2]: https://github.com/janephp/janephp/compare/9.1.1...9.1.2
[9.1.1]: https://github.com/janephp/janephp/compare/9.1.0...9.1.1
[9.1.0]: https://github.com/janephp/janephp/compare/9.0.2...9.1.0
[9.0.2]: https://github.com/janephp/janephp/compare/9.0.1...9.0.2
[9.0.1]: https://github.com/janephp/janephp/compare/9.0.0...9.0.1
[9.0.0]: https://github.com/janephp/janephp/compare/9.0.0-beta.2...9.0.0
[9.0.0-beta.2]: https://github.com/janephp/janephp/compare/9.0.0-beta.1...9.0.0-beta.2
[9.0.0-beta.1]: https://github.com/janephp/janephp/compare/8.2.2...9.0.0-beta.1
[8.2.2]: https://github.com/janephp/janephp/compare/8.2.1...8.2.2
[8.2.1]: https://github.com/janephp/janephp/compare/8.2.0...8.2.1
[8.2.0]: https://github.com/janephp/janephp/compare/8.1.0...8.2.0
[8.1.0]: https://github.com/janephp/janephp/compare/8.0.2...8.1.0
[8.0.2]: https://github.com/janephp/janephp/compare/8.0.1...8.0.2
[8.0.1]: https://github.com/janephp/janephp/compare/8.0.0...8.0.1

# DateTime format

There is multiple ways to tell the AutoMapper which DateTime format to use. All theses have their own advantages and 
act differently. Here is a hierarchy of each way to set this format:

- AutoMapper context;
- Property attribute;
- Mapper attribute;
- Symfony Bundle configuration.

Considering this order, if you set a format in a Mapper attribute and in a property attribute, we will use the 
property attribute format because it is a higher priority.

## AutoMapper context

To force a DateTime format everywhere you can use the AutoMapper context with the `MapperContext::DATETIME_FORMAT`:

```php
use AutoMapper\MapperContext;

$source = new Source();
$target = $autoMapper->map($source, 'array', [MapperContext::DATETIME_FORMAT => \DateTimeInterface::ATOM]);
```

To use a given timezone, use `MapperContext::DATETIME_TIMEZONE` (the `datetime_timezone` option of the Symfony
serializer is used as well): written dates are converted to this timezone before being formatted, and read dates
without timezone information are created in it. `MapperContext::DATETIME_FORCE_TIMEZONE` only applies to the read
dates, and takes precedence over it.

```php
$target = $autoMapper->map($source, 'array', [MapperContext::DATETIME_TIMEZONE => 'Europe/Paris']);
```

Like the Symfony serializer, a `\DateInterval` mapped to an array or to a `string` property is written as its
ISO 8601 duration (`P1Y2M3DT4H5M6S`), the format can be changed with `MapperContext::DATEINTERVAL_FORMAT` (the
`dateinterval_format` option of the Symfony serializer, see
[`DateInterval::format()`](https://www.php.net/manual/dateinterval.format.php)). A string read from an array or from a
`string` property into a `\DateInterval` property must be an ISO 8601 duration matching this format: with the default
`%rP%yY%mM%dDT%hH%iM%sS` format, a negative duration starts with `-`, and a `%RP...` format requires a `+` or `-` sign.

A `\DateTimeZone` mapped to an array or to a `string` property is written as its name (`Europe/Paris`, `+02:00`),
and created back from it.

Mapped to another `\DateInterval` or `\DateTimeZone` property, the interval is cloned and the timezone is copied.

> [!NOTE]
> Be aware that by using AutoMapper context, any `#[MapTo]`, `#[MapFrom]`, `#[Mapper]` attribute or bundle configuration 
> will be ignored.

## Property attribute

To set a DateTime format onto a `#[MapTo]` attribute (this will be the same for `#[MapFrom]` attribute), you'll have 
to do as following:

```php
class Source
{
    #[MapTo(dateTimeFormat: \DateTimeInterface::ATOM)]
    public \DateTimeImmutable $dateTime;
}
```

> [!NOTE]
> If you have a `#[Mapper]` attribute onto the same class with a DateTime format set or a Bundle configuration set, it 
> will be ignored and the property attribute configuration will be used.

## Mapper attribute

To set a DateTime format onto a `#[Mapper]` attribute, you'll have to do as following:

```php
#[Mapper(dateTimeFormat: \DateTimeInterface::ATOM)]
class Source
{
    public \DateTimeImmutable $dateTime;
}
```

> [!NOTE]
> If you have a bundle configuration it will be ignored and the mapper attribute will be used.

## Symfony Bundle configuration

```yaml
automapper:
  date_time_format: !php/const:DateTimeInterface::ATOM
```

> [!NOTE]
> If you use an attribute DateTime format or the AutoMapper context, this configuration will be ignored.

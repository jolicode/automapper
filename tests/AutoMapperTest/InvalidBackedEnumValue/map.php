<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\InvalidBackedEnumValue;

use AutoMapper\Tests\AutoMapperBuilder;

enum Status: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}

class Target
{
    public Status $status;
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    // an invalid backing value still throws a \ValueError, and an invalid type a \TypeError, when mapping directly
    foreach (['invalid-value' => 'unknown', 'invalid-type' => ['active']] as $name => $status) {
        try {
            yield $name => $autoMapper->map(['status' => $status], Target::class);
        } catch (\Throwable $th) {
            yield $name => [
                'class' => $th::class,
                'value_error' => $th instanceof \ValueError,
                'type_error' => $th instanceof \TypeError,
                'message' => $th->getMessage(),
            ];
        }
    }
})();

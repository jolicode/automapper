<?php

declare(strict_types=1);

namespace AutoMapper\Tests\AutoMapperTest\SerializedPath;

use AutoMapper\Tests\AutoMapperBuilder;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Attribute\SerializedPath;

class User
{
    #[SerializedPath('[profile][identity][name]')]
    public string $name;

    #[SerializedPath('[profile][age]')]
    public int $age;

    #[SerializedName('mail')]
    public string $email;
}

final readonly class Address
{
    public function __construct(
        #[SerializedPath('[location][city]')]
        public string $city,
        public string $country = 'France',
    ) {
    }
}

return (static function () {
    $autoMapper = AutoMapperBuilder::buildAutoMapper();

    $user = new User();
    $user->name = 'Jane';
    $user->age = 30;
    $user->email = 'jane@example.com';

    yield 'object-to-array' => $autoMapper->map($user, 'array');

    yield 'array-to-object' => $autoMapper->map([
        'profile' => ['identity' => ['name' => 'John'], 'age' => 42],
        'mail' => 'john@example.com',
    ], User::class);

    yield 'array-to-object-missing-path' => $autoMapper->map(['profile' => ['age' => 42]], User::class);

    yield 'constructor-object-to-array' => $autoMapper->map(new Address('Lille'), 'array');

    yield 'constructor-array-to-object' => $autoMapper->map(['location' => ['city' => 'Lille'], 'country' => 'Belgium'], Address::class);
})();

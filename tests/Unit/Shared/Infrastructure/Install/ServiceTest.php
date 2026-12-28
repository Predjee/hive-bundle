<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Install;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Infrastructure\Install\Service;

final class ServiceTest extends TestCase
{
    #[DataProvider('versions')]
    public function testItComesInTheStabilityOfTheBundle(Service $service, ?string $version, string $asked): void
    {
        self::assertSame($asked, $service->requirement($version));
    }

    /**
     * @return iterable<string, array{Service, string|null, string}>
     */
    public static function versions(): iterable
    {
        yield 'a release' => [Service::Stripe, 'v1.0.0', 'yiggle/hive-stripe'];
        yield 'a candidate' => [Service::Stripe, 'v1.0.0-RC1', 'yiggle/hive-stripe:^1.0@RC'];
        yield 'a beta' => [Service::Dhl, '1.1.0-beta2', 'yiggle/hive-dhl:^1.1@beta'];
        yield 'a branch with a number' => [Service::Sendcloud, '1.0.x-dev', 'yiggle/hive-sendcloud:^1.0@dev'];
        yield 'a branch that goes by a number' => [Service::Sendcloud, 'dev-main || 1.0.x-dev', 'yiggle/hive-sendcloud:^1.0@dev'];
        yield 'a branch' => [Service::MyParcel, 'dev-main', 'yiggle/hive-myparcel:@dev'];
        yield 'nothing known' => [Service::Stripe, null, 'yiggle/hive-stripe'];
        yield 'a package of somebody else' => [Service::Mollie, 'v1.0.0-RC1', 'mollie/mollie-api-php'];
    }
}

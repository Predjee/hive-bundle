<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Check;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Infrastructure\Check\SiteAddressCheck;

final class SiteAddressCheckTest extends TestCase
{
    #[TestWith(['', CheckStatus::Warning])]
    #[TestWith(['http://localhost', CheckStatus::Warning])]
    #[TestWith(['http://localhost:8000', CheckStatus::Ok])]
    #[TestWith(['https://shop.example', CheckStatus::Ok])]
    public function testItWarnsWhileMailsLinkToNowhere(string $address, CheckStatus $status): void
    {
        self::assertSame($status, new SiteAddressCheck($address)->check()[0]->status);
    }
}

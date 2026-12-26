<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Account;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Account\Application\Login\ReturnPath;

final class ReturnPathTest extends TestCase
{
    #[TestWith(['/en/mine'])]
    #[TestWith(['/en/mine?tab=2#orders'])]
    #[TestWith(['/'])]
    public function testAPageOfThisSite(string $path): void
    {
        self::assertSame($path, ReturnPath::of($path));
    }

    #[TestWith([''])]
    #[TestWith(['https://evil.test/'])]
    #[TestWith(['//evil.test/'])]
    #[TestWith(['/\\evil.test/'])]
    #[TestWith(["/\t/evil.test"])]
    #[TestWith(["/en\r\nSet-Cookie: a=b"])]
    #[TestWith(['javascript:alert(1)'])]
    public function testNeverAnotherSite(string $path): void
    {
        self::assertNull(ReturnPath::of($path));
    }
}

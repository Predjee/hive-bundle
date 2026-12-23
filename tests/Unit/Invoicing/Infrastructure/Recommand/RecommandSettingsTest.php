<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Infrastructure\Recommand;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Infrastructure\Recommand\RecommandSettings;

final class RecommandSettingsTest extends TestCase
{
    public function testAnUnsetEnvironmentVariableCountsAsEmpty(): void
    {
        $settings = new RecommandSettings('https://app.recommand.eu', 'key', 'secret', 'company', null);

        self::assertSame([], $settings->missing());
        self::assertFalse($settings->signs('{}', 'sha256=' . hash_hmac('sha256', '{}', '')), 'Without a secret no webhook is trusted.');
        self::assertSame(['api_key', 'api_secret', 'company_id'], new RecommandSettings('https://app.recommand.eu', null, null, null, null)->missing());
    }
}

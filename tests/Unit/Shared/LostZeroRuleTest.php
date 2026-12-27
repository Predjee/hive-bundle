<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Tests\Support\PHPStan\LostZeroRule;

/**
 * @extends RuleTestCase<LostZeroRule>
 */
final class LostZeroRuleTest extends RuleTestCase
{
    public function testAFilterThatDropsZeroFailsAnalysis(): void
    {
        $message = 'array_filter() without a callback drops the text "0"; use Joined::with().';
        $this->analyse([__DIR__ . '/../../Fixtures/PHPStan/lost-zero.php'], [[$message, 7], [$message, 8]]);
    }

    public function testZeroIsAText(): void
    {
        self::assertSame('Ring · 0', Joined::with(' · ', ['Ring', null, '', '0']));
    }

    protected function getRule(): Rule
    {
        return new LostZeroRule();
    }
}

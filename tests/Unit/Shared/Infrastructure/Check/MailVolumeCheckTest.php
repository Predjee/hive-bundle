<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Check;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Application\Mail\MailVolumeInterface;
use Yiggle\Hive\Shared\Infrastructure\Check\MailVolumeCheck;

final class MailVolumeCheckTest extends TestCase
{
    public function testWithoutALimitTheCountIsShownAndTheLimitSuggested(): void
    {
        $result = new MailVolumeCheck($this->volume(1200))->check()[0];

        self::assertSame(CheckStatus::Ok, $result->status);
        self::assertStringContainsString('1200 recipients', $result->message);
        self::assertStringContainsString('yiggle_hive.mail.daily_limit', $result->message);
    }

    /**
     * @return iterable<string, array{int, CheckStatus}>
     */
    public static function usage(): iterable
    {
        yield 'well below' => [399, CheckStatus::Ok];
        yield 'at 80 %' => [400, CheckStatus::Warning];
        yield 'just below the limit' => [499, CheckStatus::Warning];
        yield 'at the limit' => [500, CheckStatus::Error];
        yield 'over the limit' => [650, CheckStatus::Error];
    }

    #[DataProvider('usage')]
    public function testItWarnsFrom80PercentAndFailsAtTheLimit(int $sent, CheckStatus $expected): void
    {
        $result = new MailVolumeCheck($this->volume($sent), 500)->check()[0];

        self::assertSame($expected, $result->status);
        self::assertStringContainsString(\sprintf('%d of 500 recipients', $sent), $result->message);
    }

    public function testCloseToTheLimitItNamesTheWaysOut(): void
    {
        $message = new MailVolumeCheck($this->volume(450), 500)->check()[0]->message;

        self::assertStringContainsString('yiggle_hive.mail.transport', $message);
        self::assertStringContainsString('one summary a day', $message);
    }

    private function volume(int $lastDay): MailVolumeInterface
    {
        return new readonly class($lastDay) implements MailVolumeInterface {
            public function __construct(
                private int $lastDay,
            ) {
            }

            public function record(int $recipients): void
            {
            }

            public function lastDay(): int
            {
                return $this->lastDay;
            }
        };
    }
}

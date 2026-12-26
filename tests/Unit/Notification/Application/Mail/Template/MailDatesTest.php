<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Application\Mail\Template;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Translator;
use Yiggle\Hive\Notification\Application\Mail\Template\MailAnswerText;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Tests\Support\Shared\FixedTimeZone;
use Yiggle\Hive\Tests\Support\Submission\FieldValueMappers;

final class MailDatesTest extends TestCase
{
    #[TestWith(['nl', '1 januari 2027'])]
    #[TestWith(['en_US', 'January 1, 2027'])]
    #[TestWith(['de', '1. Januar 2027'])]
    public function testADateReadsAsInTheLanguageOfTheMailOnTheClockOfTheSite(string $locale, string $expected): void
    {
        $texts = new MailAnswerText(FieldValueMappers::core(), new Translator($locale), new SiteClock(new FixedTimeZone('Europe/Amsterdam')));

        self::assertSame($expected, $texts->dayOf(new \DateTimeImmutable('2026-12-31 23:30 UTC')));
    }
}

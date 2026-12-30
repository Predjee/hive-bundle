<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Submission\UserInterface\FieldType\Handler;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Validation;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\UserInterface\FieldType\Handler\DateFieldTypeHandler;
use Yiggle\Hive\Tests\Support\Shared\FixedTimeZone;

final class DateFieldTypeHandlerTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>, string, bool}>
     */
    public static function days(): iterable
    {
        $period = [
            'min' => '2027-03-10',
            'max' => '2027-03-20',
        ];
        yield 'the first day' => [$period, '2027-03-10', true];
        yield 'the last day' => [$period, '2027-03-20', true];
        yield 'the day before' => [$period, '2027-03-09', false];
        yield 'the day after' => [$period, '2027-03-21', false];
        // Today is 1 March, where the site is.
        $ahead = [
            'minDays' => 0,
            'maxDays' => '14',
        ];
        yield 'today' => [$ahead, '2027-03-01', true];
        yield 'yesterday' => [$ahead, '2027-02-28', false];
        yield 'two weeks ahead' => [$ahead, '2027-03-15', true];
        yield 'a day more' => [$ahead, '2027-03-16', false];
        yield 'the strictest counts' => [[
            ...$ahead,
            'min' => '2027-03-05',
        ], '2027-03-04', false];
        // It is 1 March in Amsterdam, and still 28 February on the server.
        yield 'eighteen today, where the site is' => [[
            'minAge' => 18,
        ], '2009-03-01', true];
        yield 'eighteen tomorrow' => [[
            'minAge' => 18,
        ], '2009-03-02', false];
    }

    /**
     * @param array<string, mixed> $settings
     */
    #[DataProvider('days')]
    public function testADayWithinTheLimitsIsAccepted(array $settings, string $day, bool $accepted): void
    {
        $server = date_default_timezone_get();
        date_default_timezone_set('UTC');
        try {
            $clock = new SiteClock(new FixedTimeZone('Europe/Amsterdam'), new MockClock('2027-02-28 23:30', 'UTC'));
            $constraints = array_filter(new DateFieldTypeHandler(new IdentityTranslator(), $clock)->getConstraints($settings), static fn (object $constraint): bool => $constraint instanceof Constraint);

            self::assertCount($accepted ? 0 : 1, Validation::createValidator()->validate(new \DateTimeImmutable($day), $constraints));
        } finally {
            date_default_timezone_set($server);
        }
    }
}

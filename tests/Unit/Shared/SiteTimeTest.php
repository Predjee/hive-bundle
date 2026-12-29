<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Modules\Modules;

/**
 * People and the server rarely share a time zone. A date that passes `SiteClock` is right for both; these are the ways
 * around it, each of which once was a discount code ending an hour late or an invoice dated the day before.
 */
final class SiteTimeTest extends TestCase
{
    /**
     * What it is => [pattern, files that may, as they handle calendar days or machines instead of people].
     */
    private const array WAYS_AROUND = [
        'reads a date without a time zone' => ['/new \\\\DateTimeImmutable\(\$(?!day->format)/', [
            'modules/commerce/src/Invoicing/Domain/Model/InvoicePaymentTerms.php',
            'modules/forms/src/Notification/Infrastructure/Mail/Doctrine/DoctrineAdminDigestLog.php',
            'modules/commerce/src/Tax/Application/TaxRates.php',
            'modules/tickets/src/Ticket/Domain/CalendarDay.php',
        ]],
        'fills a date and time field' => ['/Y-m-d\\\\TH:i/', []],
        'takes the day of the server for today' => ['/now\(\)->setTime\(0, 0\)|[\'"](?:today|tomorrow|yesterday)[\'"]\)|now\(\)->format\((?!\\\\DATE_ATOM|self::DATE_FORMAT)/', []],
        'takes the day of the server for the day of a moment' => ['/At\(\)\??->format\((?!\\\\DATE_ATOM)/', [
            'modules/forms/src/Submission/Infrastructure/Console/PersonalDataCommand.php',
        ]],
        'writes a date out for people' => ['/IntlDateFormatter::formatObject|new \\\\IntlDateFormatter/', [
            'modules/catalog/src/Catalog/Infrastructure/AttributeType/DateType.php',
        ]],
        'writes a date as one country does' => ['/format\(\'d[-\/.]m[-\/.]Y/', [
            'modules/forms/src/Submission/Application/Search/AnswerSearchText.php',
        ]],
        'asks for the time zone of the server' => ['/date_default_timezone_get/', [
            'modules/commerce/src/Ordering/Domain/Model/ShopSettings.php',
        ]],
    ];

    public function testDatesForPeopleGoThroughTheSiteClock(): void
    {
        $found = [];
        $unused = [];
        foreach (self::WAYS_AROUND as $what => [$pattern, $allowed]) {
            $files = self::matching(new Finder()->files()->in(Modules::in('src'))->name('*.php')->notPath('Shared/Application/Time'), $pattern);
            foreach (array_diff($files, $allowed) as $file) {
                $found[] = $file . ' ' . $what;
            }
            array_push($unused, ...array_diff($allowed, $files));
        }

        self::assertSame([], $found, 'Take SiteClock: read() and write() for a field, today() and dayOf() for a day, dateText() for a text.');
        self::assertSame([], $unused, 'No longer needs an exception.');
    }

    public function testDaysAreWrittenOutByTheClockOfTheSite(): void
    {
        $elsewhere = [];
        foreach (new Finder()->files()->in(Modules::in('src'))->name('*.php') as $file) {
            if ($file->getFilename() !== 'SiteClock.php' && str_contains((string) file_get_contents($file->getPathname()), 'IntlDateFormatter::create(')) {
                $elsewhere[] = $file->getFilename();
            }
        }

        self::assertSame([], $elsewhere, 'Use SiteClock, which knows the time zone of the site.');
    }

    public function testTemplatesShowMomentsWithTheHiveFilters(): void
    {
        $found = self::matching(
            new Finder()->files()->in(Modules::in('templates'))->name('*.twig'),
            '/(?<!"now"|\'now\')\|date\((?!\'c\'\))|\|format_(?:date|datetime|time)\b/',
        );

        self::assertSame([], $found, 'Use |hive_date or |hive_datetime.');
    }

    /**
     * @return list<string>
     */
    private static function matching(Finder $files, string $pattern): array
    {
        $found = [];
        foreach ($files as $file) {
            if (preg_match($pattern, $file->getContents()) === 1) {
                $found[] = 'modules/' . substr((string) strstr($file->getPathname(), '/modules/'), 9);
            }
        }
        sort($found);

        return $found;
    }
}

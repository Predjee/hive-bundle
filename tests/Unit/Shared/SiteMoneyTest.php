<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Packages\Packages;

/**
 * A site sells in any currency and is read in any language. These are the ways to forget that, each of which once was a
 * dollar shop whose new checkout asked for euros, or a total in Dutch notation in an English mail.
 */
final class SiteMoneyTest extends TestCase
{
    /**
     * What it is => [pattern, files that may].
     */
    private const array SHORTCUTS = [
        'names the euro' => ["/'EUR'|€/", [
            // What the column holds until a form is given a currency; the site's is filled in before that.
            'packages/hive-forms/src/Form/Application/Pricing/NoPaymentProfile.php',
            'packages/hive-forms/src/Form/Domain/Receipt/Receipt.php',
            'packages/hive-commerce/src/Payment/Domain/Model/PaymentSettings.php',
            'packages/hive-core/src/Shared/Application/Money/SiteCurrency.php',
            'packages/hive-forms/src/Submission/Application/Message/CompleteSubmission.php',
            'packages/hive-forms/src/Submission/Domain/Model/SubmissionPrice.php',
            // A symbol people may type along, and examples in comments.
            'packages/hive-catalog/src/Catalog/Application/Search/CatalogNumberInterface.php',
            'packages/hive-commerce/src/Discount/UserInterface/DiscountFields.php',
            'packages/hive-forms/src/Form/Domain/FieldType/AdminFieldTypeInterface.php',
            'packages/hive-core/src/Shared/Application/Money/PriceValueProblems.php',
            'packages/hive-core/src/Shared/Domain/Money/Currency.php',
            // A made-up invoice, and a bank code that only exists for euros.
            'packages/hive-commerce/src/Invoicing/Application/Layout/SampleInvoice.php',
            'packages/hive-commerce/src/Invoicing/Domain/Model/EpcCreditTransfer.php',
        ]],
        'writes an amount as the Dutch do' => ["/number_format\\([^;]*',',\\s*'\\.'\\)/", []],
        'takes a hundred cents for granted' => ['/(?:[mM]inor|[vV]alue(?:\(\))?|amount|minimum)\s*[*\/]\s*100\b/', []],
    ];

    public function testAmountsFollowTheCurrencyAndTheLanguage(): void
    {
        $found = [];
        $unused = [];
        foreach (self::SHORTCUTS as $what => [$pattern, $allowed]) {
            $files = [];
            foreach (new Finder()->files()->in(Packages::in('src'))->name('*.php')->sortByName() as $file) {
                if (preg_match($pattern, $file->getContents()) === 1) {
                    $files[] = 'packages/' . substr((string) strstr($file->getPathname(), '/packages/'), 10);
                }
            }
            foreach (array_diff($files, $allowed) as $file) {
                $found[] = $file . ' ' . $what;
            }
            array_push($unused, ...array_diff($allowed, $files));
        }

        self::assertSame([], $found, 'Take SiteCurrency for what the site sells in, Currency for minor units and MoneyFormatter for people.');
        self::assertSame([], $unused, 'No longer needs an exception.');
    }
}

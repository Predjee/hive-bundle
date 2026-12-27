<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Modules\Modules;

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
            'modules/forms/src/Form/Application/Pricing/NoPaymentProfile.php',
            'modules/forms/src/Form/Domain/Receipt/Receipt.php',
            'modules/commerce/src/Payment/Domain/Model/PaymentSettings.php',
            'modules/core/src/Shared/Application/Money/SiteCurrency.php',
            'modules/forms/src/Submission/Application/Message/CompleteSubmission.php',
            'modules/forms/src/Submission/Domain/Model/SubmissionPrice.php',
            // A symbol people may type along, and examples in comments.
            'modules/catalog/src/Catalog/Application/Search/CatalogNumberInterface.php',
            'modules/commerce/src/Discount/UserInterface/DiscountFields.php',
            'modules/forms/src/Form/Domain/FieldType/AdminFieldTypeInterface.php',
            'modules/core/src/Shared/Application/Money/PriceValueProblems.php',
            'modules/core/src/Shared/Domain/Money/Currency.php',
            // A made-up invoice, and a bank code that only exists for euros.
            'modules/commerce/src/Invoicing/Application/Layout/SampleInvoice.php',
            'modules/commerce/src/Invoicing/Domain/Model/EpcCreditTransfer.php',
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
            foreach (new Finder()->files()->in(Modules::in('src'))->name('*.php')->sortByName() as $file) {
                if (preg_match($pattern, $file->getContents()) === 1) {
                    $files[] = 'modules/' . substr((string) strstr($file->getPathname(), '/modules/'), 9);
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

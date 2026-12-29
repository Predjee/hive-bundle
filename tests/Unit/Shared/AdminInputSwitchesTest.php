<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Modules\Modules;

/**
 * A form of the admin sends null for a switch nobody touched, so an input that wants true or false refuses a new record.
 */
final class AdminInputSwitchesTest extends TestCase
{
    /**
     * Sent by a dialog, an import or a list inside a form, which always say true or false or leave it out.
     */
    private const array ALWAYS_SAID = [
        'CancelSubmissionInput::releasePlaces',
        'CategorySeoInput::seoHideInSitemap',
        'CategorySeoInput::seoNoIndex',
        'CopyProductInput::withVariants',
        'CopyProductLanguageInput::overwrite',
        // GateInput, KindInput and PartInput read what the screen sent themselves, with a default.
        'GateInput::blocks',
        'GateInput::sells',
        'KindInput::extra',
        'KindInput::needsTicket',
        'KindInput::onSale',
        'NewsInput::callsOff',
        'NewsInput::givesBack',
        'PartInput::atChosenTime',
        'PartInput::ownTimes',
        'ProductTypeAttributeInput::required',
        'ReceiveOfflinePaymentInput::sendInvoice',
        'RefundInput::releasePlaces',
        'RuleInput::usual',
        'StartImportInput::newChoices',
        'StartImportInput::trial',
        'StepFieldSettingsInput::required',
    ];

    public function testASwitchNobodyTouchedIsNoError(): void
    {
        $strict = [];
        $files = new Finder()->files()->in(Modules::in('src'))->path('/Application\/Admin/')->name('*Input.php');
        foreach ($files as $file) {
            preg_match_all('/public bool \$(\w+)/', (string) file_get_contents($file->getPathname()), $switches);
            foreach ($switches[1] as $switch) {
                $strict[] = $file->getBasename('.php') . '::' . $switch;
            }
        }
        sort($strict);

        self::assertSame(self::ALWAYS_SAID, $strict, 'Make the switch ?bool with null as its default, or say here why it is always sent.');
    }
}

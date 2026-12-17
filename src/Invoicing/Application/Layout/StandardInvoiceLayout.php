<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

use Yiggle\Hive\Invoicing\Application\Layout\Block\BuyerAddressBlock;
use Yiggle\Hive\Invoicing\Application\Layout\Block\DocumentTitleBlock;
use Yiggle\Hive\Invoicing\Application\Layout\Block\InvoiceDetailsBlock;
use Yiggle\Hive\Invoicing\Application\Layout\Block\LinesBlock;
use Yiggle\Hive\Invoicing\Application\Layout\Block\PaymentInstructionsBlock;
use Yiggle\Hive\Invoicing\Application\Layout\Block\SellerBlock;
use Yiggle\Hive\Invoicing\Application\Layout\Block\TaxNoteBlock;
use Yiggle\Hive\Invoicing\Application\Layout\Block\TotalsBlock;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\AccentColor;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockPlacement;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBodyMode;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceFont;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceStyle;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\LocalizedText;

/**
 * The layout that shows the content of a 0.7 invoice: no logo, the 0.7 colour and font, the blocks in 0.7 order.
 *
 * @internal
 */
final class StandardInvoiceLayout
{
    public static function definition(): InvoiceLayoutDefinition
    {
        return InvoiceLayoutDefinition::of(
            InvoiceBodyMode::EveryLine,
            new InvoiceStyle(AccentColor::fromHex('#222222'), InvoiceFont::Sans, LocalizedText::empty()),
            [
                InvoiceZone::HeaderLeft->value => [new InvoiceBlockPlacement(DocumentTitleBlock::KEY)],
                InvoiceZone::HeaderRight->value => [new InvoiceBlockPlacement(SellerBlock::KEY)],
                InvoiceZone::AddressWindow->value => [new InvoiceBlockPlacement(BuyerAddressBlock::KEY)],
                InvoiceZone::Details->value => [new InvoiceBlockPlacement(InvoiceDetailsBlock::KEY)],
                InvoiceZone::Body->value => [new InvoiceBlockPlacement(LinesBlock::KEY)],
                InvoiceZone::Totals->value => [new InvoiceBlockPlacement(TotalsBlock::KEY)],
                InvoiceZone::Notes->value => [new InvoiceBlockPlacement(PaymentInstructionsBlock::KEY), new InvoiceBlockPlacement(TaxNoteBlock::KEY)],
            ],
        );
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\MessageHandler;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLogoSourceInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Message\SaveInvoiceLayoutMessage;
use Yiggle\Hive\Invoicing\Application\Layout\CurrentInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockCatalogInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class SaveInvoiceLayoutMessageHandler
{
    public function __construct(
        private CurrentInvoiceLayout $current,
        private InvoiceBlockCatalogInterface $blocks,
        private InvoiceLogoSourceInterface $logos,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws InvalidInvoiceLayout
     */
    public function __invoke(SaveInvoiceLayoutMessage $message): InvoiceLayoutVersion
    {
        $layout = $this->current->layout();

        return $layout->saveVersion(
            InvoiceLayoutDefinition::fromArray($message->definition),
            $message->logo->applyTo($layout->getCurrentVersion()?->logo(), $this->logos),
            $this->blocks,
            $message->savedBy,
            $this->clock->now(),
        );
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Overdue;

use Psr\Clock\ClockInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Invoicing\Domain\Event\InvoiceOverdueEvent;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Ordering\Application\Shop\SellerCalendar;

/**
 * Each invoice is stored as noticed before its event, so a missed or repeated run never tells it twice or not at all.
 *
 * @internal
 */
final readonly class OverdueNotices
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private SellerCalendar $calendar,
        private EventDispatcherInterface $events,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return int the invoices told
     */
    public function notice(): int
    {
        $today = $this->calendar->today();
        $told = 0;
        foreach ($this->invoices->overdueNotNoticed($today) as $invoice) {
            if (! Invoice::of($invoice)->noticeOverdue($today, $this->clock->now())) {
                continue;
            }
            $this->invoices->save($invoice);
            $this->events->dispatch(new InvoiceOverdueEvent($invoice));
            ++$told;
        }

        return $told;
    }
}

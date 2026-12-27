<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Check;

use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockRegistry;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceLayoutRepositoryInterface;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\DashboardSetupCheckInterface;

/**
 * What invoices need from optional packages, named before a customer misses it.
 *
 * @internal
 */
final readonly class InvoicePackagesCheck implements DashboardSetupCheckInterface
{
    private const string SCHEDULER = 'Invoice reminders';

    private const string BLOCKS = 'Invoice layout';

    /**
     * @param \Closure(): bool|null $schedulerInstalled
     */
    public function __construct(
        private FormInvoiceSettingsRepositoryInterface $settings,
        private InvoiceLayoutRepositoryInterface $layouts,
        private InvoiceBlockRegistry $blocks,
        private TranslatorInterface $translator,
        private ?\Closure $schedulerInstalled = null,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        return [$this->scheduler(), $this->layoutBlocks()];
    }

    private function scheduler(): CheckResult
    {
        if (! $this->settings->anyInvoicesOnPlacement()) {
            return CheckResult::skipped(self::SCHEDULER, 'No form invoices when the order is placed.');
        }
        if (! ($this->schedulerInstalled ?? static fn (): bool => interface_exists(ScheduleProviderInterface::class))()) {
            return CheckResult::error(self::SCHEDULER, 'A form invoices when the order is placed, but symfony/scheduler is not installed, so overdue invoices are never noticed and no reminder goes out. Run composer require symfony/scheduler and consume scheduler_yiggle_hive (see the installation docs, section 6).');
        }

        return CheckResult::ok(self::SCHEDULER, 'symfony/scheduler is installed; keep bin/console messenger:consume scheduler_yiggle_hive running.');
    }

    private function layoutBlocks(): CheckResult
    {
        $definition = $this->layouts->findDefault()?->getCurrentVersion()?->definition() ?? StandardInvoiceLayout::definition();
        $problems = [];
        foreach (array_unique($definition->blockKeys()) as $key) {
            $reason = $this->blocks->get($key)?->unavailableReason();
            if ($reason !== null) {
                $problems[] = \sprintf('"%s": %s', $key, $this->translator->trans($reason, [], 'admin', 'en'));
            }
        }

        return $problems === []
            ? CheckResult::ok(self::BLOCKS, 'Every block of the current layout can be rendered.')
            : CheckResult::warning(self::BLOCKS, 'The current layout has blocks that stay empty: ' . implode(' ', $problems));
    }
}

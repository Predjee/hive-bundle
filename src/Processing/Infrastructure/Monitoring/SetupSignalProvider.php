<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Infrastructure\Monitoring;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Yiggle\Hive\Processing\Application\Monitoring\ProcessingSignalProviderInterface;
use Yiggle\Hive\Processing\Application\Monitoring\Signal;
use Yiggle\Hive\Processing\Application\Monitoring\SignalStatus;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Application\Check\DashboardSetupCheckInterface;

/**
 * What `yiggle:hive:check` finds about mail, invoices and e-invoices, so an editor sees it without the console. The
 * result is kept a few minutes: a check may call an access point, and the dashboard must stay quick.
 *
 * @internal
 */
final readonly class SetupSignalProvider implements ProcessingSignalProviderInterface
{
    public const string SETUP = 'setup';

    private const string CACHE_KEY = 'yiggle_hive.processing.setup_signal';

    private const int CACHE_SECONDS = 300;

    /**
     * @param iterable<DashboardSetupCheckInterface> $checks
     */
    public function __construct(
        #[AutowireIterator(DashboardSetupCheckInterface::DASHBOARD_TAG)]
        private iterable $checks,
        #[Autowire(service: 'cache.app')]
        private CacheInterface $cache,
    ) {
    }

    #[\Override]
    public function signals(\DateTimeImmutable $now): array
    {
        /** @var array{status: string, details: list<string>} $found */
        $found = $this->cache->get(self::CACHE_KEY, function (ItemInterface $item): array {
            $item->expiresAfter(self::CACHE_SECONDS);

            return $this->run();
        });
        $status = SignalStatus::from($found['status']);

        return [new Signal(self::SETUP, $status, \count($found['details']), null, $found['details'])];
    }

    #[\Override]
    public function thresholds(): array
    {
        return [];
    }

    /**
     * @return array{status: string, details: list<string>}
     */
    private function run(): array
    {
        $status = SignalStatus::Ok;
        $details = [];
        foreach ($this->findings() as [$found, $result]) {
            $details[] = $result->label . ': ' . $result->message;
            $status = $found->severity() > $status->severity() ? $found : $status;
        }

        return [
            'status' => $status->value,
            'details' => $details,
        ];
    }

    /**
     * @return list<array{SignalStatus, CheckResult}>
     */
    private function findings(): array
    {
        $findings = [];
        foreach ($this->checks as $check) {
            foreach ($this->resultsOf($check) as $result) {
                $found = self::statusOf($result->status);
                if ($found !== null) {
                    $findings[] = [$found, $result];
                }
            }
        }

        return $findings;
    }

    private static function statusOf(CheckStatus $status): ?SignalStatus
    {
        return match ($status) {
            CheckStatus::Error => SignalStatus::Error,
            CheckStatus::Warning => SignalStatus::Warning,
            CheckStatus::Ok, CheckStatus::Skipped => null,
        };
    }

    /**
     * A check that breaks is a finding of its own, never a broken dashboard.
     *
     * @return list<CheckResult>
     */
    private function resultsOf(DashboardSetupCheckInterface $check): array
    {
        try {
            return $check->check();
        } catch (\Throwable $exception) {
            return [CheckResult::error($check::class, $exception->getMessage())];
        }
    }
}

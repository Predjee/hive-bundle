<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;

/**
 * Everything the installer writes in the site's own files.
 *
 * @internal
 */
final readonly class HostFiles
{
    public function __construct(
        private HostInstaller $installer,
        private HostConfiguration $configuration,
        private HostMessenger $messenger,
        private HostAdminBuild $adminBuild,
        private HostPackages $packages,
    ) {
    }

    /**
     * @phpstan-impure
     *
     * @param \Closure(string): void      $begin before what takes a while, with its label
     * @param \Closure(CheckResult): void $tell  what became of each part
     *
     * @return bool whether everything went well
     */
    public function connect(?InstallPlan $plan, \Closure $begin, \Closure $tell): bool
    {
        $results = [$this->installer->routes(install: true), $this->installer->controllers(install: true), $this->messenger->install(), $this->adminBuild->install()];
        if ($plan !== null) {
            $results[] = $this->configuration->apply($plan->configuration);
        }
        array_walk($results, static fn (CheckResult $result) => $tell($result));
        foreach ($plan->services ?? [] as $service) {
            $begin($service->label());
            $results[] = $added = $this->packages->add($service);
            $tell($added);
        }
        $this->installer->refresh();

        return ! array_any($results, static fn (CheckResult $result): bool => $result->status === CheckStatus::Error);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Yiggle\Hive\Shared\Application\Check\CheckResult;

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
     * @phpstan-impure writes the host's files
     *
     * @return list<CheckResult>
     */
    public function connect(?InstallPlan $plan): array
    {
        $results = [$this->installer->routes(install: true), $this->installer->controllers(install: true), $this->messenger->install(), $this->adminBuild->install()];
        if ($plan !== null) {
            $results[] = $this->configuration->apply($plan->configuration);
            array_push($results, ...array_map($this->packages->add(...), $plan->services));
        }
        $this->installer->refresh();

        return $results;
    }
}

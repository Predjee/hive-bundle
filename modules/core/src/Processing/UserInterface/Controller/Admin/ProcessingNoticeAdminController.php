<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\UserInterface\Controller\Admin;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Processing\Application\Admin\ProcessingAdminKeys;
use Yiggle\Hive\Processing\Application\Monitoring\ProcessingHealth;
use Yiggle\Hive\Processing\Application\Monitoring\ProcessingSnapshots;

/**
 * Two numbers for everybody who works in the admin, as customers without a mail call them, and not who runs the site.
 *
 * @internal
 */
#[AsController]
final readonly class ProcessingNoticeAdminController
{
    public function __construct(
        private ProcessingSnapshots $snapshots,
        private ProcessingHealth $health,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    #[Route(ProcessingAdminKeys::API . '/notice', name: 'hive_processing_notice', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        $snapshot = $this->snapshots->at($this->clock->now());

        return new JsonResponse([
            'waiting' => $this->health->isStopped($snapshot) ? $snapshot->queued : 0,
            'failed' => $snapshot->failed ?? 0,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\UserInterface\Controller\Admin;

use Psr\Clock\ClockInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Processing\Application\Admin\ProcessingAdminKeys;
use Yiggle\Hive\Processing\Application\Monitoring\ProcessingOverviewBuilder;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * @internal Shows no answers or addresses.
 */
#[AsController]
final readonly class ProcessingOverviewAdminController
{
    public function __construct(
        private ProcessingOverviewBuilder $overview,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    #[Route(ProcessingCollection::PATH, name: 'hive_processing_overview', methods: ['GET'])]
    #[RequiresPermission(ProcessingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse($this->overview->build($this->clock->now()));
    }
}

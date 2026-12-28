<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\Routing;

use Symfony\Component\HttpFoundation\Request;

/**
 * @internal
 */
interface SitePlacesInterface
{
    /**
     * @return list<SitePlace>
     */
    public function all(): array;

    public function current(Request $request): ?SitePlace;
}

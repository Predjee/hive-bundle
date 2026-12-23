<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Catalog;

use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivityLogInterface;

final class RecordingCatalogActivityLog implements CatalogActivityLogInterface
{
    /**
     * @var list<CatalogActivity>
     */
    public array $recorded = [];

    #[\Override]
    public function record(CatalogActivity $activity): void
    {
        $this->recorded[] = $activity;
    }

    /**
     * @return list<string> "event resource-key title"
     */
    public function lines(): array
    {
        return array_map(static fn (CatalogActivity $activity): string => $activity->event . ' ' . $activity->resourceKey . ' ' . $activity->title, $this->recorded);
    }
}

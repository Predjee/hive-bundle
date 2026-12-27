<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * @internal
 */
enum CatalogJobStatus: string
{
    case Queued = 'queued';

    case Running = 'running';

    case Done = 'done';
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Admin;

/**
 * This action changes what visitors see at once, so with `catalog.approval` it needs the right to publish.
 *
 * @internal
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
final readonly class ChangesLiveProducts
{
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Activity;

/**
 * Something an editor did to a catalogue item, for Sulu's activity log.
 *
 * @internal
 */
final readonly class CatalogActivity
{
    public const string CREATED = 'created';

    public const string MODIFIED = 'modified';

    public const string REMOVED = 'removed';

    public const string RESTORED = 'restored';

    public function __construct(
        public string $event,
        public string $resourceKey,
        public string $id,
        public string $title,
        public string $securityContext,
    ) {
    }
}

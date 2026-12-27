<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Yiggle\Hive\Notification\Application\Mail\Digest\AdminDigest;

/**
 * @internal
 */
interface AdminDigestMailerInterface
{
    public function send(AdminDigest $digest): void;
}

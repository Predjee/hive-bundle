<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Webhook\Admin;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class WebhookNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function on(string $formUuid, string $webhookId): self
    {
        return new self(\sprintf('Webhook "%s" not found on form "%s".', $webhookId, $formUuid));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Agreement;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class PriceAgreementNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function of(string $id): self
    {
        return new self(\sprintf('No price agreement with id "%s".', $id));
    }
}

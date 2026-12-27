<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Shop\Application\Website\SignedPathsInterface;

/**
 * Where a customer announces and follows the returns of one order. Signed, so it works without an account.
 *
 * @internal
 */
final readonly class ReturnLink
{
    public const string START = 'hive_returns_start';

    public const string ROUTE = 'hive_returns_order';

    public const string LABEL_ROUTE = 'hive_returns_label';

    private const int DAYS = 180;

    public function __construct(
        private SignedPathsInterface $paths,
    ) {
    }

    /**
     * Without scheme and host.
     */
    public function path(string $submissionUuid, string $locale): string
    {
        return $this->paths->path(self::ROUTE, [
            '_locale' => $locale,
            'id' => $submissionUuid,
        ], self::DAYS);
    }

    public function label(CustomerReturn $return, string $locale): string
    {
        return $this->paths->path(self::LABEL_ROUTE, [
            '_locale' => $locale,
            'id' => $return->getId(),
        ], self::DAYS);
    }

    /**
     * @param string $address path and query, as it was asked for
     */
    public function isOurs(string $address): bool
    {
        return $this->paths->isOurs($address);
    }
}

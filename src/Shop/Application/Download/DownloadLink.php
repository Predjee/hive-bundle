<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Download;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Application\Website\SignedPathsInterface;

/**
 * Where a customer downloads what they bought. The account always has a new one.
 *
 * @internal
 */
final readonly class DownloadLink
{
    public const string ROUTE = 'hive_shop_downloads';

    public const string FILE_ROUTE = 'hive_shop_download';

    private const int DAYS = 365;

    public function __construct(
        private SignedPathsInterface $paths,
        private Downloads $downloads,
    ) {
    }

    /**
     * Without scheme and host; null when there is nothing to download.
     */
    public function of(OrderInterface $order, string $locale): ?string
    {
        return $this->downloads->of($order, $locale) === [] ? null : $this->paths->path(self::ROUTE, [
            '_locale' => $locale,
            'id' => $order->getSubmission()->getUuid(),
        ], self::DAYS);
    }

    /**
     * For as long as somebody has the page open.
     */
    public function file(string $submissionUuid, DownloadFile $file, string $locale): string
    {
        return $this->paths->path(self::FILE_ROUTE, [
            '_locale' => $locale,
            'id' => $submissionUuid,
            'file' => (string) $file->id,
        ], 1);
    }

    /**
     * @param string $address path and query, as it was asked for
     */
    public function isOurs(string $address): bool
    {
        return $this->paths->isOurs($address);
    }
}

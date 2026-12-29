<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Application\Download\DownloadLink;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * `hive_downloads_url(submissionUuid, locale)`: where the customer of an order gets their files; null without any, and until it is paid.
 *
 * @internal
 */
final class DownloadExtension extends AbstractExtension
{
    public function __construct(
        private readonly SubmissionRepositoryInterface $submissions,
        private readonly OrderRepositoryInterface $orders,
        private readonly DownloadLink $link,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_downloads_url', $this->url(...)),
        ];
    }

    private function url(string $submissionUuid, string $locale): ?string
    {
        $submission = $this->submissions->findByUuid($submissionUuid);
        $order = $submission === null ? null : $this->orders->findBySubmission($submission);

        return $order === null ? null : $this->link->of($order, $locale);
    }
}

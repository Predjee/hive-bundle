<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Yiggle\Hive\Submission\UserInterface\Flow\FlowPart;
use Yiggle\Hive\Submission\UserInterface\Flow\FlowPartsInterface;

/**
 * The way to the files right after paying, without waiting for the mail.
 *
 * @internal
 */
final readonly class DownloadPart implements FlowPartsInterface
{
    #[\Override]
    public function templates(): array
    {
        return [
            FlowPart::Completed->value => '@YiggleHive/shop/_downloads.html.twig',
        ];
    }
}

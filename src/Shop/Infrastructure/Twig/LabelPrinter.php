<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Twig;

use Twig\Environment;
use Yiggle\Hive\Shop\Application\Shipping\LabelPrinterInterface;
use Yiggle\Hive\Shop\Application\Shipping\PrintedLabels;
use Yiggle\Hive\Shop\Domain\Model\ParcelLabel;
use Yiggle\Hive\Shop\Domain\ShippingLabel;

/**
 * @internal
 */
final readonly class LabelPrinter implements LabelPrinterInterface
{
    public function __construct(
        private Environment $twig,
    ) {
    }

    #[\Override]
    public function print(array $labels): PrintedLabels
    {
        if (\count($labels) === 1 && $labels[0]->getMimeType() === ShippingLabel::PDF) {
            return new PrintedLabels($labels[0]->getContent(), ShippingLabel::PDF);
        }

        return new PrintedLabels($this->twig->render('@YiggleHive/shop/labels.html.twig', [
            'labels' => array_map(static fn (ParcelLabel $label): array => [
                'reference' => $label->getParcel()->getOrder()->getSubmission()->getReference(),
                'submission' => $label->getParcel()->getSubmissionUuid(),
                'picture' => str_starts_with($label->getMimeType(), 'image/') ? 'data:' . $label->getMimeType() . ';base64,' . base64_encode($label->getContent()) : null,
            ], $labels),
        ]), 'text/html');
    }
}

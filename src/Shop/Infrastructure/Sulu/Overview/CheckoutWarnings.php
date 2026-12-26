<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Overview;

use Yiggle\Hive\Form\Application\Admin\Overview\FormOverviewWarningsInterface;
use Yiggle\Hive\Form\Application\Admin\Overview\OverviewWarning;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutQuestions;

/**
 * @internal
 */
final readonly class CheckoutWarnings implements FormOverviewWarningsInterface
{
    private const string PREFIX = 'yiggle_hive.form.overview.warnings.checkout.';

    #[\Override]
    public function warnings(FormInterface $form): array
    {
        if ($form->getKind() !== CheckoutFormKind::KEY) {
            return [];
        }

        return array_map(static fn (string $key): OverviewWarning => new OverviewWarning(self::PREFIX . $key, OverviewWarning::STEPS_TAB), array_keys(array_filter([
            'no_delivery' => ! CheckoutQuestions::asksDelivery($form),
            'no_terms_link' => CheckoutQuestions::hidesTheTerms($form),
        ])));
    }
}

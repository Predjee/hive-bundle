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

        return array_values(array_filter([
            CheckoutQuestions::asksDelivery($form) ? null : new OverviewWarning(self::PREFIX . 'no_delivery', OverviewWarning::STEPS_TAB),
            CheckoutQuestions::hidesTheTerms($form) ? new OverviewWarning(self::PREFIX . 'no_terms_link', OverviewWarning::STEPS_TAB) : null,
            CheckoutQuestions::mailsDocuments($form) ? null : new OverviewWarning(self::PREFIX . 'no_documents', OverviewWarning::EMAILS_TAB),
        ]));
    }
}

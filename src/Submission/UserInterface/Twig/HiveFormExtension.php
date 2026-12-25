<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;

/**
 * `{{ hive_form('<uuid>') }}`, plus `hive_costs_money(form)`, `hive_shows_receipt(form)`, `hive_form_locale(form)` and
 * `hive_form_defaults(form)`, the words its kind has around finishing, or null.
 *
 * @internal
 */
final class HiveFormExtension extends AbstractExtension
{
    public function __construct(
        private readonly FormPaymentProfileInterface $payments,
        private readonly FormLocale $locale,
        private readonly FormKindRegistry $kinds,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_form', [HiveFormRenderer::class, 'render'], [
                'is_safe' => ['html'],
            ]),
            new TwigFunction('hive_costs_money', $this->payments->costsMoney(...)),
            new TwigFunction('hive_shows_receipt', $this->payments->showsReceipt(...)),
            new TwigFunction('hive_form_locale', $this->locale->of(...)),
            new TwigFunction('hive_form_defaults', $this->kinds->defaultsOf(...)),
        ];
    }
}

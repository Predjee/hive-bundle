<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Check;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Application\Publishing\LiveFormsInterface;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;

/**
 * Whether visitors can order what they put in their cart.
 *
 * @internal
 */
final readonly class CheckoutCheck implements SetupCheckInterface
{
    private const string LABEL = 'Shop checkout';

    public function __construct(
        private ShopFormsInterface $forms,
        private ContentLocalesInterface $locales,
        private LiveFormsInterface $live,
        private FormPaymentProfileInterface $payment,
        #[Autowire(param: 'yiggle_hive.currency')]
        private string $currency,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $forms = $this->forms->online(CheckoutFormKind::KEY);
        if ($forms === []) {
            return [CheckResult::warning(self::LABEL, 'No checkout is online, so nobody can order: add one under Sales > Checkout and set its status to Online.')];
        }
        $results = [];
        $perLocale = [];
        foreach ($forms as $id => $form) {
            $locale = $form['locale'] ?? $this->defaultLocale;
            $perLocale[$locale][] = $form['title'];
            $currency = $this->currencyOf($id);
            if ($currency !== $this->currency) {
                $results[] = CheckResult::error(self::LABEL, \sprintf('The checkout "%s" is in %s, but the shop sells in %s: every order is refused. Change the currency on its Payment tab.', $form['title'], $currency, $this->currency));
            }
        }
        foreach (array_filter($perLocale, static fn (array $titles): bool => \count($titles) > 1) as $locale => $titles) {
            $results[] = CheckResult::warning(self::LABEL, \sprintf('More than one checkout is online in "%s"; visitors get the oldest, "%s".', $locale, $titles[0]));
        }

        foreach (array_diff($this->locales->all(), array_keys($perLocale)) as $locale) {
            $results[] = CheckResult::warning(self::LABEL, \sprintf('No checkout is online in "%s"; those visitors get "%s", with its texts in another language. Set the language of each checkout under Settings > General.', $locale, reset($forms)['title']));
        }

        return $results === [] ? [CheckResult::ok(self::LABEL, 'A checkout is online.')] : $results;
    }

    private function currencyOf(string $formId): string
    {
        $form = $this->live->find($formId);

        return $form === null ? $this->currency : $this->payment->currency($form);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Sulu\Layout;

use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceTextLocalesInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\LocalizedText;

/**
 * The default locale and the locale of every webspace: an invoice renders in its form's language.
 *
 * @internal
 */
final readonly class SuluInvoiceTextLocales implements InvoiceTextLocalesInterface
{
    public function __construct(
        private WebspaceManagerInterface $webspaces,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    #[\Override]
    public function locales(): array
    {
        $others = [];
        foreach ($this->webspaces->getAllLocalesByWebspaces() as $localizations) {
            foreach (array_keys($localizations) as $locale) {
                // A text is stored per locale only where the layout accepts the locale's form.
                if (LocalizedText::accepts([
                    (string) $locale => '',
                ])) {
                    $others[(string) $locale] = true;
                }
            }
        }
        unset($others[$this->defaultLocale]);
        ksort($others);

        return [$this->defaultLocale, ...array_map(strval(...), array_keys($others))];
    }
}

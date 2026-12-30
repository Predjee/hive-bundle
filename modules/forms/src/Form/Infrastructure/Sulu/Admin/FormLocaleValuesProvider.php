<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin;

use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Locale\SiteLocalesInterface;

/**
 * "Site default" plus the locale of every webspace.
 *
 * @internal
 */
final readonly class FormLocaleValuesProvider
{
    public const string DEFAULT = 'default';

    public function __construct(
        private WebspaceManagerInterface $webspaces,
        private TranslatorInterface $translator,
        private SiteLocalesInterface $site,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $values = [[
            'name' => self::DEFAULT,
            'title' => $this->translator->trans('yiggle_hive.form.locale_default', [
                '%locale%' => $this->title($this->site->default()),
            ], 'admin'),
        ]];

        $locales = [];
        foreach ($this->webspaces->getAllLocalesByWebspaces() as $localizations) {
            foreach (array_keys($localizations) as $locale) {
                $locales[(string) $locale] = true;
            }
        }
        ksort($locales);

        foreach (array_keys($locales) as $locale) {
            $values[] = [
                'name' => (string) $locale,
                'title' => $this->title((string) $locale),
            ];
        }

        return $values;
    }

    private function title(string $locale): string
    {
        if (! \extension_loaded('intl')) {
            return $locale;
        }

        $name = \Locale::getDisplayName($locale, $this->translator->getLocale());

        return \is_string($name) && $name !== '' && $name !== $locale ? \sprintf('%s (%s)', $name, $locale) : $locale;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Packages;

use Yiggle\Hive\Slice\Slice;
use Yiggle\Hive\Slice\Slices;

/**
 * What somebody reads who lands in the repository of one package: what it is, what comes along, how to get it, and which pages of the
 * documentation are about it. That documentation is in one place, with the code.
 */
final readonly class PackageReadme
{
    private const string REPOSITORY = 'https://github.com/Predjee/';

    /**
     * Pages below `docs`, in the order somebody needs them. Every page of the user guide and of the extension points is in one list.
     */
    public const array PAGES = [
        'core' => [
            'user/installation', 'user/configuration', 'user/styling', 'user/operating', 'user/upgrading',
            'developer/extending/README', 'developer/extending/templates', 'developer/extending/stimulus', 'developer/extending/brand', 'developer/extending/events',
            'developer/extending/processing', 'developer/extending/market-rules', 'developer/extending/switching', 'developer/extending/bulk-operations',
        ],
        'forms' => [
            'user/building-forms', 'user/form-overview', 'user/submissions', 'user/form-permissions', 'user/integrations',
            'developer/extending/field-types', 'developer/extending/form-examples', 'developer/extending/form-kinds', 'developer/extending/option-sources', 'developer/extending/around-a-form',
            'developer/extending/submission-sections', 'developer/extending/mails', 'developer/extending/webhook-and-export-data', 'developer/extending/availability',
            'developer/extending/completion-gates', 'developer/extending/captcha', 'developer/extending/personal-data', 'developer/extending/own-data',
        ],
        'commerce' => [
            'user/payments', 'user/refunds', 'user/invoices', 'user/invoice-layout', 'user/revenue', 'user/tax', 'user/shop-settings',
            'developer/extending/payment-providers', 'developer/extending/payment-references', 'developer/extending/order-line-sources', 'developer/extending/tax', 'developer/extending/tax-regime',
            'developer/extending/e-invoice-channels', 'developer/extending/orders-elsewhere',
        ],
        'catalog' => [
            'user/catalog/setting-up', 'user/catalog/products', 'user/catalog/categories', 'user/catalog/search', 'user/catalog/import-export', 'user/catalog/examples',
            'developer/extending/property-types', 'developer/extending/finder', 'developer/extending/catalog-formats', 'developer/extending/products-from-elsewhere',
        ],
        'shop' => ['user/shop', 'user/selling-rules', 'developer/extending/shipping-services', 'developer/extending/another-shop'],
        'picking' => ['user/picking', 'developer/extending/orders-to-pick'],
        'warehouse' => ['user/warehouse'],
        'crm' => ['user/contacts', 'developer/extending/people-elsewhere'],
        'account' => ['user/account', 'developer/extending/account'],
    ];

    /**
     * The line below the title of a package that is a copy, also of the ones with a README of their own.
     */
    public const string COPY = '> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).';

    public function of(Slice $slice, string $description): string
    {
        $key = $slice::key();
        $parts = ['# yiggle/hive-' . $key, $description, self::COPY, '## Install', $this->install($key), '## What comes along', $this->along($slice)];
        foreach ([
            'For who builds or runs the site' => 'user/',
            'For developers' => 'developer/',
        ] as $title => $folder) {
            $pages = array_filter(self::PAGES[$key], static fn (string $page): bool => str_starts_with($page, $folder));
            if ($pages !== []) {
                array_push($parts, '## ' . $title, $this->pages($pages));
            }
        }

        return implode("\n\n", [...$parts, '## License', 'MIT, see [LICENSE](LICENSE).']) . "\n";
    }

    private function install(string $key): string
    {
        $what = match ($key) {
            'core' => 'It asks what your site will use, gets the other packages for it and connects them.',
            'forms' => 'Forms are on as soon as they are installed.',
            default => \sprintf('It switches the part on, which is `yiggle_hive.%s.enabled: true` in `config/packages/yiggle_hive.yaml`.', $key),
        };

        return \sprintf("```bash\ncomposer require yiggle/hive-%s\nbin/console yiggle:hive:install\n```\n\n%s Then follow the [installation guide](%s).\n\n1.0 is in development on `main`. Until its first release, Composer needs `:1.0.x-dev` behind the name.", $key, $what, $this->link('user/installation'));
    }

    private function along(Slice $slice): string
    {
        $needs = $slice::key() === 'core' ? [] : array_values(array_unique(['core', ...$this->needed($slice)]));
        if ($needs === []) {
            return 'Nothing: every other package of Hive stands on this one. `yiggle/hive-bundle` installs all of them at once.';
        }

        return 'Composer gets ' . implode(', ', array_map(static fn (string $need): string => \sprintf('[`yiggle/hive-%s`](%shive-%1$s)', $need, self::REPOSITORY), $needs))
            . ' with it, and nothing else of Hive. `yiggle/hive-bundle` installs every part at once.';
    }

    /**
     * Also what those need in their turn.
     *
     * @return list<string>
     */
    private function needed(Slice $slice): array
    {
        $needed = [];
        foreach ($slice->needs() as $need) {
            array_push($needed, ...$this->needed(Slices::installed()[$need]), ...[$need]);
        }

        return $needed;
    }

    /**
     * @param array<string> $pages
     */
    private function pages(array $pages): string
    {
        $rows = array_map(function (string $page): string {
            $source = (string) file_get_contents(Packages::ROOT . '/docs/' . $page . '.md');
            preg_match('/^# (.+)$/m', $source, $title);
            preg_match('/^> \*\*What you will know:\*\* (.+(?:\n> .+)*)/m', $source, $about);

            return \sprintf('| [%s](%s) | %s |', $title[1] ?? $page, $this->link($page), ucfirst(str_replace("\n> ", ' ', $about[1] ?? '')));
        }, $pages);

        return "| Page | What you will know |\n|------|--------------------|\n" . implode("\n", $rows);
    }

    private function link(string $page): string
    {
        return self::REPOSITORY . 'hive-bundle/blob/main/docs/' . $page . '.md';
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Url;

use Sulu\Route\Domain\Repository\RouteRepositoryInterface;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\PageAddresses;

/**
 * An address in `yiggle_hive.pages` wins from a page an editor made at the same one, which then shows nowhere.
 *
 * @internal
 */
final readonly class PageAddressCheck implements SetupCheckInterface
{
    private const string LABEL = 'Addresses of the pages';

    public function __construct(
        private PageAddresses $addresses,
        private ?RouteRepositoryInterface $routes = null,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $taken = [];
        $count = 0;
        foreach ($this->addresses->inPlaces() as [$place, $page, $address]) {
            ++$count;
            if ($this->routes?->existBy([
                'webspaceOrNull' => $place->webspace,
                'locale' => $place->locale,
                'slug' => $address,
            ]) === true) {
                $taken[] = CheckResult::warning(self::LABEL, \sprintf('%s (%s, %s) is also the address of a page in Sulu, which nobody sees now. Change one of the two: the page in Sulu, or "%s" in yiggle_hive.pages.', $address, $place->webspace, $place->locale, $page));
            }
        }

        return $taken !== [] ? $taken : [$count === 0
            ? CheckResult::ok(self::LABEL, 'All are under /_hive. Give them addresses of your own with yiggle_hive.pages.')
            : CheckResult::ok(self::LABEL, 'None is used by a page in Sulu.')];
    }
}

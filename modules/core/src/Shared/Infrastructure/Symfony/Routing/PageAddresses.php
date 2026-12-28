<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\Routing;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Where the pages of Hive are, as the project says in `yiggle_hive.pages`: per page, language and webspace.
 *
 * @internal
 */
final class PageAddresses
{
    private const string EVERY_LANGUAGE = '*';

    /**
     * @var array<string, array<string, array<string, list<string>>>>|null
     */
    private ?array $paths = null;

    /**
     * @param array<string, array<string, string>>                $pages    by page and language
     * @param array<string, array<string, array<string, string>>> $webspace by webspace, page and language
     */
    public function __construct(
        #[Autowire(param: 'yiggle_hive.pages')]
        private readonly array $pages,
        #[Autowire(param: 'yiggle_hive.webspace_pages')]
        private readonly array $webspace,
        private readonly SitePlacesInterface $places,
    ) {
    }

    /**
     * @return array<string, array<string, array<string, list<string>>>> full paths without the first slash by page, language and
     *                                                                   webspace; none for a webspace that gives the page no address
     */
    public function all(): array
    {
        return $this->paths ??= $this->build();
    }

    /**
     * @return list<string> the path on that website; none when the page has no address of its own there
     */
    public function at(string $page, string $locale, string $webspace): array
    {
        return $this->all()[$page][$locale][$webspace] ?? [];
    }

    /**
     * What Sulu calls the page, without the part for the language.
     *
     * @return iterable<array{SitePlace, string, string}> the place, the page and its address there
     */
    public function inPlaces(): iterable
    {
        foreach ($this->places->all() as $place) {
            foreach ($this->pagesOf($place->webspace) as $page) {
                $address = $this->address($page, $place);
                if ($address !== null) {
                    yield [$place, $page, $address];
                }
            }
        }
    }

    /**
     * @return array<string, array<string, array<string, list<string>>>>
     */
    private function build(): array
    {
        $paths = [];
        foreach ($this->places->all() as $place) {
            foreach ($this->addressesIn($place) as $page => $address) {
                $paths[$page][$place->locale][$place->webspace] ??= [];
                if ($address !== null) {
                    $paths[$page][$place->locale][$place->webspace][] = $place->path($address);
                }
            }
        }

        return $paths;
    }

    /**
     * @return array<string, string|null> by page
     */
    private function addressesIn(SitePlace $place): array
    {
        $addresses = [];
        foreach ($this->pagesOf(null) as $page) {
            $address = $this->address($page, $place);
            $other = $address === null ? false : array_search($address, $addresses, true);
            if ($other !== false) {
                throw new \InvalidArgumentException(\sprintf('yiggle_hive.pages: "%s" and "%s" are both at "%s".', $other, $page, $address));
            }
            $addresses[$page] = $address;
        }

        return $addresses;
    }

    /**
     * @return list<string>
     */
    private function pagesOf(?string $webspace): array
    {
        $own = $webspace === null ? array_values($this->webspace) : [$this->webspace[$webspace] ?? []];

        return array_values(array_unique(array_merge(array_keys($this->pages), ...array_map(array_keys(...), $own))));
    }

    private function address(string $page, SitePlace $place): ?string
    {
        foreach ([$this->webspace[$place->webspace][$page] ?? [], $this->pages[$page] ?? []] as $addresses) {
            $address = $addresses[$place->locale] ?? $addresses[self::EVERY_LANGUAGE] ?? null;
            if ($address !== null) {
                return $address;
            }
        }

        return null;
    }
}

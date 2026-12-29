<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Url;

use Sulu\Component\Webspace\Analyzer\Attributes\RequestAttributes;
use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Sulu\Component\Webspace\PortalInformation;
use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\SitePlace;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\SitePlacesInterface;

/**
 * The addresses in the webspaces of this environment.
 *
 * @internal
 */
final readonly class WebspacePlaces implements SitePlacesInterface
{
    public function __construct(
        private ?WebspaceManagerInterface $webspaces = null,
    ) {
    }

    #[\Override]
    public function all(): array
    {
        $places = [];
        foreach ($this->webspaces?->getPortalInformations() ?? [] as $portal) {
            $place = self::of($portal);
            if ($place !== null) {
                $places[$place->webspace . ' ' . $place->locale . ' ' . $place->prefix] = $place;
            }
        }

        return array_values($places);
    }

    #[\Override]
    public function current(Request $request): ?SitePlace
    {
        $sulu = $request->attributes->get('_sulu');
        $portal = $sulu instanceof RequestAttributes ? $sulu->getAttribute('portalInformation') : null;

        return $portal instanceof PortalInformation ? self::of($portal) ?? $this->under($portal->getWebspaceKey(), $request->attributes->get('_locale')) : null;
    }

    /**
     * An address under `/_hive` does not start with the language as Sulu writes it, so Sulu only knows the webspace.
     */
    private function under(?string $webspace, mixed $locale): ?SitePlace
    {
        $places = array_filter($this->all(), static fn (SitePlace $place): bool => $place->webspace === $webspace);

        return array_find($places, static fn (SitePlace $place): bool => \is_string($locale) && strcasecmp($place->locale, $locale) === 0) ?? array_first($places);
    }

    /**
     * A redirect, or an address that leaves the language open, is no place for a page.
     */
    private static function of(PortalInformation $portal): ?SitePlace
    {
        $webspace = $portal->getWebspaceKey();
        $locale = $portal->getLocale();

        return $portal->getType() === RequestAnalyzerInterface::MATCH_TYPE_FULL && $webspace !== null && $locale !== null
            ? new SitePlace($webspace, $locale, (string) $portal->getPrefix())
            : null;
    }
}

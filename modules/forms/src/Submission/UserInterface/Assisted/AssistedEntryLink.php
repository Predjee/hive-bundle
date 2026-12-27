<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Assisted;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\UriSigner;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;

/**
 * Takes an editor from the admin to the website, which does not know who is logged in there.
 *
 * @internal
 */
final readonly class AssistedEntryLink
{
    private const int LIFETIME = 300;

    private const string EDITOR = 'by';

    private const string LOCALE = 'in';

    public function __construct(
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private UriSigner $signer,
        private ClockInterface $clock,
        private ?EditorsInterface $editors = null,
    ) {
    }

    /**
     * @param string $path of a page of the website on the host of the admin
     */
    public function to(Request $request, string $path): string
    {
        $url = $request->getSchemeAndHttpHost() . $path . '?' . http_build_query([
            self::EDITOR => $this->editors?->current() ?? 0,
            self::LOCALE => $request->getLocale(),
        ]);

        return $this->signer->sign($url, $this->clock->now()->getTimestamp() + self::LIFETIME);
    }

    /**
     * The editor who followed it; null for an address that is not signed or too old.
     */
    public function editor(Request $request): ?int
    {
        return $this->signer->checkRequest($request) ? $request->query->getInt(self::EDITOR) : null;
    }

    /**
     * The language the editor works in.
     */
    public function locale(Request $request): string
    {
        return $request->query->getString(self::LOCALE);
    }
}

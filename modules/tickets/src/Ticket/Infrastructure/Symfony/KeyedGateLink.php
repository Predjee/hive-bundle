<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Symfony;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;
use Yiggle\Hive\Ticket\Application\Gate\GateLinkInterface;
use Yiggle\Hive\Ticket\Domain\Model\Gate;

/**
 * The key comes after the `#`, which a browser sends to nobody, so it is in no log. It is made from the secret of the site and not
 * stored: who reads the database cannot open a door.
 *
 * @internal
 */
final readonly class KeyedGateLink implements GateLinkInterface
{
    public function __construct(
        private WebsitePathsInterface $paths,
        #[\SensitiveParameter]
        #[Autowire(param: 'kernel.secret')]
        private string $secret,
    ) {
    }

    #[\Override]
    public function of(Gate $gate, string $site, string $locale): string
    {
        return $site . $this->paths->path('hive_door_of', [
            '_locale' => $locale,
            'gate' => $gate->getId(),
        ]) . '#' . $this->key($gate);
    }

    #[\Override]
    public function isKeyOf(Gate $gate, string $key): bool
    {
        return hash_equals($this->key($gate), $key);
    }

    private function key(Gate $gate): string
    {
        return substr(hash_hmac('sha256', 'hive_door ' . $gate->getId() . ' ' . $gate->getRound(), $this->secret), 0, 40);
    }
}

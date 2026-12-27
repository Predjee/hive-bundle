<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Symfony;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;
use Yiggle\Hive\Crm\Application\Consent\WithdrawLinkInterface;
use Yiggle\Hive\Crm\Domain\Model\MailConsent;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;

/**
 * Never expires: somebody may open an old mailing.
 *
 * @internal
 */
final readonly class SignedWithdrawLink implements WithdrawLinkInterface
{
    public function __construct(
        private WebsitePathsInterface $paths,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private UriSigner $uriSigner,
    ) {
    }

    #[\Override]
    public function of(MailConsent $consent): ?string
    {
        return $consent->getSite() === null ? null : $this->uriSigner->sign($consent->getSite() . $this->paths->path('hive_mail_consent', [
            'consent' => $consent->getId(),
            '_locale' => $consent->getLocale(),
        ]));
    }
}

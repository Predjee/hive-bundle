<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Symfony;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;
use Yiggle\Hive\Submission\Application\Security\UrlOrigin;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Application\TicketLinkInterface;

/**
 * Never expires: a season pass is opened all year.
 *
 * @internal
 */
final readonly class SignedTicketLink implements TicketLinkInterface
{
    public function __construct(
        private WebsitePathsInterface $paths,
        private FormLocaleInterface $locale,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private UriSigner $signer,
    ) {
    }

    #[\Override]
    public function of(SubmissionInterface $submission): ?string
    {
        $site = UrlOrigin::of($submission->getReturnUrl());

        return $site === null ? null : $this->signer->sign($site . $this->paths->path('hive_tickets_of', [
            'submission' => $submission->getUuid(),
            '_locale' => $this->locale->of($submission->getForm()),
        ]));
    }
}

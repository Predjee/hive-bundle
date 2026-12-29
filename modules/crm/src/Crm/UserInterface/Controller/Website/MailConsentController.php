<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Crm\Application\Consent\MailConsents;
use Yiggle\Hive\Crm\Domain\Repository\MailConsentRepositoryInterface;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;

/**
 * Opening the link only shows a button, so link scanners in mail clients withdraw nothing. A POST needs no more than the signed link,
 * as mail clients send it themselves for their own unsubscribe button (RFC 8058).
 *
 * @internal
 */
final class MailConsentController extends AbstractController
{
    public function __construct(
        private readonly MailConsentRepositoryInterface $stored,
        private readonly MailConsents $consents,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private readonly UriSigner $uriSigner,
    ) {
    }

    #[Route('/_hive/{_locale}/mail-consent/{consent}', name: 'hive_mail_consent', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET', 'POST'])]
    // In mails that were sent before.
    #[Route('/_hive/mail-consent/{consent}', name: 'hive_mail_consent_before', methods: ['GET', 'POST'])]
    public function __invoke(Request $request, string $consent): Response
    {
        $found = $this->uriSigner->checkRequest($request) ? $this->stored->find($consent) : null;
        if ($found === null) {
            throw $this->createNotFoundException();
        }
        if ($request->isMethod('POST')) {
            $this->consents->withdrawOf($found->getContactId());
        }
        $response = $this->render('@YiggleHive/crm/mail_consent.html.twig', [
            'withdrawn' => $this->consents->lastOf($found->getContactId())?->getWithdrawnAt() !== null,
            'words' => $found->getWords(),
            'language' => $found->getLocale(),
            'action' => $request->getUri(),
        ]);
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response->setPrivate();
    }
}

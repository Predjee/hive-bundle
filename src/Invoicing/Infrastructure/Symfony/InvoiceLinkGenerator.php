<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Symfony;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceLinkGeneratorInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;
use Yiggle\Hive\Submission\Application\Security\UrlOrigin;

/**
 * The signature covers the invoice and its order, so a link opens that one document only. Mails are sent from a worker
 * without a request, so the host comes from the page the form was filled in on.
 *
 * @internal
 */
final readonly class InvoiceLinkGenerator implements InvoiceLinkGeneratorInterface
{
    public const string VALIDITY = 'P30D';

    public function __construct(
        private WebsitePathsInterface $paths,
        private FormLocaleInterface $locale,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private UriSigner $uriSigner,
    ) {
    }

    #[\Override]
    public function generate(InvoiceInterface $invoice): ?string
    {
        $order = $invoice->getOrder();
        $origin = $order === null ? null : UrlOrigin::of($order->getSubmission()->getReturnUrl());
        if ($order === null || $origin === null) {
            return null;
        }

        $path = $this->paths->path('hive_invoice', [
            'invoice' => $invoice->getId(),
            'order' => $order->getId(),
            '_locale' => $this->locale->of($order->getSubmission()->getForm()),
        ]);

        return $this->uriSigner->sign($origin . $path, new \DateInterval(self::VALIDITY));
    }
}

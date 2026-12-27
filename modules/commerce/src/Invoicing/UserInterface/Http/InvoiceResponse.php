<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\UserInterface\Http;

use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Invoicing\Application\Invoice\RenderedInvoice;

/**
 * Never cached or indexed. An HTML invoice runs no script and loads nothing from outside the document: it may only use
 * the template's inline stylesheet and the logo, QR code and fonts embedded as data: URIs.
 *
 * @internal
 */
final class InvoiceResponse
{
    public static function inline(RenderedInvoice $invoice): Response
    {
        return self::response($invoice, HeaderUtils::DISPOSITION_INLINE);
    }

    public static function attachment(RenderedInvoice $invoice): Response
    {
        return self::response($invoice, HeaderUtils::DISPOSITION_ATTACHMENT);
    }

    /**
     * For the admin's invoice view, which shows it in a frame of its own page; nothing else may frame it.
     */
    public static function framedBySelf(RenderedInvoice $invoice): Response
    {
        return self::response($invoice, HeaderUtils::DISPOSITION_INLINE, "'self'");
    }

    private static function response(RenderedInvoice $invoice, string $disposition, string $frameAncestors = "'none'"): Response
    {
        $response = new Response($invoice->content, Response::HTTP_OK, [
            'Content-Type' => $invoice->mimeType . ($invoice->mimeType === 'text/html' ? '; charset=UTF-8' : ''),
            'Content-Disposition' => HeaderUtils::makeDisposition($disposition, $invoice->filename),
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:; font-src data:; base-uri 'none'; form-action 'none'; frame-ancestors " . $frameAncestors,
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Referrer-Policy' => 'no-referrer',
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\UserInterface\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\NoInvoiceToPreview;

/**
 * The layout editor shows the message as it shows any refused request.
 *
 * @internal
 */
final class NoInvoiceToPreviewResponse
{
    public static function in(TranslatorInterface $translator, string $locale): JsonResponse
    {
        return new JsonResponse([
            'message' => $translator->trans(NoInvoiceToPreview::MESSAGE, [], 'admin', $locale),
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}

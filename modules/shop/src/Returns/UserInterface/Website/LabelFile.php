<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Website;

use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Returns\Domain\Model\ReturnLabel;

/**
 * @internal
 */
final class LabelFile
{
    private function __construct()
    {
    }

    public static function of(ReturnLabel $label): Response
    {
        return new Response($label->getContent(), headers: [
            'Content-Type' => $label->getMimeType(),
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}

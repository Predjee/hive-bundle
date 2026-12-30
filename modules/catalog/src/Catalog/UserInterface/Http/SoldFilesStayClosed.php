<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Catalog\Application\Product\ProductFilesInterface;

/**
 * Sulu offers every file of the media library, and pictures of it, to who knows the address. One that is sold is not free: administrators open it
 * in the admin, customers with the link of their order.
 *
 * @internal
 */
final readonly class SoldFilesStayClosed
{
    private const string PUBLIC_DOWNLOAD = 'sulu_media.website.media.download';

    private const string PUBLIC_PICTURE = 'sulu_media.website.image.proxy';

    /**
     * An address ends with the format, a directory and the file. The small formats of Sulu itself are left out: the admin gets them from the website.
     */
    private const string PICTURE_OF_THE_SITE = '~/(?!sulu-)[^/]+/[^/]+/(\d+)-[^/]*$~';

    public function __construct(
        private ProductFilesInterface $files,
    ) {
    }

    #[AsEventListener]
    public function close(ControllerEvent $event): void
    {
        $file = self::askedFile($event->getRequest());
        if ($file !== null && $this->files->isSold($file)) {
            throw new NotFoundHttpException('This file is sold: only who paid for it can download it.');
        }
    }

    private static function askedFile(Request $request): ?int
    {
        return match ($request->attributes->get('_route')) {
            self::PUBLIC_DOWNLOAD => $request->attributes->getInt('id'),
            self::PUBLIC_PICTURE => preg_match(self::PICTURE_OF_THE_SITE, $request->getPathInfo(), $found) === 1 ? (int) $found[1] : null,
            default => null,
        };
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Catalog\Application\Product\ProductFilesInterface;

/**
 * Sulu offers every file of the media library to who knows its address. One that is sold is not free: administrators open it in the admin, customers
 * with the link of their order.
 *
 * @internal
 */
final readonly class SoldFilesStayClosed
{
    private const string PUBLIC_DOWNLOAD = 'sulu_media.website.media.download';

    public function __construct(
        private ProductFilesInterface $files,
    ) {
    }

    #[AsEventListener]
    public function close(ControllerEvent $event): void
    {
        $attributes = $event->getRequest()->attributes;
        if ($attributes->get('_route') === self::PUBLIC_DOWNLOAD && $this->files->isSold($attributes->getInt('id'))) {
            throw new NotFoundHttpException('This file is sold: only who paid for it can download it.');
        }
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Sulu\Layout;

use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Sulu\Bundle\MediaBundle\Media\Storage\StorageInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLogoSourceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutViolation;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;

/**
 * @internal
 */
final readonly class SuluInvoiceLogoSource implements InvoiceLogoSourceInterface
{
    public function __construct(
        private MediaManagerInterface $media,
        private StorageInterface $storage,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    #[\Override]
    public function fromMedia(int $mediaId): InvoiceLogo
    {
        try {
            $fileVersion = $this->media->getById($mediaId, $this->defaultLocale)->getFileVersion();
            // The size is known before reading, so an oversized file is never loaded into memory.
            if ($fileVersion->getSize() > InvoiceLogo::MAX_BYTES) {
                throw InvalidInvoiceLayout::at('style.logo', InvoiceLayoutViolation::LOGO);
            }
            $stream = $this->storage->load($fileVersion->getStorageOptions());
            $bytes = stream_get_contents($stream, InvoiceLogo::MAX_BYTES + 1);
            fclose($stream);
        } catch (InvalidInvoiceLayout $invalid) {
            throw $invalid;
        } catch (\Throwable) {
            throw InvalidInvoiceLayout::at('style.logo', InvoiceLayoutViolation::LOGO);
        }

        return InvoiceLogo::fromBytes(\is_string($bytes) ? $bytes : '');
    }
}

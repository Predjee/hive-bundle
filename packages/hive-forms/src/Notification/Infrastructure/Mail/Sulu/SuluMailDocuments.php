<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Sulu;

use Psr\Log\LoggerInterface;
use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Sulu\Bundle\MediaBundle\Media\Storage\StorageInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailFile;
use Yiggle\Hive\Notification\Application\Mail\Port\MailDocumentsInterface;

/**
 * @internal
 */
final readonly class SuluMailDocuments implements MailDocumentsInterface
{
    public function __construct(
        private MediaManagerInterface $media,
        private StorageInterface $storage,
        private LoggerInterface $logger,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    #[\Override]
    public function files(array $mediaIds, ?string $locale): array
    {
        $files = [];
        foreach ($mediaIds as $id) {
            try {
                $files[] = $this->file($id, $locale ?? $this->defaultLocale);
            } catch (\Throwable $exception) {
                // The mail matters more than its file, and the operator reads which one to choose again.
                $this->logger->error('A file to send with a mail could not be read.', [
                    'media' => $id,
                    'exception' => $exception,
                ]);
            }
        }

        return $files;
    }

    private function file(int $id, string $locale): MailFile
    {
        $version = $this->media->getById($id, $locale)->getFileVersion();
        $stream = $this->storage->load($version->getStorageOptions());
        $content = stream_get_contents($stream);
        fclose($stream);

        return new MailFile($content === false ? throw new \RuntimeException('The file cannot be read.') : $content, $version->getName(), $version->getMimeType() ?? 'application/octet-stream');
    }
}

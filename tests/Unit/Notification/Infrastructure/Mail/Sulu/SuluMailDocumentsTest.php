<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Infrastructure\Mail\Sulu;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Sulu\Bundle\MediaBundle\Api\Media;
use Sulu\Bundle\MediaBundle\Entity\FileVersion;
use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Sulu\Bundle\MediaBundle\Media\Storage\StorageInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailFile;
use Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\SuluMailDocuments;

final class SuluMailDocumentsTest extends TestCase
{
    public function testAFileThatIsGoneIsLoggedAndTheOthersGoAlong(): void
    {
        $version = new FileVersion();
        $version->setName('terms.pdf');
        $version->setMimeType('application/pdf');
        $terms = self::createStub(Media::class);
        $terms->method('getFileVersion')->willReturn($version);
        $media = self::createStub(MediaManagerInterface::class);
        $media->method('getById')->willReturnCallback(static fn (int $id): Media => $id === 7 ? $terms : throw new \RuntimeException('Gone.'));
        $storage = self::createStub(StorageInterface::class);
        $storage->method('load')->willReturnCallback(static function () {
            $stream = fopen('php://memory', 'r+');
            self::assertIsResource($stream);
            fwrite($stream, '%PDF');
            rewind($stream);

            return $stream;
        });
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error');

        self::assertEquals([new MailFile('%PDF', 'terms.pdf', 'application/pdf')], new SuluMailDocuments($media, $storage, $logger, 'en')->files([7, 9], null));
    }
}

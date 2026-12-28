<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Upload\Infrastructure\Flysystem;

use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Upload\Application\Storage\UploadFinalizer;
use Yiggle\Hive\Upload\Domain\Model\FileReference;
use Yiggle\Hive\Upload\Infrastructure\Flysystem\FlysystemFileStorage;

final class FlysystemFileStorageTest extends TestCase
{
    private string $root;

    private FlysystemFileStorage $storage;

    #[\Override]
    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/hive_bundle/storage_' . bin2hex(random_bytes(4));
        $this->storage = new FlysystemFileStorage(new Filesystem(new LocalFilesystemAdapter($this->root)));
    }

    public function testTemporaryFilesAreCopiedToTheSubmission(): void
    {
        $file = $this->store('hello');

        $this->storage->copyToSubmission($file->id, 'sub-1');
        $this->storage->copyToSubmission($file->id, 'sub-1');
        self::assertTrue($this->storage->hasTemporary($file->id), 'It can be done again.');
        $stream = $this->storage->readStream('sub-1', $file->id);
        self::assertIsResource($stream);
        self::assertSame('hello', stream_get_contents($stream));
        self::assertNull($this->storage->readStream('sub-2', $file->id));

        $this->storage->deleteTemporary($file->id);
        self::assertFalse($this->storage->hasTemporary($file->id));
    }

    public function testOnlyOldTemporaryFilesArePurged(): void
    {
        $old = $this->store('old');
        $new = $this->store('new');
        touch($this->root . '/tmp/' . $old->id, time() - 3 * 86400);

        self::assertSame(1, $this->storage->purgeTemporary(new \DateTimeImmutable('-24 hours')));
        self::assertFalse($this->storage->hasTemporary($old->id));
        self::assertTrue($this->storage->hasTemporary($new->id));
    }

    public function testPathsCannotBeInjected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->storage->readStream('../other', str_repeat('a', 32));
    }

    public function testAFileThatIsNotThereAnyMoreIsNoticed(): void
    {
        $form = new Form('form');
        $step = new Step('step');
        $form->formSteps()->add($step);
        $field = new Field('doc-field');
        $field->rename('doc');
        $field->changeType('file_upload');
        $step->addStepField(new StepField($step, $field));
        $kept = $this->store('kept');
        $gone = FileReference::create('gone.pdf', 1, 'application/pdf');

        $uploads = new UploadFinalizer($this->storage);

        self::assertFalse($uploads->isOneGone($form, [
            'step' => [
                'doc' => [$kept->toArray()],
            ],
        ]));
        self::assertTrue($uploads->isOneGone($form, [
            'step' => [
                'doc' => [$kept->toArray(), $gone->toArray()],
            ],
        ]));
    }

    private function store(string $content): FileReference
    {
        $file = FileReference::create('a.txt', \strlen($content), 'text/plain');
        $source = tempnam(sys_get_temp_dir(), 'fw');
        self::assertIsString($source);
        file_put_contents($source, $content);
        $this->storage->storeTemporary($file->id, $source);

        return $file;
    }
}

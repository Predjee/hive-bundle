<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\MessageHandler;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Catalog\Application\Bulk\BulkInput;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperations;
use Yiggle\Hive\Catalog\Application\Bulk\BulkRefusal;
use Yiggle\Hive\Catalog\Application\Bulk\Message\RunCatalogJob;
use Yiggle\Hive\Catalog\Application\Bulk\ProductEditor;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJobStatus;
use Yiggle\Hive\Catalog\Domain\Repository\CatalogJobRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * One batch at a time, so a job never runs twice at once and a failed batch is retried on its own; every operation
 * gives the same result when applied again.
 *
 * @internal
 */
#[AsMessageHandler]
final readonly class RunCatalogJobHandler
{
    public const int BATCH = 50;

    public function __construct(
        private CatalogJobRepositoryInterface $jobs,
        private ProductRepositoryInterface $products,
        private BulkOperations $operations,
        private BulkTools $tools,
        private MessageBusInterface $bus,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(RunCatalogJob $message): void
    {
        $job = $this->jobs->get($message->jobId);
        if ($job === null || $job->getStatus() === CatalogJobStatus::Done) {
            return;
        }
        $batch = $job->nextBatch(self::BATCH);
        foreach ($batch as $productId) {
            $this->change($job, $productId);
        }
        $job->advance(\count($batch), $this->clock->now());
        $done = $job->getStatus() === CatalogJobStatus::Done;
        $this->products->saveAndForget();
        if (! $done) {
            $this->bus->dispatch(new RunCatalogJob($message->jobId));
        }
    }

    private function change(CatalogJob $job, string $productId): void
    {
        $product = $this->products->get($productId);
        if ($product === null) {
            $job->record($productId, 'yiggle_hive.catalog.bulk.error.gone');

            return;
        }
        $input = $job->getInput();
        $values = \is_array($input['values'] ?? null) ? $input['values'] : [];
        unset($input['values']);
        try {
            $this->operations->get($job->getKind())->apply(new ProductEditor($product, $job->getLocale(), $this->tools->values, $this->tools->placements), new BulkInput($input, $values));
            $this->tools->completeness->refresh($product);
            $job->record($productId, null);
        } catch (BulkRefusal $refusal) {
            $job->record($productId, $refusal->translationKey, $refusal->parameters);
        }
    }
}

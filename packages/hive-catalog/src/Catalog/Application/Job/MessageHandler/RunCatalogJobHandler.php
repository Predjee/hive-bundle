<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Job\MessageHandler;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Catalog\Application\Job\CatalogJobWorkerInterface;
use Yiggle\Hive\Catalog\Application\Job\ItemRefused;
use Yiggle\Hive\Catalog\Application\Job\Message\RunCatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJobItem;
use Yiggle\Hive\Catalog\Domain\Repository\CatalogJobRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Each item is saved on its own, so a refused item leaves no half change and the items before it stay; a batch
 * per message keeps one run short, and a retried message picks up after the last saved item.
 *
 * @internal
 */
#[AsMessageHandler]
final readonly class RunCatalogJobHandler
{
    public const int BATCH = 50;

    /**
     * @param ServiceLocator<CatalogJobWorkerInterface> $workers
     */
    public function __construct(
        private CatalogJobRepositoryInterface $jobs,
        private ProductRepositoryInterface $products,
        #[AutowireLocator(CatalogJobWorkerInterface::class, defaultIndexMethod: 'kind')]
        private ServiceLocator $workers,
        private MessageBusInterface $bus,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(RunCatalogJob $message): void
    {
        $job = $this->jobs->get($message->jobId);
        if ($job === null || $job->isDone()) {
            return;
        }
        $worker = $this->workers->get($job->getKind());
        $positions = array_map(static fn (CatalogJobItem $item): int => $item->getPosition(), $this->jobs->nextItems($job, self::BATCH));
        if ($positions === []) {
            return;
        }
        foreach ($positions as $position) {
            $this->turn($worker, $message->jobId, $position);
        }
        if ($this->jobs->get($message->jobId)?->isDone() === false) {
            $this->bus->dispatch(new RunCatalogJob($message->jobId));
        }
    }

    private function turn(CatalogJobWorkerInterface $worker, string $jobId, int $position): void
    {
        [$job, $item] = $this->load($jobId, $position);
        $refusal = null;
        try {
            $worker->work($job, $item);
        } catch (ItemRefused $refused) {
            $refusal = $refused;
        }
        if ($refusal !== null || $job->isTrial()) {
            $this->products->forget();
            [$job, $item] = $this->load($jobId, $position);
        }
        $job->record($item, $refusal?->reason, $refusal->parameters ?? [], $this->clock->now());
        $this->products->saveAndForget();
    }

    /**
     * @return array{\Yiggle\Hive\Catalog\Domain\Model\CatalogJob, CatalogJobItem}
     */
    private function load(string $jobId, int $position): array
    {
        $job = $this->jobs->get($jobId) ?? throw new \LogicException(\sprintf('Job "%s" is gone.', $jobId));

        return [$job, $this->jobs->item($job, $position) ?? throw new \LogicException(\sprintf('Job "%s" has no item %d.', $jobId, $position))];
    }
}

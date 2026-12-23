<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Product\CompletenessRecorder;
use Yiggle\Hive\Catalog\Application\Product\Message\RefreshCompleteness;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Runs where the host routes it; a type with many products is best counted by the worker.
 *
 * @internal
 */
#[AsMessageHandler]
final readonly class RefreshCompletenessHandler
{
    private const int BATCH = 50;

    public function __construct(
        private ProductRepositoryInterface $products,
        private CompletenessRecorder $completeness,
    ) {
    }

    public function __invoke(RefreshCompleteness $message): void
    {
        foreach (array_chunk($this->products->idsOfType($message->productTypeId), self::BATCH) as $batch) {
            foreach ($batch as $id) {
                $product = $this->products->get($id);
                if ($product instanceof Product) {
                    $this->completeness->refresh($product);
                }
            }
            $this->products->saveAndForget();
        }
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OrderLine;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\Contracts\Service\ServiceProviderInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * A source that fails, returns something other than {@see SourceLine}s or a line in another currency adds nothing, so a
 * misbehaving cart cannot reach an order.
 *
 * @internal
 */
final class OrderLineSourceRegistry implements OrderLinesInterface, ResetInterface
{
    public const string KINDS_PARAMETER = 'yiggle_hive.order_line_source_kinds';

    /**
     * @var array<string, array<string, list<SourceLine>>>
     */
    private array $lines = [];

    /**
     * @param ServiceProviderInterface<OrderLineSourceInterface> $sources
     * @param array<string, string> $kinds form kind by source key
     */
    public function __construct(
        #[AutowireLocator(AsOrderLineSource::TAG, indexAttribute: 'key')]
        private readonly ServiceProviderInterface $sources = new ServiceLocator([]),
        #[Autowire(param: self::KINDS_PARAMETER)]
        private readonly array $kinds = [],
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {
    }

    public function servesKind(string $kind): bool
    {
        return array_any($this->kinds, fn (string $sourceKind, $key): bool => $sourceKind === $kind && $this->sources->has($key));
    }

    /**
     * @return list<TaxCategory> what the sources of the kind sell; empty for a kind without a source
     */
    public function taxCategoriesOf(string $kind): array
    {
        $categories = [];
        foreach (array_keys($this->kinds, $kind, true) as $key) {
            $source = $this->sources->has($key) ? $this->sources->get($key) : null;
            array_push($categories, ...match (true) {
                $source === null => [],
                $source instanceof TaxedOrderLinesInterface => $source->taxCategories(),
                default => [TaxCategory::Standard],
            });
        }

        return $categories;
    }

    #[\Override]
    public function linesFor(FormInterface $form, string $currency, ?array $answers = null): array
    {
        $key = $form->getUuid() . '|' . $currency;
        $lines = [];
        foreach ($this->kinds as $source => $kind) {
            if ($kind !== $form->getKind() || ! $this->sources->has($source)) {
                continue;
            }
            $follows = $answers !== null && $this->sources->get($source) instanceof AnsweredOrderLinesInterface;
            $lines[$source] = $follows ? $this->linesOf($source, $form, $currency, $answers) : $this->lines[$key][$source] ??= $this->linesOf($source, $form, $currency);
        }

        return array_filter($lines);
    }

    #[\Override]
    public function reset(): void
    {
        $this->lines = [];
    }

    /**
     * @param array<string, mixed>|null $answers
     *
     * @return list<SourceLine>
     */
    private function linesOf(string $key, FormInterface $form, string $currency, ?array $answers = null): array
    {
        try {
            $source = $this->sources->get($key);
            $lines = $answers !== null && $source instanceof AnsweredOrderLinesInterface ? $source->linesWith($form, $answers) : $source->lines($form);
        } catch (\Throwable $exception) {
            $this->logger->error('Order line source "{source}" failed; it adds no lines to the order.', [
                'source' => $key,
                'exception' => $exception,
            ]);

            return [];
        }

        foreach ($lines as $line) {
            // A source is host code and PHP does not check list contents.
            if (! $line instanceof SourceLine || ($line->currency !== null && $line->currency !== $currency)) {
                $this->logger->error('Order line source "{source}" returned a line that is not a SourceLine or in another currency than {currency}; it adds no lines to the order.', [
                    'source' => $key,
                    'currency' => $currency,
                ]);

                return [];
            }
        }

        return array_values($lines);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application;

use Yiggle\Hive\Form\Application\OptionSource\OptionSourcesInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\OrderLineSourceRegistry;
use Yiggle\Hive\Ordering\Application\OrderLine\SourceLine;

/**
 * What a form sells from outside its own settings, always read for the answers that are being priced.
 *
 * @internal
 */
final readonly class SaleSources
{
    public function __construct(
        private OrderLineSourceRegistry $lines = new OrderLineSourceRegistry(),
        private ?OptionSourcesInterface $options = null,
    ) {
    }

    /**
     * @param array<string, mixed> $answers per step uuid
     *
     * @return array<string, list<SourceLine>>
     */
    public function linesFor(FormInterface $form, string $currency, array $answers): array
    {
        return $this->lines->linesFor($form, $currency, $answers);
    }

    /**
     * @param array<string, mixed> $answers per step uuid
     * @param \Closure(): void     $read
     */
    public function answering(array $answers, \Closure $read): void
    {
        $this->options === null ? $read() : $this->options->answering($answers, $read);
    }
}

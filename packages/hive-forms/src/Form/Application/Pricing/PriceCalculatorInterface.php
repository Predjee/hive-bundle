<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Pricing;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Shared\Domain\Types;

/**
 * @phpstan-import-type SubmittedData from Types
 * @phpstan-import-type Config from Types
 *
 * @api
 * @use-only
 */
interface PriceCalculatorInterface
{
    /**
     * @param SubmittedData $submittedData
     */
    public function getReceipt(FormInterface $form, array $submittedData): ReceiptInterface;

    public function pricesFieldType(string $fieldType): bool;

    /**
     * Whether an answer can cost anything: a choice without a single price is an ordinary question.
     *
     * @param Config $config
     */
    public function canCost(string $fieldType, array $config): bool;
}

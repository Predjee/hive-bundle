<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;

/**
 * Only the bundle implements this interface, so a minor release may add methods.
 *
 * @api
 * @use-only
 */
interface OrderLineInterface
{
    public function getId(): ?int;

    public function getOrder(): OrderInterface;

    public function getPosition(): int;

    public function getKind(): OrderLineKind;

    public function getLabel(): string;

    public function getDescription(): ?string;

    public function getGroupKey(): ?string;

    public function getGroupTitle(): ?string;

    public function getItemTitle(): ?string;

    /**
     * Which row of a group that repeats, such as 2 for the second walker; null for what belongs to no row.
     */
    public function getRow(): ?int;

    /**
     * What was sold, as it was numbered when the order was placed; null for what has no article number.
     */
    public function getArticleNumber(): ?string;

    /**
     * What the customer wants on it, such as a name to engrave, one text on each line; the description says it too.
     */
    public function getCustomerText(): ?string;

    /**
     * What is in it when it is a set, one part on each line; the description says it too.
     */
    public function getContents(): ?string;

    public function getQuantity(): int;

    /**
     * As the editor entered it; see isUnitPriceIncludingTax().
     */
    public function getUnitPriceMinor(): int;

    public function isUnitPriceIncludingTax(): bool;

    /**
     * As a positive amount. The discount itself is on the discount lines; this share tells how it spreads over the
     * items.
     */
    public function getDiscountShareMinor(): int;

    public function getNetMinor(): int;

    public function getTaxMinor(): int;

    public function getGrossMinor(): int;

    public function getGross(): Money;

    /**
     * Null when the price had no tax category.
     */
    public function getTaxDecision(): ?TaxDecision;

    /**
     * Null for the form's fixed amount and for discounts.
     */
    public function getSourceField(): ?string;

    /**
     * `group.field` inside a repeatable group; null for a field on a step.
     */
    public function getSourceKey(): ?string;

    /**
     * The chosen option's value, or the discount code on a discount line.
     */
    public function getSourceOption(): ?string;

    /**
     * Reserves one unit per quantity through the host's availability.
     */
    public function getItemReference(): ?string;
}

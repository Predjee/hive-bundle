<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application\OrderSummary;

/**
 * @api
 */
final readonly class OrderSummaryNotice
{
    /**
     * @param string|null           $subject    `%item%` in the text of its kind
     * @param array<string, string> $parameters more of them
     */
    public function __construct(
        public OrderSummaryNoticeKind $kind,
        public ?string $subject = null,
        public array $parameters = [],
    ) {
    }

    /**
     * Text of your own, already in the form's language.
     */
    public static function message(string $text): self
    {
        return new self(OrderSummaryNoticeKind::Message, $text);
    }
}

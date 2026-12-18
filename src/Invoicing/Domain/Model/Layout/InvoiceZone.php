<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * A fixed area of the A4 page. The value is stored in layout versions, so it never changes.
 *
 * @api
 */
enum InvoiceZone: string
{
    case HeaderLeft = 'header_left';
    case HeaderRight = 'header_right';
    case AddressWindow = 'address_window';
    case Details = 'details';
    case Body = 'body';
    case Totals = 'totals';
    case Notes = 'notes';
    case Footer = 'footer';

    /**
     * The millimetres the zone has on the page; null for a zone that flows with the content.
     */
    public function heightInMillimetres(): ?int
    {
        return match ($this) {
            self::HeaderLeft, self::HeaderRight => 25,
            self::AddressWindow, self::Details => 45,
            self::Footer => 30,
            self::Body, self::Totals, self::Notes => null,
        };
    }

    /**
     * Translation key, domain `admin`.
     */
    public function label(): string
    {
        return match ($this) {
            self::HeaderLeft => 'yiggle_hive.commerce.invoice_layout.zone.header_left',
            self::HeaderRight => 'yiggle_hive.commerce.invoice_layout.zone.header_right',
            self::AddressWindow => 'yiggle_hive.commerce.invoice_layout.zone.address_window',
            self::Details => 'yiggle_hive.commerce.invoice_layout.zone.details',
            self::Body => 'yiggle_hive.commerce.invoice_layout.zone.body',
            self::Totals => 'yiggle_hive.commerce.invoice_layout.zone.totals',
            self::Notes => 'yiggle_hive.commerce.invoice_layout.zone.notes',
            self::Footer => 'yiggle_hive.commerce.invoice_layout.zone.footer',
        };
    }
}

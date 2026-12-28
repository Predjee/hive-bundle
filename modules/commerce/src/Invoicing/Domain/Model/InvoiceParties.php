<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;

/**
 * Seller and customer as they were when the document was issued.
 *
 * @phpstan-import-type Seller from InvoiceInterface
 * @phpstan-import-type Customer from InvoiceInterface
 * @internal
 */
#[ORM\Embeddable]
final readonly class InvoiceParties
{
    /**
     * @param Seller   $seller
     * @param Customer $customer
     */
    private function __construct(
        #[ORM\Column(name: 'seller', type: 'json')]
        public array $seller,
        #[ORM\Column(name: 'customer', type: 'json')]
        public array $customer,
    ) {
    }

    public static function ofOrder(Order $order, ShopSettings $shop): self
    {
        return new self(InvoiceParty::seller($shop), InvoiceParty::customer($order, $shop));
    }

    /**
     * A credit note names the customer of the invoice it corrects.
     */
    public function soldBy(ShopSettings $shop): self
    {
        return new self(InvoiceParty::seller($shop), $this->customer);
    }

    public function correctedTo(InvoiceAddressee $addressee): self
    {
        return new self($this->seller, $addressee->on($this->customer));
    }
}

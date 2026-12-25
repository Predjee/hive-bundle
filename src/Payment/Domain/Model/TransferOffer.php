<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * Who may pay by bank transfer afterwards on a form that is paid online, and up to which amount.
 *
 * @api
 */
#[ORM\Embeddable]
final readonly class TransferOffer
{
    /**
     * @param bool     $toBusinesses with a company name and a tax number
     * @param bool     $toEveryone   also to who has neither, once businesses may
     * @param int|null $upToMinor    the largest order it is offered for, with tax; null for any
     */
    public function __construct(
        #[ORM\Column(name: 'business_transfer_allowed', type: 'boolean', options: [
            'default' => false,
        ])]
        public bool $toBusinesses = false,
        #[ORM\Column(name: 'consumer_transfer_allowed', type: 'boolean', options: [
            'default' => false,
        ])]
        public bool $toEveryone = false,
        #[ORM\Column(name: 'transfer_up_to_minor', type: 'integer', nullable: true)]
        public ?int $upToMinor = null,
    ) {
        if ($upToMinor !== null && $upToMinor <= 0) {
            throw new \InvalidArgumentException('The largest order to pay afterwards is more than zero.');
        }
    }
}

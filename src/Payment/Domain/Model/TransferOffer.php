<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * Who may pay by bank transfer afterwards on a form that is paid online.
 *
 * @api
 */
#[ORM\Embeddable]
final readonly class TransferOffer
{
    /**
     * @param bool $toBusinesses with a company name and a tax number
     * @param bool $toEveryone   also to who has neither, once businesses may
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
    ) {
    }
}

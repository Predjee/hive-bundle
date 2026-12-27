<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * A form whose submissions the sender sees in their account. Others stay out, as a form can name somebody else than who sent it.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_account_shown_forms')]
final class FormShownInAccount
{
    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: FormInterface::class)]
        #[ORM\JoinColumn(name: 'form_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private FormInterface $form,
    ) {
    }

    public function getForm(): FormInterface
    {
        return $this->form;
    }
}

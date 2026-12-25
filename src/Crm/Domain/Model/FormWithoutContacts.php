<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Form\Domain\Model\Form;

/**
 * A form whose senders become no contacts, such as a poll or a complaint. A form without one does make contacts.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_crm_forms_without_contacts')]
final class FormWithoutContacts
{
    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: Form::class)]
        #[ORM\JoinColumn(name: 'form_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private Form $form,
    ) {
    }

    public function getForm(): Form
    {
        return $this->form;
    }
}
